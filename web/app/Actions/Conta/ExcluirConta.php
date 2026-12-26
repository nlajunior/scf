<?php

namespace App\Actions\Conta;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Apaga a conta e todos os dados do usuário (RN11), na mesma transação.
 * Cada fase que cria novos dados do usuário deve acrescentá-los aqui, na
 * ordem que as chaves estrangeiras exigem (ADR, regra 8).
 */
class ExcluirConta
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->gastos()->delete();
            $user->categorias()->delete();
            $user->delete();
        });
    }
}
