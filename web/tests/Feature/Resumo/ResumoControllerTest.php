<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('visitante é levado ao login ao abrir o resumo', function () {
    $this->get(route('resumo.index'))->assertRedirect(route('login'));
});

test('o resumo abre no mês atual, no fuso do Brasil (CA4.5, RF11)', function () {
    // 31/03 às 22h em Fortaleza já é 01/04 em UTC.
    Carbon::setTestNow(Carbon::parse('2026-04-01 01:00:00', 'UTC'));
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create(['nome' => 'Mercado']);
    Gasto::factory()->for($user)->for($categoria)->create(['valor' => '12.34', 'data' => '2026-03-31']);

    $this->actingAs($user)
        ->get(route('resumo.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('resumo/Index')
            ->where('mes', '2026-03')
            ->where('mesAtual', '2026-03')
            ->where('inicio', '2026-03-01')
            ->where('fim', '2026-03-31')
            ->where('total', '12.34')
            ->where('categorias', [['id' => $categoria->id, 'nome' => 'Mercado', 'limite' => null, 'total' => '12.34']]),
        );

    Carbon::setTestNow();
});

test('o resumo mostra o mês escolhido (CA4.5)', function () {
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();
    Gasto::factory()->for($user)->for($categoria)->create(['valor' => '5.00', 'data' => '2025-02-28']);
    Gasto::factory()->for($user)->for($categoria)->create(['valor' => '7.00', 'data' => '2025-03-01']);

    $this->actingAs($user)
        ->get(route('resumo.index', ['mes' => '2025-02']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('mes', '2025-02')
            ->where('fim', '2025-02-28')
            ->where('total', '5.00'),
        );
});

test('um mês sem gastos traz total 0.00 e nenhuma categoria (CA4.7, T4.8)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('resumo.index', ['mes' => '2020-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', '0.00')
            ->where('categorias', []),
        );
});

test('o resumo não mostra gastos de outro usuário (T4.9, RN05)', function () {
    $user = User::factory()->create();
    Gasto::factory()->create(['valor' => '999.00', 'data' => '2026-02-10']);

    $this->actingAs($user)
        ->get(route('resumo.index', ['mes' => '2026-02']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', '0.00')
            ->where('categorias', []),
        );
});

test('um mês inválido é recusado com uma mensagem', function (string $mes) {
    $this->actingAs(User::factory()->create())
        ->get(route('resumo.index', ['mes' => $mes]))
        ->assertRedirect(route('resumo.index'))
        ->assertSessionHasErrors(['mes' => 'Escolha um mês válido.']);
})->with(['2026-13', '03/2026', 'março']);
