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
    putenv('HORIZON_EMAILS= Admin@Example.com , ,ops@example.com');

    try {
        $config = require config_path('horizon.php');
    } finally {
        putenv('HORIZON_EMAILS');
    }

    expect($config['emails_autorizados'])->toBe(['admin@example.com', 'ops@example.com']);
});
