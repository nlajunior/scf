<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;
use PragmaRX\Google2FA\Google2FA;

/**
 * Conta com os dois fatores ativos, com um segredo real para gerar códigos
 * TOTP válidos e dois códigos de recuperação.
 */
function contaComDoisFatores(): User
{
    return User::factory()->create([
        'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-um-1111', 'codigo-dois-2222'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

function codigoAtual(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
}

function entrarComSenha(User $user): void
{
    test()->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
}

// T6.11, CA6.8 e CA6.10
test('a tela de segurança pede a senha antes de abrir (T6.11)', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('security.edit'))
        ->assertRedirect(route('password.confirm'));
});

test('com a senha confirmada, a tela de segurança mostra se os dois fatores estão ativos', function (bool $ativos) {
    $user = $ativos ? contaComDoisFatores() : User::factory()->create();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Security')
            ->where('twoFactorEnabled', $ativos)
            ->where('requiresConfirmation', true));
})->with(['inativos' => false, 'ativos' => true]);

test('ativar, ver os códigos e desativar exigem a senha confirmada (T6.11)', function () {
    $user = contaComDoisFatores();

    $this->actingAs($user)->post(route('two-factor.enable'))->assertRedirect(route('password.confirm'));
    $this->actingAs($user)->getJson(route('two-factor.recovery-codes'))->assertStatus(423);
    $this->actingAs($user)->delete(route('two-factor.disable'))->assertRedirect(route('password.confirm'));

    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('os dois fatores só ficam ativos depois de um código válido (T6.11)', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post(route('two-factor.enable'))->assertSessionHas('status', 'two-factor-authentication-enabled');
    $user->refresh();
    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->getJson(route('two-factor.qr-code'))->assertOk()->assertJsonStructure(['svg', 'url']);
    $this->getJson(route('two-factor.secret-key'))->assertOk()->assertJsonStructure(['secretKey']);

    $this->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', ['code' => 'O código informado é inválido.']);
    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->post(route('two-factor.confirm'), ['code' => codigoAtual($user)])->assertSessionHasNoErrors();
    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('uma ativação sem confirmação é descartada ao voltar à tela de segurança', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    $this->post(route('two-factor.enable'));
    expect($user->fresh()->two_factor_secret)->not->toBeNull();

    // O usuário começou a confirmar há 10 segundos, saiu do modal sem
    // informar o código e voltou à tela.
    $this->withSession(['two_factor_empty_at' => time() - 20, 'two_factor_confirming_at' => time() - 10])
        ->get(route('security.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('twoFactorEnabled', false));

    expect($user->fresh()->two_factor_secret)->toBeNull();
});

test('a conta vê 8 códigos de recuperação e pode gerar novos (CA6.10)', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    $this->post(route('two-factor.enable'));
    $this->post(route('two-factor.confirm'), ['code' => codigoAtual($user)]);

    $antes = $this->getJson(route('two-factor.recovery-codes'))->assertOk()->json();
    $this->post(route('two-factor.regenerate-recovery-codes'))->assertSessionHasNoErrors();
    $depois = $this->getJson(route('two-factor.recovery-codes'))->json();

    expect($antes)->toHaveCount(8)
        ->and($depois)->toHaveCount(8)
        ->and(array_intersect($antes, $depois))->toBe([]);
});

test('desativar os dois fatores volta ao login só com a senha (CA6.10)', function () {
    $user = contaComDoisFatores();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('two-factor.disable'))
        ->assertSessionHas('status', 'two-factor-authentication-disabled');

    $user->refresh();
    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();
});

// T6.12 e CA6.9
test('com os dois fatores ativos, o login pede o código depois da senha (T6.12)', function () {
    $user = contaComDoisFatores();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id);
    $this->assertGuest();

    $this->get(route('two-factor.login'))
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/TwoFactorChallenge'));
});

test('o código do aplicativo conclui o login (T6.12)', function () {
    $user = contaComDoisFatores();
    entrarComSenha($user);

    $this->post(route('two-factor.login.store'), ['code' => codigoAtual($user)])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('um código errado não conclui o login (T6.12)', function () {
    $user = contaComDoisFatores();
    entrarComSenha($user);

    $this->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertSessionHasErrors(['code' => 'O código informado é inválido.']);

    $this->assertGuest();
});

test('um código de recuperação conclui o login uma única vez (T6.12 e RN16)', function () {
    $user = contaComDoisFatores();

    entrarComSenha($user);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'codigo-um-1111'])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);

    $codigos = $user->fresh()->recoveryCodes();
    expect($codigos)->toHaveCount(2)
        ->not->toContain('codigo-um-1111')
        ->toContain('codigo-dois-2222');

    $this->post(route('logout'));
    entrarComSenha($user);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'codigo-um-1111'])
        ->assertSessionHasErrors(['recovery_code' => 'O código de recuperação informado é inválido.']);
    $this->assertGuest();
});

test('a tela do segundo fator aceita até 5 tentativas por minuto', function () {
    $user = contaComDoisFatores();
    entrarComSenha($user);

    foreach (range(1, 5) as $i) {
        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');
    }
    $this->post(route('two-factor.login.store'), ['code' => codigoAtual($user)])->assertTooManyRequests();

    $this->assertGuest();
});

test('a tela do segundo fator sem senha informada volta ao login', function () {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));
});

// T6.13
test('sem os dois fatores, o login entra direto, sem pedir código (T6.13)', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('uma ativação não confirmada não pede código no login', function () {
    $user = User::factory()->create([
        'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo'])),
        'two_factor_confirmed_at' => null,
    ]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

// T6.14 e CA6.11
test('excluir uma conta com os dois fatores ativos apaga a conta (T6.14)', function () {
    $user = contaComDoisFatores();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertModelMissing($user);
    $this->assertGuest();
});
