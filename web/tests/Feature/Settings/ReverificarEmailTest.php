<?php

use App\Models\User;
use App\Notifications\VerificarEmail;
use Illuminate\Support\Facades\Notification;

// T6.10 e CA6.7
test('alterar o e-mail zera a confirmação e envia um novo link (T6.10)', function () {
    Notification::fake();
    $user = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.test']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Ana', 'email' => 'ana.nova@example.test'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast', ['type' => 'warning', 'message' => 'Perfil atualizado. Enviamos um link para confirmar o novo e-mail.']);

    $user->refresh();
    expect($user->email)->toBe('ana.nova@example.test')
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerificarEmail::class);

    // Até confirmar o novo endereço, o domínio fica bloqueado (RN13).
    $this->actingAs($user)->get(route('gastos.index'))->assertRedirect(route('verification.notice'));
});

test('alterar só o nome mantém a confirmação do e-mail (T6.10)', function () {
    Notification::fake();
    $user = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.test']);
    $confirmadoEm = $user->email_verified_at;

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Ana Souza', 'email' => 'ana@example.test'])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Perfil atualizado.']);

    $user->refresh();
    expect($user->name)->toBe('Ana Souza')
        ->and($user->email_verified_at->equalTo($confirmadoEm))->toBeTrue();
    Notification::assertNothingSent();
});

test('o mesmo e-mail com outras maiúsculas não conta como alteração', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'ana@example.test']);

    $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'ANA@example.test']);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Notification::assertNothingSent();
});

test('a tela de perfil recebe a confirmação do reenvio do link', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['status' => 'verification-link-sent'])
        ->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page->component('settings/Profile')->where('status', 'verification-link-sent'));
});
