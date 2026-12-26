<?php

namespace App\Notifications;

use App\Support\Filas;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * E-mail com o link de verificação (RF18), enviado pela fila de e-mails
 * (RNF10). O link é assinado e vale por 60 minutos a partir do envio (RN14).
 */
class VerificarEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Tentativas antes de o envio ir para a lista de falhas do Horizon.
     */
    public int $tries = 3;

    public function __construct()
    {
        // No cadastro, a conta e as categorias iniciais são gravadas numa
        // transação: o e-mail só entra na fila depois do commit.
        $this->afterCommit();
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => Filas::EMAILS];
    }

    /**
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
        $minutos = config('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject('Confirme seu e-mail')
            ->line('Clique no botão abaixo para confirmar seu endereço de e-mail e começar a usar o Controle de Gastos.')
            ->action('Confirmar e-mail', $url)
            ->line("Este link expira em {$minutos} minutos.")
            ->line('Se você não criou uma conta, nenhuma ação é necessária.');
    }
}
