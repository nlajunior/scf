<?php

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('o usuário dono pode ver, editar e excluir a categoria (RN05)', function () {
    $categoria = Categoria::factory()->create();
    $dono = $categoria->user;

    expect($dono->can('view', $categoria))->toBeTrue()
        ->and($dono->can('update', $categoria))->toBeTrue()
        ->and($dono->can('delete', $categoria))->toBeTrue();
});

test('outro usuário não pode ver, editar nem excluir a categoria (RN05)', function () {
    $categoria = Categoria::factory()->create();
    $outro = User::factory()->create();

    expect($outro->can('view', $categoria))->toBeFalse()
        ->and($outro->can('update', $categoria))->toBeFalse()
        ->and($outro->can('delete', $categoria))->toBeFalse();
});

test('qualquer usuário pode listar e criar as próprias categorias', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Categoria::class))->toBeTrue()
        ->and($user->can('create', Categoria::class))->toBeTrue();
});

test('o relacionamento traz somente as categorias do usuário', function () {
    $user = User::factory()->create();
    Categoria::factory()->count(2)->for($user)->create();
    Categoria::factory()->create();

    expect($user->categorias)->toHaveCount(2)
        ->each(fn ($categoria) => $categoria->user_id->toBe($user->id));
});

test('o banco recusa um nome repetido para o mesmo usuário, sem diferenciar maiúsculas (RN06)', function () {
    $user = User::factory()->create();
    $user->categorias()->create(['nome' => 'Lazer']);

    $user->categorias()->create(['nome' => 'lazer']);
})->throws(UniqueConstraintViolationException::class);

test('o banco aceita o mesmo nome para usuários diferentes (RN06)', function () {
    User::factory()->create()->categorias()->create(['nome' => 'Pets']);
    User::factory()->create()->categorias()->create(['nome' => 'Pets']);

    expect(Categoria::where('nome', 'Pets')->count())->toBe(2);
});
