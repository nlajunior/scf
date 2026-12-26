<?php

use App\Models\User;
use App\Notifications\RedefinirSenha;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

// T3.1: o pedido de recuperação gera a notificação, configurada para a fila.
test('a recuperação de senha envia a notificação pela fila', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, RedefinirSenha::class, function (RedefinirSenha $notificacao) {
        return $notificacao instanceof ShouldQueue && $notificacao->afterCommit === true;
    });
});

// CA3.2: o pedido só coloca o job na fila; quem envia o e-mail é o worker.
test('o pedido de recuperação coloca o envio na fila sem mandar o e-mail na hora', function () {
    Queue::fake();
    Mail::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect();

    Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) use ($user) {
        return $job->notification instanceof RedefinirSenha
            && $job->notifiables->first()?->is($user);
    });
    Mail::assertNothingOutgoing();
});

test('o e-mail de recuperação está em português e leva ao link de redefinição', function () {
    $user = User::factory()->create();

    $mensagem = (new RedefinirSenha('token-de-teste'))->toMail($user);

    expect($mensagem->subject)->toBe('Redefinição de senha')
        ->and($mensagem->actionText)->toBe('Redefinir senha')
        ->and($mensagem->actionUrl)->toContain('/reset-password/token-de-teste')
        ->and($mensagem->introLines[0])->toContain('redefinir a senha da sua conta')
        ->and($mensagem->outroLines[0])->toBe('Este link expira em 60 minutos.');
});
