<?php

use App\Actions\Limites\AvisosDeLimite;
use App\Enums\FaixaLimite;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;

function avisosDe(User $user, string $mes, ?int $categoriaId = null): array
{
    return app(AvisosDeLimite::class)->handle($user, CarbonImmutable::parse("{$mes}-01"), $categoriaId);
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->gastar = fn (Categoria $categoria, string $valor, string $data) => Gasto::factory()
        ->for($this->user)->for($categoria)->create(['valor' => $valor, 'data' => $data]);
});

test('soma os gastos do mês e indica a faixa de cada categoria com limite', function () {
    $mercado = Categoria::factory()->for($this->user)->comLimite('500.00')->create(['nome' => 'Mercado']);
    $lazer = Categoria::factory()->for($this->user)->comLimite('100.00')->create(['nome' => 'Lazer']);
    ($this->gastar)($mercado, '250.00', '2026-03-01');
    ($this->gastar)($mercado, '150.00', '2026-03-31');
    ($this->gastar)($lazer, '100.01', '2026-03-10');

    expect(avisosDe($this->user, '2026-03'))->toBe([
        ['categoria_id' => $lazer->id, 'nome' => 'Lazer', 'limite' => '100.00', 'total' => '100.01', 'percentual' => 100, 'faixa' => FaixaLimite::Ultrapassado],
        ['categoria_id' => $mercado->id, 'nome' => 'Mercado', 'limite' => '500.00', 'total' => '400.00', 'percentual' => 80, 'faixa' => FaixaLimite::Proximo],
    ]);
});

test('categorias abaixo de 80% e sem limite não geram aviso (T5.3)', function () {
    $semLimite = Categoria::factory()->for($this->user)->create();
    $abaixo = Categoria::factory()->for($this->user)->comLimite('500.00')->create();
    ($this->gastar)($semLimite, '9000.00', '2026-03-10');
    ($this->gastar)($abaixo, '399.99', '2026-03-10');

    expect(avisosDe($this->user, '2026-03'))->toBe([]);
});

test('gastos de outros meses não contam para o aviso (T5.4, CA5.2)', function () {
    $mercado = Categoria::factory()->for($this->user)->comLimite('500.00')->create();
    ($this->gastar)($mercado, '450.00', '2026-02-28');
    ($this->gastar)($mercado, '450.00', '2026-04-01');
    ($this->gastar)($mercado, '100.00', '2026-03-15');

    expect(avisosDe($this->user, '2026-03'))->toBe([])
        // O mesmo limite vale em fevereiro e em abril.
        ->and(avisosDe($this->user, '2026-02')[0]['faixa'])->toBe(FaixaLimite::Proximo)
        ->and(avisosDe($this->user, '2026-04')[0]['faixa'])->toBe(FaixaLimite::Proximo);
});

test('pode olhar uma só categoria', function () {
    $mercado = Categoria::factory()->for($this->user)->comLimite('100.00')->create();
    $lazer = Categoria::factory()->for($this->user)->comLimite('100.00')->create();
    ($this->gastar)($mercado, '200.00', '2026-03-10');
    ($this->gastar)($lazer, '200.00', '2026-03-10');

    expect(array_column(avisosDe($this->user, '2026-03', $lazer->id), 'categoria_id'))->toBe([$lazer->id]);
});

test('gastos e categorias de outro usuário não entram (RN05)', function () {
    $outro = User::factory()->create();
    $categoriaDoOutro = Categoria::factory()->for($outro)->comLimite('10.00')->create();
    Gasto::factory()->for($outro)->for($categoriaDoOutro)->create(['valor' => '50.00', 'data' => '2026-03-10']);

    expect(avisosDe($this->user, '2026-03'))->toBe([])
        ->and(avisosDe($this->user, '2026-03', $categoriaDoOutro->id))->toBe([]);
});
