<?php

use App\Actions\Painel\GastosPorDia;
use App\Actions\Painel\UltimosGastosDoMes;
use App\Actions\Resumo\ResumoDoMes;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-15 10:00', 'America/Fortaleza'));
    $this->user = User::factory()->create();
    $this->mercado = Categoria::factory()->for($this->user)->create(['nome' => 'Mercado']);
    $this->lazer = Categoria::factory()->for($this->user)->create(['nome' => 'Lazer']);
});

function gastoEm(User $user, Categoria $categoria, string $data, string $valor, string $descricao = 'Gasto'): Gasto
{
    return Gasto::factory()->for($user)->for($categoria)->create(['data' => $data, 'valor' => $valor, 'descricao' => $descricao]);
}

/**
 * @param  list<array{data: string, total: string}>  $dias
 * @return array<string, string>
 */
function porData(array $dias): array
{
    return array_column($dias, 'total', 'data');
}

// T7.1, CA7.1 e RF22
test('soma os gastos do primeiro e do último dia e ignora os meses vizinhos (T7.1)', function () {
    gastoEm($this->user, $this->mercado, '2026-03-01', '10.00');
    gastoEm($this->user, $this->lazer, '2026-03-01', '2.50');
    gastoEm($this->user, $this->mercado, '2026-03-31', '7.25');
    gastoEm($this->user, $this->mercado, '2026-02-28', '100.00');
    gastoEm($this->user, $this->mercado, '2026-04-01', '100.00');

    $resultado = app(GastosPorDia::class)->handle($this->user, CarbonImmutable::parse('2026-03-01'));
    $dias = porData($resultado['dias']);

    expect($dias['2026-03-01'])->toBe('12.50')
        ->and($dias['2026-03-31'])->toBe('7.25')
        ->and($resultado['total'])->toBe('19.75')
        ->and($dias)->not->toHaveKey('2026-02-28')
        ->not->toHaveKey('2026-04-01');
});

// T7.2 e RN17
test('tem um item por dia do mês, com "0.00" nos dias sem gastos (T7.2)', function (string $mes, int $quantidade) {
    gastoEm($this->user, $this->mercado, $mes.'-10', '3.00');

    $dias = app(GastosPorDia::class)->handle($this->user, CarbonImmutable::parse($mes.'-01'))['dias'];

    expect($dias)->toHaveCount($quantidade)
        ->and($dias[0])->toBe(['data' => $mes.'-01', 'total' => '0.00'])
        ->and($dias[9])->toBe(['data' => $mes.'-10', 'total' => '3.00'])
        ->and(end($dias)['data'])->toBe($mes.'-'.$quantidade);
})->with([
    'fevereiro de 2028, bissexto' => ['2028-02', 29],
    'fevereiro de 2026' => ['2026-02', 28],
    'abril de 2026' => ['2026-04', 30],
    'março de 2026' => ['2026-03', 31],
]);

// T7.3 e RN17
test('a soma dos dias é igual ao total do resumo, sem perder centavos (T7.3)', function () {
    foreach (['0.10', '0.20', '0.30', '19.99', '1234.56'] as $i => $valor) {
        gastoEm($this->user, $i % 2 ? $this->lazer : $this->mercado, '2026-03-0'.($i + 1), $valor);
    }
    gastoEm($this->user, $this->mercado, '2026-03-05', '0.01');

    $painel = app(GastosPorDia::class)->handle($this->user, CarbonImmutable::parse('2026-03-01'));
    $resumo = app(ResumoDoMes::class)->handle($this->user, CarbonImmutable::parse('2026-03-01'));
    $somaDosDias = array_reduce($painel['dias'], fn (string $soma, array $dia) => bcadd($soma, $dia['total'], 2), '0.00');

    expect($painel['total'])->toBe('1255.16')
        ->and($painel['total'])->toBe($resumo['total'])
        ->and($somaDosDias)->toBe($resumo['total']);
});

