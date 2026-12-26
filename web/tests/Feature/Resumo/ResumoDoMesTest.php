<?php

use App\Actions\Resumo\ResumoDoMes;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;

function resumoDe(User $user, string $mes): array
{
    return app(ResumoDoMes::class)->handle($user, CarbonImmutable::parse("{$mes}-01"));
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->mercado = Categoria::factory()->for($this->user)->create(['nome' => 'Mercado']);
    $this->lazer = Categoria::factory()->for($this->user)->create(['nome' => 'Lazer']);
    $this->gasto = fn (string $valor, string $data, ?Categoria $categoria = null) => Gasto::factory()
        ->for($this->user)->for($categoria ?? $this->mercado)->create(['valor' => $valor, 'data' => $data]);
});

test('soma os gastos do primeiro e do último dia e ignora os meses vizinhos (T4.5)', function () {
    ($this->gasto)('100.00', '2026-01-31');
    ($this->gasto)('10.00', '2026-02-01');
    ($this->gasto)('20.00', '2026-02-28');
    ($this->gasto)('200.00', '2026-03-01');

    expect(resumoDe($this->user, '2026-02')['total'])->toBe('30.00');
});

test('respeita o último dia de cada mês, como 29 de fevereiro em ano bissexto', function () {
    ($this->gasto)('7.00', '2028-02-29');
    ($this->gasto)('1.00', '2028-03-01');

    expect(resumoDe($this->user, '2028-02')['total'])->toBe('7.00');
});

test('0,10 mais 0,20 dá exatamente 0.30 (T4.6, RNF08)', function () {
    ($this->gasto)('0.10', '2026-02-10');
    ($this->gasto)('0.20', '2026-02-11');

    $resumo = resumoDe($this->user, '2026-02');

    expect($resumo['total'])->toBe('0.30')
        ->and($resumo['categorias'][0]['total'])->toBe('0.30');
});

test('a soma das categorias é igual ao total do mês (T4.7, CA4.6)', function () {
    ($this->gasto)('49.90', '2026-02-03');
    ($this->gasto)('0.15', '2026-02-04');
    ($this->gasto)('1234.56', '2026-02-05', $this->lazer);
    ($this->gasto)('0.07', '2026-02-20', $this->lazer);

    $resumo = resumoDe($this->user, '2026-02');
    $somaDasCategorias = array_reduce(
        $resumo['categorias'],
        fn (string $soma, array $categoria) => bcadd($soma, $categoria['total'], 2),
        '0.00',
    );

    expect($resumo['total'])->toBe('1284.68')
        ->and($somaDasCategorias)->toBe($resumo['total']);
});

test('lista as categorias com gasto no mês, da maior para a menor', function () {
    ($this->gasto)('10.00', '2026-02-03');
    ($this->gasto)('50.00', '2026-02-04', $this->lazer);
    Categoria::factory()->for($this->user)->create(['nome' => 'Sem gastos']);

    expect(resumoDe($this->user, '2026-02')['categorias'])->toBe([
        ['id' => $this->lazer->id, 'nome' => 'Lazer', 'limite' => null, 'total' => '50.00'],
        ['id' => $this->mercado->id, 'nome' => 'Mercado', 'limite' => null, 'total' => '10.00'],
    ]);
});

test('um mês sem gastos tem total 0.00 e nenhuma categoria (T4.8)', function () {
    ($this->gasto)('10.00', '2026-03-01');

    expect(resumoDe($this->user, '2026-02'))->toBe(['total' => '0.00', 'categorias' => []]);
});

test('só soma os gastos do usuário informado (T4.9, RN05)', function () {
    ($this->gasto)('10.00', '2026-02-10');
    $outro = User::factory()->create();
    Gasto::factory()->for($outro)->for(Categoria::factory()->for($outro))->create(['valor' => '999.00', 'data' => '2026-02-10']);

    $resumo = resumoDe($this->user, '2026-02');

    expect($resumo['total'])->toBe('10.00')
        ->and(array_column($resumo['categorias'], 'nome'))->toBe(['Mercado']);
});
