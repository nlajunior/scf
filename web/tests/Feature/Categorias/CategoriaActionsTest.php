<?php

use App\Actions\Categorias\AtualizarCategoria;
use App\Actions\Categorias\CriarCategoria;
use App\Actions\Categorias\CriarCategoriasIniciais;
use App\Actions\Categorias\ExcluirCategoria;
use App\Models\Categoria;
use App\Models\User;

test('CriarCategoria grava a categoria para o usuário informado (T1.2)', function () {
    $user = User::factory()->create();

    $categoria = app(CriarCategoria::class)->handle($user, ['nome' => 'Pets', 'limite_mensal' => null]);

    expect($categoria->exists)->toBeTrue()
        ->and($categoria->user_id)->toBe($user->id);
    $this->assertDatabaseHas('categorias', ['user_id' => $user->id, 'nome' => 'Pets']);
});

test('AtualizarCategoria altera o nome no banco (T1.2)', function () {
    $categoria = Categoria::factory()->create(['nome' => 'Pets']);

    app(AtualizarCategoria::class)->handle($categoria, ['nome' => 'Animais', 'limite_mensal' => null]);

    $this->assertDatabaseHas('categorias', ['id' => $categoria->id, 'nome' => 'Animais']);
});

test('ExcluirCategoria remove a categoria do banco (T1.2)', function () {
    $categoria = Categoria::factory()->create();

    app(ExcluirCategoria::class)->handle($categoria);

    $this->assertModelMissing($categoria);
});

test('CriarCategoriasIniciais cria as seis categorias do RF07 para o usuário', function () {
    $user = User::factory()->create();
    $outro = User::factory()->create();

    app(CriarCategoriasIniciais::class)->handle($user);

    expect($user->categorias()->pluck('nome')->all())
        ->toEqualCanonicalizing(['Alimentação', 'Moradia', 'Transporte', 'Saúde', 'Lazer', 'Outros'])
        ->and($outro->categorias()->count())->toBe(0);
});
