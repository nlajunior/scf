<?php

namespace App\Actions\Conta;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Apaga a conta e todos os dados do usuário (RN11), na mesma transação.
 * Cada fase que cria novos dados do usuário deve acrescentá-los aqui, na
 * ordem que as chaves estrangeiras exigem (ADR, regra 8).
 */
class ExcluirConta
{
    public function handle(User $user): void
    {
        $pastas = ["exportacoes/{$user->id}", "avatars/{$user->id}"];

        DB::transaction(function () use ($user, $pastas) {
            $user->exportacoes()->delete();
            $user->gastos()->delete();
            $user->categorias()->delete();
            $user->delete();

            // Os arquivos só saem depois do commit: se a transação falhar, a
            // conta continua com os arquivos dela.
            // Vale para as exportações e para a foto de perfil (RN19).
            DB::afterCommit(function () use ($pastas) {
                foreach ($pastas as $pasta) {
                    Storage::disk('local')->deleteDirectory($pasta);
                }
            });
        });
    }
}