// T7.4 e CA7.4
test('o filtro de categoria vale para o gráfico e para a lista (T7.4)', function () {
    gastoEm($this->user, $this->mercado, '2026-03-02', '10.00', 'Feira');
    gastoEm($this->user, $this->lazer, '2026-03-02', '50.00', 'Cinema');

    $this->actingAs($this->user)
        ->get(route('dashboard', ['categoria' => $this->mercado->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('categoria', $this->mercado->id)
            ->where('total', '10.00')
            ->where('dias.1', ['data' => '2026-03-02', 'total' => '10.00'])
            ->has('ultimos', 1)
            ->where('ultimos.0.descricao', 'Feira'));
});

// T7.5 e CA7.8
test('categoria de outro usuário, categoria inválida e mês inválido são recusados (T7.5)', function (Closure $filtros, string $campo, string $mensagem) {
    $this->actingAs($this->user)
        ->get(route('dashboard', $filtros()))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors([$campo => $mensagem]);
})->with([
    'categoria de outro usuário' => [fn () => ['categoria' => Categoria::factory()->create()->id], 'categoria', 'Escolha uma categoria válida.'],
    'categoria que não é número' => [fn () => ['categoria' => 'abc'], 'categoria', 'Escolha uma categoria válida.'],
    'mês inválido' => [fn () => ['mes' => '2026-13'], 'mes', 'Escolha um mês válido.'],
    'mês em outro formato' => [fn () => ['mes' => '03/2026'], 'mes', 'Escolha um mês válido.'],
]);

// T7.6, CA7.3 e D14
test('lista os 10 gastos mais recentes do mês, do mais novo para o mais antigo (T7.6)', function () {
    foreach (range(1, 12) as $dia) {
        gastoEm($this->user, $this->mercado, sprintf('2026-03-%02d', $dia), '1.00', "Dia {$dia}");
    }
    $mesmoDia = gastoEm($this->user, $this->lazer, '2026-03-12', '2.00', 'Dia 12, depois');
    gastoEm($this->user, $this->mercado, '2026-02-28', '1.00', 'Mês anterior');

    $ultimos = app(UltimosGastosDoMes::class)->handle($this->user, CarbonImmutable::parse('2026-03-01'));

    expect($ultimos)->toHaveCount(10)
        ->and($ultimos->first()->is($mesmoDia))->toBeTrue()
        ->and($ultimos->pluck('descricao')->all())->toBe([
            'Dia 12, depois', 'Dia 12', 'Dia 11', 'Dia 10', 'Dia 9', 'Dia 8', 'Dia 7', 'Dia 6', 'Dia 5', 'Dia 4',
        ]);
});

// T7.7 e RN05
test('o painel mostra só os gastos do usuário autenticado (T7.7)', function () {
    gastoEm($this->user, $this->mercado, '2026-03-05', '10.00', 'Meu gasto');
    $outro = User::factory()->create();
    gastoEm($outro, Categoria::factory()->for($outro)->create(), '2026-03-05', '999.00', 'Gasto de outra pessoa');

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('total', '10.00')
            ->where('dias.4.total', '10.00')
            ->has('ultimos', 1)
            ->where('ultimos.0.descricao', 'Meu gasto')
            ->has('categorias', 2));
});

// T7.9 e CA7.6
test('um mês sem gastos tem total "0.00" e lista vazia (T7.9)', function () {
    gastoEm($this->user, $this->mercado, '2026-02-10', '10.00');

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mes', '2026-03')
            ->where('total', '0.00')
            ->has('dias', 31)
            ->where('ultimos', []));
});

test('o painel abre no mês atual e permite escolher outro mês (CA7.1)', function () {
    gastoEm($this->user, $this->mercado, '2026-01-20', '8.00');

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('mes', '2026-03')
            ->where('mesAtual', '2026-03')
            ->where('inicio', '2026-03-01')
            ->where('fim', '2026-03-31'));

    $this->actingAs($this->user)->get(route('dashboard', ['mes' => '2026-01']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mes', '2026-01')
            ->where('total', '8.00')
            ->where('inicio', '2026-01-01')
            ->where('fim', '2026-01-31'));
});

// T7.8: props públicas no navegador, só com o que a tela usa.
test('as props do painel trazem só os campos exibidos (T7.8)', function () {
    gastoEm($this->user, $this->mercado, '2026-03-05', '10.00', 'Feira');

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->has('ultimos.0', fn (AssertableInertia $gasto) => $gasto
                ->where('descricao', 'Feira')
                ->where('valor', '10.00')
                ->where('data', '2026-03-05')
                ->where('categoria', 'Mercado')
                ->has('id'))
            ->has('categorias.0', fn (AssertableInertia $categoria) => $categoria
                ->where('nome', 'Lazer')
                ->has('id'))
            ->has('dias.0', fn (AssertableInertia $dia) => $dia->has('data')->has('total')));

    $props = array_keys($this->actingAs($this->user)->get(route('dashboard'))->viewData('page')['props']);
    expect(array_values(array_diff($props, ['errors', 'name', 'auth', 'sidebarOpen', 'flash'])))->toEqualCanonicalizing([
        'mes', 'mesAtual', 'categoria', 'inicio', 'fim', 'total', 'dias', 'ultimos', 'categorias',
    ]);
});
