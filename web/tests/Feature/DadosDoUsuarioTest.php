<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

// T6.15 e CA6.12
test('as páginas recebem só id, nome, e-mail, confirmação e foto do usuário (T6.15)', function () {
    $user = User::factory()->withTwoFactor()->create(['email_verified_at' => '2026-12-20 10:30:00']);

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('auth.user', fn (AssertableInertia $dados) => $dados
                ->where('id', $user->id)
                ->where('name', $user->name)
                ->where('email', $user->email)
                ->where('email_verified_at', '2026-12-20T10:30:00-03:00')
                ->where('avatar', null)));
});

test('nenhuma página recebe senha, token nem segredo dos dois fatores (T6.15)', function () {
    $user = User::factory()->withTwoFactor()->create();

    $page = $this->actingAs($user)->get(route('dashboard'))->viewData('page');

    expect(json_encode($page['props']['auth']))
        ->not->toContain($user->password)
        ->not->toContain('remember_token')
        ->not->toContain('two_factor')
        ->not->toContain($user->two_factor_secret)
        ->not->toContain('password')
        ->not->toContain('created_at');
});

test('o visitante recebe o usuário como nulo', function () {
    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user', null));
});
