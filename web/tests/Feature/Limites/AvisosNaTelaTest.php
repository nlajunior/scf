<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use App\Support\Formatacao;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mercado = Categoria::factory()->for($this->user)->comLimite('500.00')->create(['nome' => 'Mercado']);
});

// T5.5 e CA5.5: o gasto que ultrapassa o limite é gravado, com aviso.
test('salvar um gasto que ultrapassa o limite grava o gasto e avisa (T5.5, RN10)', function () {
    Gasto::factory()->for($this->user)->for($this->mercado)->create(['valor' => '450.00', 'data' => '2026-03-05']);

    $this->actingAs($this->user)
        ->post(route('gastos.store'), [
            'descricao' => 'Compra grande',
            'valor' => '50,01',
            'data' => '2026-03-20',
            'categoria_id' => $this->mercado->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gastos.index'))
        ->assertInertiaFlash('toast', [
            'type' => 'warning',
            'message' => 'Gasto cadastrado. Você ultrapassou o limite de Mercado em março de 2026 (R$ 500,01 de R$ 500,00).',
        ]);

    expect($this->user->gastos()->where('descricao', 'Compra grande')->exists())->toBeTrue();
});

test('chegar a 80% do limite gera o aviso de proximidade (CA5.3)', function () {
    $this->actingAs($this->user)
        ->post(route('gastos.store'), [
            'descricao' => 'Feira do mês',
            'valor' => '400,00',
            'data' => '2026-03-20',
            'categoria_id' => $this->mercado->id,
        ])
        ->assertInertiaFlash('toast', [
            'type' => 'warning',
            'message' => 'Gasto cadastrado. Você já usou 80% do limite de Mercado em março de 2026 (R$ 400,00 de R$ 500,00).',
        ]);
});

test('abaixo de 80% e em categoria sem limite a confirmação é a de sempre', function () {
    $semLimite = Categoria::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->post(route('gastos.store'), ['descricao' => 'Pão', 'valor' => '399,99', 'data' => '2026-03-20', 'categoria_id' => $this->mercado->id])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Gasto cadastrado.']);

    $this->actingAs($this->user)
        ->post(route('gastos.store'), ['descricao' => 'Outro', 'valor' => '9000', 'data' => '2026-03-20', 'categoria_id' => $semLimite->id])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Gasto cadastrado.']);
});

test('o aviso considera o mês do gasto, e não o mês atual (T5.4)', function () {
    Gasto::factory()->for($this->user)->for($this->mercado)->create(['valor' => '480.00', 'data' => '2026-02-10']);

    $this->actingAs($this->user)
        ->post(route('gastos.store'), ['descricao' => 'Março', 'valor' => '100', 'data' => '2026-03-01', 'categoria_id' => $this->mercado->id])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Gasto cadastrado.']);

    $this->actingAs($this->user)
        ->post(route('gastos.store'), ['descricao' => 'Fevereiro', 'valor' => '30', 'data' => '2026-02-28', 'categoria_id' => $this->mercado->id])
        ->assertInertiaFlash('toast', [
            'type' => 'warning',
            'message' => 'Gasto cadastrado. Você ultrapassou o limite de Mercado em fevereiro de 2026 (R$ 510,00 de R$ 500,00).',
        ]);
});

test('editar um gasto também avisa', function () {
    $gasto = Gasto::factory()->for($this->user)->for($this->mercado)->create(['valor' => '10.00', 'data' => '2026-03-05']);

    $this->actingAs($this->user)
        ->put(route('gastos.update', $gasto), ['descricao' => $gasto->descricao, 'valor' => '600', 'data' => '2026-03-05', 'categoria_id' => $this->mercado->id])
        ->assertInertiaFlash('toast', [
            'type' => 'warning',
            'message' => 'Gasto atualizado. Você ultrapassou o limite de Mercado em março de 2026 (R$ 600,00 de R$ 500,00).',
        ]);
});

test('o resumo traz o limite de cada categoria e os avisos do mês', function () {
    $lazer = Categoria::factory()->for($this->user)->create(['nome' => 'Lazer']);
    Gasto::factory()->for($this->user)->for($this->mercado)->create(['valor' => '520.00', 'data' => '2026-03-05']);
    Gasto::factory()->for($this->user)->for($lazer)->create(['valor' => '30.00', 'data' => '2026-03-05']);

    $this->actingAs($this->user)
        ->get(route('resumo.index', ['mes' => '2026-03']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categorias', [
                ['id' => $this->mercado->id, 'nome' => 'Mercado', 'limite' => '500.00', 'total' => '520.00'],
                ['id' => $lazer->id, 'nome' => 'Lazer', 'limite' => null, 'total' => '30.00'],
            ])
            ->where('avisos', [[
                'categoria_id' => $this->mercado->id,
                'nome' => 'Mercado',
                'limite' => '500.00',
                'total' => '520.00',
                'percentual' => 104,
                'faixa' => 'ultrapassado',
            ]]),
        );

    $this->actingAs($this->user)
        ->get(route('resumo.index', ['mes' => '2026-04']))
        ->assertInertia(fn (Assert $page) => $page->where('avisos', []));
});

test('a moeda é formatada no padrão brasileiro', function () {
    expect(Formatacao::moeda('1234.5'))->toBe('R$ 1.234,50')
        ->and(Formatacao::moeda('0.07'))->toBe('R$ 0,07')
        ->and(Formatacao::moeda('99999999.99'))->toBe('R$ 99.999.999,99')
        ->and(Formatacao::moeda('500'))->toBe('R$ 500,00');
});
