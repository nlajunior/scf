<?php

use App\Models\User;

// T6.1 e CA6.1
test('o visitante que abre / vai para o login (T6.1)', function () {
    $this->get('/')->assertRedirect('/login');

    $this->followingRedirects()->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/Login'));
});

test('o usuário autenticado que abre / vai para o painel (T6.1)', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertRedirect(route('dashboard'));

    $this->followingRedirects()->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});
