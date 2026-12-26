<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Descrições dos gastos listados, na ordem da página.
 *
 * @return list<string>
 */
function descricoesListadas(User $user, array $filtros = []): array
{
    $descricoes = [];

    test()->actingAs($user)
        ->get(route('gastos.index', $filtros))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$descricoes) {
            $descricoes = array_column($page->toArray()['props']['gastos']['data'], 'descricao');
        });

    return $descricoes;
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mercado = Categoria::factory()->for($this->user)->create(['nome' => 'Mercado']);
    $this->lazer = Categoria::factory()->for($this->user)->create(['nome' => 'Lazer']);

    $gasto = fn (string $descricao, string $data, Categoria $categoria) => Gasto::factory()
        ->for($this->user)->for($categoria)->create(['descricao' => $descricao, 'data' => $data]);

    $gasto('Antes do início', '2026-02-28', $this->mercado);
    $gasto('No início', '2026-03-01', $this->mercado);
    $gasto('No meio, lazer', '2026-03-15', $this->lazer);
    $gasto('No fim', '2026-03-31', $this->mercado);
    $gasto('Depois do fim', '2026-04-01', $this->lazer);
});

test('o período inclui a data inicial e a final e exclui as demais (T4.1, CA4.1)', function () {
    expect(descricoesListadas($this->user, ['inicio' => '2026-03-01', 'fim' => '2026-03-31']))
        ->toBe(['No fim', 'No meio, lazer', 'No início']);
});

test('início e fim iguais filtram um único dia', function () {
    expect(descricoesListadas($this->user, ['inicio' => '2026-03-15', 'fim' => '2026-03-15']))
        ->toBe(['No meio, lazer']);
});

test('as datas do período podem ser usadas sozinhas', function () {
    expect(descricoesListadas($this->user, ['inicio' => '2026-03-31']))->toBe(['Depois do fim', 'No fim'])
        ->and(descricoesListadas($this->user, ['fim' => '2026-03-01']))->toBe(['No início', 'Antes do início']);
});

test('filtra por categoria e pelos dois critérios juntos (T4.2, CA4.2)', function () {
    expect(descricoesListadas($this->user, ['categoria' => $this->lazer->id]))
        ->toBe(['Depois do fim', 'No meio, lazer'])
        ->and(descricoesListadas($this->user, [
            'inicio' => '2026-03-01',
            'fim' => '2026-03-31',
            'categoria' => $this->mercado->id,
        ]))->toBe(['No fim', 'No início']);
});

test('sem filtros a lista traz todos os gastos', function () {
    expect(descricoesListadas($this->user))->toHaveCount(5);
});

test('período invertido é recusado com uma mensagem (T4.3, CA4.3)', function () {
    $this->actingAs($this->user)
        ->get(route('gastos.index', ['inicio' => '2026-03-31', 'fim' => '2026-03-01']))
        ->assertRedirect(route('gastos.index'))
        ->assertSessionHasErrors(['fim' => 'A data final não pode ser anterior à data inicial.']);
});

test('datas em formato inválido são recusadas', function () {
    $this->actingAs($this->user)
        ->get(route('gastos.index', ['inicio' => '31/03/2026', 'fim' => 'ontem']))
        ->assertSessionHasErrors([
            'inicio' => 'Informe uma data inicial válida.',
            'fim' => 'Informe uma data final válida.',
        ]);
});

test('filtrar pela categoria de outro usuário não mostra dados dele (T4.4, RN05)', function () {
    $outro = User::factory()->create();
    $categoriaDoOutro = Categoria::factory()->for($outro)->create();
    Gasto::factory()->for($outro)->for($categoriaDoOutro)->create(['descricao' => 'Gasto do outro']);

    $this->actingAs($this->user)
        ->get(route('gastos.index', ['categoria' => $categoriaDoOutro->id]))
        ->assertRedirect(route('gastos.index'))
        ->assertSessionHasErrors(['categoria' => 'Escolha uma categoria válida.']);

    expect(descricoesListadas($this->user))->not->toContain('Gasto do outro');
});

test('a página traz os filtros aplicados e as categorias do usuário', function () {
    Categoria::factory()->create(['nome' => 'De outra pessoa']);

    $this->actingAs($this->user)
        ->get(route('gastos.index', ['inicio' => '2026-03-01', 'categoria' => $this->lazer->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filtros', ['inicio' => '2026-03-01', 'fim' => null, 'categoria_id' => $this->lazer->id])
            ->where('categorias', [
                ['id' => $this->lazer->id, 'nome' => 'Lazer'],
                ['id' => $this->mercado->id, 'nome' => 'Mercado'],
            ]),
        );
});

test('os links da paginação mantêm os filtros (CA4.4)', function () {
    Gasto::factory()->count(20)->for($this->user)->for($this->lazer)->create(['data' => '2026-03-10']);

    $filtros = ['inicio' => '2026-03-01', 'fim' => '2026-03-31', 'categoria' => $this->lazer->id];

    $this->actingAs($this->user)
        ->get(route('gastos.index', $filtros))
        ->assertInertia(fn (Assert $page) => $page
            ->where('gastos.total', 21)
            ->where('gastos.last_page', 2)
            ->where('gastos.next_page_url', fn (string $url) => str_contains($url, 'inicio=2026-03-01')
                && str_contains($url, 'fim=2026-03-31')
                && str_contains($url, "categoria={$this->lazer->id}")
                && str_contains($url, 'page=2')),
        );

    expect(descricoesListadas($this->user, [...$filtros, 'page' => 2]))->toHaveCount(6);
});
