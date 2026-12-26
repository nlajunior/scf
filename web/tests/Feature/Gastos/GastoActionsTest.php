<?php

use App\Actions\Gastos\AtualizarGasto;
use App\Actions\Gastos\CriarGasto;
use App\Actions\Gastos\ExcluirGasto;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

test('CriarGasto grava o gasto para o usuário informado (T2.1)', function () {
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();

    $gasto = app(CriarGasto::class)->handle($user, [
        'categoria_id' => $categoria->id,
        'descricao' => 'Mercado do mês',
        'valor' => '49.90',
        'data' => '2026-03-10',
    ]);

    expect($gasto->user_id)->toBe($user->id)
        ->and($gasto->categoria_id)->toBe($categoria->id);
    $this->assertDatabaseHas('gastos', [
        'id' => $gasto->id,
        'descricao' => 'Mercado do mês',
        'valor' => '49.90',
        'data' => '2026-03-10',
    ]);
});

test('CriarGasto recusa a categoria de outro usuário (RN04)', function () {
    $user = User::factory()->create();
    $categoriaDeOutro = Categoria::factory()->create();

    app(CriarGasto::class)->handle($user, [
        'categoria_id' => $categoriaDeOutro->id,
        'descricao' => 'Tentativa',
        'valor' => '10.00',
        'data' => '2026-03-10',
    ]);
})->throws(ModelNotFoundException::class);

test('AtualizarGasto altera os dados no banco (T2.8)', function () {
    $gasto = Gasto::factory()->create();
    $novaCategoria = Categoria::factory()->for($gasto->user)->create();

    app(AtualizarGasto::class)->handle($gasto, [
        'categoria_id' => $novaCategoria->id,
        'descricao' => 'Descrição nova',
        'valor' => '12.34',
        'data' => '2026-01-02',
    ]);

    $this->assertDatabaseHas('gastos', [
        'id' => $gasto->id,
        'categoria_id' => $novaCategoria->id,
        'descricao' => 'Descrição nova',
        'valor' => '12.34',
        'data' => '2026-01-02',
    ]);
});

test('AtualizarGasto recusa a categoria de outro usuário e não altera o gasto (RN04)', function () {
    $gasto = Gasto::factory()->create(['descricao' => 'Original']);

    expect(fn () => app(AtualizarGasto::class)->handle($gasto, [
        'categoria_id' => Categoria::factory()->create()->id,
        'descricao' => 'Alterada',
        'valor' => '1.00',
        'data' => '2026-01-02',
    ]))->toThrow(ModelNotFoundException::class);

    expect($gasto->refresh()->descricao)->toBe('Original');
});

test('ExcluirGasto remove o gasto do banco (T2.9)', function () {
    $gasto = Gasto::factory()->create();

    app(ExcluirGasto::class)->handle($gasto);

    $this->assertModelMissing($gasto);
});
