<?php

namespace App\Actions\Conta;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Grava a foto de perfil (RF25, RN19): corrige a rotação pela EXIF,
 * recorta no centro, reduz para 256 × 256 px e grava em WebP, sem os
 * metadados da original. O arquivo enviado nunca é guardado.
 */
class AtualizarAvatar
{
    public const LADO = 256;

    public const QUALIDADE = 85;

    public function handle(User $user, UploadedFile $arquivo): void
    {
        $imagens = ImageManager::gd(autoOrientation: true, decodeAnimation: false, strip: true);
        $conteudo = (string) $imagens->read($arquivo->getRealPath())
            ->cover(self::LADO, self::LADO)
            ->toWebp(self::QUALIDADE);

        // Um nome novo a cada troca: o navegador não mostra a foto antiga do
        // cache, porque a URL muda junto.
        $disco = Storage::disk('local');
        $caminho = "avatars/{$user->id}/".Str::uuid().'.webp';
        $anterior = $user->avatar;

        $disco->put($caminho, $conteudo);

        try {
            DB::transaction(function () use ($user, $caminho, $anterior, $disco) {
                $user->forceFill(['avatar' => $caminho])->save();

                // A foto anterior só sai depois do commit: se a transação
                // falhar, o usuário continua com ela.
                if ($anterior !== null) {
                    DB::afterCommit(fn () => $disco->delete($anterior));
                }
            });
        } catch (Throwable $erro) {
            $disco->delete($caminho);
            $user->forceFill(['avatar' => $anterior])->syncOriginalAttribute('avatar');

            throw $erro;
        }
    }
}
