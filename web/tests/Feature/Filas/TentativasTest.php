<?php

use App\Models\User;
use App\Notifications\RedefinirSenha;
use Illuminate\Notifications\SendQueuedNotifications;

// CA3.3: os jobs são repetidos antes de irem para a lista de falhas.
test('os workers do Horizon repetem os jobs com intervalo', function () {
    $supervisor = config('horizon.defaults.supervisor-1');

    expect($supervisor['tries'])->toBe(3)
        ->and($supervisor['backoff'])->toBe([10, 30]);
});

test('o envio da recuperação de senha tem tentativas e intervalo próprios', function () {
    $job = new SendQueuedNotifications(User::factory()->make(), new RedefinirSenha('token'));

    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([10, 60]);
});
