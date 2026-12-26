<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Database\QueryException;

test('o usuário dono pode ver, editar e excluir o gasto (RN05)', function () {
    $gasto = Gasto::factory()->create();
    $dono = $gasto->user;

    expect($dono->can('view', $gasto))->toBeTrue()
        ->and($dono->can('update', $gasto))->toBeTrue()
        ->and($dono->can('delete', $gasto))->toBeTrue();
});

test('outro usuário não pode ver, editar nem excluir o gasto (RN05)', function () {
    $gasto = Gasto::factory()->create();
    $outro = User::factory()->create();

    expect($outro->can('view', $gasto))->toBeFalse()
        ->and($outro->can('update', $gasto))->toBeFalse()
        ->and($outro->can('delete', $gasto))->toBeFalse();
});

test('qualquer usuário pode listar e criar os próprios gastos', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Gasto::class))->toBeTrue()
        ->and($user->can('create', Gasto::class))->toBeTrue();
});

test('a factory cria o gasto com uma categoria do mesmo usuário (RN04)', function () {
    $gasto = Gasto::factory()->create();

    expect($gasto->categoria->user_id)->toBe($gasto->user_id);
});

test('os relacionamentos ligam gasto, usuário e categoria', function () {
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();
    Gasto::factory()->count(2)->for($user)->for($categoria)->create();
    Gasto::factory()->create();

    expect($user->gastos)->toHaveCount(2)
        ->and($categoria->gastos)->toHaveCount(2)
        ->and($user->gastos->first()->categoria->is($categoria))->toBeTrue();
});

test('o valor é lido como texto com duas casas, sem ponto flutuante (RNF08)', function () {
    $gasto = Gasto::factory()->create(['valor' => '49.9']);

    expect($gasto->refresh()->valor)->toBe('49.90');
});

test('a data é serializada no formato Y-m-d', function () {
    $gasto = Gasto::factory()->create(['data' => '2026-03-10']);

    expect($gasto->refresh()->toArray()['data'])->toBe('2026-03-10');
});

test('o banco impede excluir uma categoria que tenha gastos (RN07)', function () {
    $gasto = Gasto::factory()->create();

    $gasto->categoria->delete();
})->throws(QueryException::class, 'gastos_categoria_id_foreign');
