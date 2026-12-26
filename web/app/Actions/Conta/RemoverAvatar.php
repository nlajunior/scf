<?php

namespace App\Actions\Conta;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Remove a foto de perfil: o cabeçalho volta a mostrar as iniciais.
 */
class RemoverAvatar
{
    public function handle(User $user): void
    {
        $anterior = $user->avatar;

        if ($anterior === null) {
            return;
        }

        DB::transaction(function () use ($user, $anterior) {
            $user->forceFill(['avatar' => null])->save();

            DB::afterCommit(fn () => Storage::disk('local')->delete($anterior));
        });
    }
}
