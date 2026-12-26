<?php

use App\Actions\Exportacoes\SolicitarExportacao;
use App\Jobs\GerarExportacaoCsv;
use App\Models\User;
use App\Notifications\RedefinirSenha;
use App\Support\Filas;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;

// T6.2 e CA6.2
test('a exportação é enviada na fila de exportações (T6.2)', function () {
    Queue::fake();
    $user = User::factory()->create();

    app(SolicitarExportacao::class)->handle($user, ['inicio' => null, 'fim' => null, 'categoria_id' => null]);

    Queue::assertPushedOn(Filas::EXPORTACOES, GerarExportacaoCsv::class);
});

// T6.3 e CA6.2
test('o e-mail de recuperação de senha é enviado na fila de e-mails (T6.3)', function () {
    Queue::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    Queue::assertPushedOn(Filas::EMAILS, SendQueuedNotifications::class, function (SendQueuedNotifications $job) {
        return $job->notification instanceof RedefinirSenha && $job->channels === ['mail'];
    });
});

test('a notificação de recuperação define a fila do canal de e-mail', function () {
    expect((new RedefinirSenha('token'))->viaQueues())->toBe(['mail' => Filas::EMAILS]);
});

// T6.4 e CA6.3
test('cada fila tem um supervisor do Horizon, e exportações e e-mails não dividem supervisor (T6.4)', function () {
    $filasPorSupervisor = collect(config('horizon.defaults'))->map(fn (array $s) => $s['queue']);

    foreach (Filas::todas() as $fila) {
        expect($filasPorSupervisor->filter(fn (array $filas) => in_array($fila, $filas, true)))
            ->toHaveCount(1, "A fila {$fila} deve ter exatamente um supervisor.");
    }

    expect($filasPorSupervisor->get('supervisor-exportacoes'))->toBe([Filas::EXPORTACOES])
        ->and($filasPorSupervisor->get('supervisor-emails')[0])->toBe(Filas::EMAILS);
});

test('os supervisores rodam em todos os ambientes do Horizon', function (string $ambiente) {
    expect(array_keys(config("horizon.environments.{$ambiente}")))
        ->toEqualCanonicalizing(array_keys(config('horizon.defaults')));
})->with(['local', 'production']);

test('o retry_after da conexão redis é maior que o timeout de todo supervisor e job (T6.4)', function () {
    $retryAfter = config('queue.connections.redis.retry_after');
    $timeouts = collect(config('horizon.defaults'))->pluck('timeout')
        ->push((new ReflectionClass(GerarExportacaoCsv::class))->getProperty('timeout')->getDefaultValue());

    expect($retryAfter)->toBe(360);
    foreach ($timeouts as $timeout) {
        expect($timeout)->toBeLessThan($retryAfter);
    }
    expect(config('horizon.defaults.supervisor-exportacoes.timeout'))
        ->toBeGreaterThanOrEqual((new ReflectionClass(GerarExportacaoCsv::class))->getProperty('timeout')->getDefaultValue());
});

test('o Horizon alerta sobre espera longa em cada fila', function () {
    expect(config('horizon.waits'))->toBe([
        'redis:emails' => 30,
        'redis:exportacoes' => 300,
        'redis:default' => 60,
    ]);
});
