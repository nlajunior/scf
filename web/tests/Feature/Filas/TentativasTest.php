<?php

use App\Models\User;
use App\Notifications\RedefinirSenha;
use Illuminate\Notifications\SendQueuedNotifications;

// CA3.3: os jobs são repetidos antes de irem para a lista de falhas.
test('os workers do Horizon repetem os jobs com intervalo', function (string $supervisor) {
    $config = config("horizon.defaults.{$supervisor}");

    expect($config['tries'])->toBe(3)
        ->and($config['backoff'])->toBe([10, 30]);
})->with(['supervisor-emails', 'supervisor-exportacoes']);

test('o envio da recuperação de senha tem tentativas e intervalo próprios', function () {
    $job = new SendQueuedNotifications(User::factory()->make(), new RedefinirSenha('token'));

    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([10, 60]);
});
