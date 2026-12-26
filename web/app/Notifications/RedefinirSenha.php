<?php

namespace App\Notifications;

use App\Support\Filas;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * E-mail de recuperação de senha (RF10), enviado pela fila (ADR 3.3): a
 * tela responde sem esperar o servidor de e-mail, e o envio acontece mesmo
 * que o Horizon esteja parado no momento do pedido.
 */
class RedefinirSenha extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /**
     * Tentativas antes de o envio ir para a lista de falhas do Horizon.
     */
    public int $tries = 3;

    public function __construct(#[\SensitiveParameter] string $token)
    {
        parent::__construct($token);

        // Só entra na fila depois do commit, se houver uma transação aberta.
        $this->afterCommit();
    }

    /**
     * O e-mail sai pela fila própria de e-mails (RNF10).
     *
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => Filas::EMAILS];
    }

    /**
     * Segundos de espera antes da segunda e da terceira tentativa, para dar
     * tempo de o servidor de e-mail voltar.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    /**
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        $minutos = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Redefinição de senha')
            ->line('Você está recebendo este e-mail porque recebemos um pedido para redefinir a senha da sua conta.')
            ->action('Redefinir senha', $url)
            ->line("Este link expira em {$minutos} minutos.")
            ->line('Se você não pediu a redefinição, nenhuma ação é necessária.');
    }
}
