<?php

namespace App\Actions\Conta;

use App\Models\User;

/**
 * Atualiza nome e e-mail. Um e-mail novo precisa ser confirmado de novo
 * (RF18): a verificação é zerada e um novo link é enviado.
 */
class AtualizarPerfil
{
    /**
     * @param  array{name: string, email: string}  $dados
     * @return bool se o e-mail mudou e precisa ser confirmado
     */
    public function handle(User $user, array $dados): bool
    {
        $user->fill($dados);

        $emailMudou = $user->isDirty('email');
        if ($emailMudou) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailMudou) {
            $user->sendEmailVerificationNotification();
        }

        return $emailMudou;
    }
}
