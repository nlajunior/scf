<?php

use App\Models\User;

// T3.2: fora do ambiente local, só e-mails autorizados abrem o painel.
beforeEach(function () {
    config(['horizon.emails_autorizados' => ['admin@example.com']]);
    app()->detectEnvironment(fn () => 'production');
});

test('um e-mail autorizado abre o painel do Horizon', function () {
    $user = User::factory()->create(['email' => 'Admin@Example.com']);

    $this->actingAs($user)->get('/horizon')->assertOk();
});

test('um usuário sem autorização recebe 403 no painel', function () {
    $user = User::factory()->create(['email' => 'outra@example.com']);

    $this->actingAs($user)->get('/horizon')->assertForbidden();
    $this->actingAs($user)->getJson('/horizon/api/stats')->assertForbidden();
});

test('um visitante recebe 403 no painel', function () {
    $this->get('/horizon')->assertForbidden();
});

test('sem e-mails configurados ninguém abre o painel fora do ambiente local', function () {
    config(['horizon.emails_autorizados' => []]);
    $user = User::factory()->create(['email' => 'admin@example.com']);

    $this->actingAs($user)->get('/horizon')->assertForbidden();
});

test('no ambiente local o painel é livre', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->get('/horizon')->assertOk();
});

test('o e-mail autorizado é lido de HORIZON_EMAILS', function () {
    // O Laravel lê $_SERVER e $_ENV antes do getenv(): o .env, mesmo com a
    // variável vazia, teria prioridade sobre um putenv() sozinho.
    $anteriores = [$_SERVER['HORIZON_EMAILS'] ?? null, $_ENV['HORIZON_EMAILS'] ?? null, getenv('HORIZON_EMAILS')];
    $valor = ' Admin@Example.com , ,ops@example.com';
    $_SERVER['HORIZON_EMAILS'] = $_ENV['HORIZON_EMAILS'] = $valor;
    putenv("HORIZON_EMAILS={$valor}");

    try {
        $config = require config_path('horizon.php');
    } finally {
        [$servidor, $ambiente, $processo] = $anteriores;
        if ($servidor === null) {
            unset($_SERVER['HORIZON_EMAILS']);
        } else {
            $_SERVER['HORIZON_EMAILS'] = $servidor;
        }
        if ($ambiente === null) {
            unset($_ENV['HORIZON_EMAILS']);
        } else {
            $_ENV['HORIZON_EMAILS'] = $ambiente;
        }
        putenv($processo === false ? 'HORIZON_EMAILS' : "HORIZON_EMAILS={$processo}");
    }

    expect($config['emails_autorizados'])->toBe(['admin@example.com', 'ops@example.com']);
});
