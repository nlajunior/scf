<?php

use App\Models\Categoria;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('visitante é levado ao login ao abrir as categorias (HU03)', function () {
    $this->get(route('categorias.index'))->assertRedirect(route('login'));
});

test('a lista mostra somente as categorias do usuário, em ordem alfabética (T1.6)', function () {
    $user = User::factory()->create();
    $user->categorias()->createMany([['nome' => 'Transporte'], ['nome' => 'Alimentação']]);
    Categoria::factory()->create(['nome' => 'De outra pessoa']);

    $this->actingAs($user)
        ->get(route('categorias.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('categorias/Index')
            ->has('categorias', 2)
            ->where('categorias.0.nome', 'Alimentação')
            ->where('categorias.1.nome', 'Transporte'),
        );
});

test('as props enviam somente id, nome e limite da categoria (ADR, regra 1)', function () {
    $categoria = Categoria::factory()->comLimite('500.00')->create();

    $this->actingAs($categoria->user)
        ->get(route('categorias.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categorias.0', fn (Assert $item) => $item
                ->where('id', $categoria->id)
                ->where('nome', $categoria->nome)
                ->where('limite_mensal', '500.00')
                ->etc(false),
            ),
        );

    $this->actingAs($categoria->user)
        ->get(route('categorias.edit', $categoria))
        ->assertInertia(fn (Assert $page) => $page
            ->component('categorias/Edit')
            ->where('categoria', ['id' => $categoria->id, 'nome' => $categoria->nome, 'limite_mensal' => '500.00']),
        );
});

test('a tela de nova categoria é exibida', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('categorias.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('categorias/Create'));
});

test('criar, editar e excluir categoria pelas telas atualiza o banco (T1.2)', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('categorias.store'), ['nome' => 'Pets'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('categorias.index'));
    $categoria = $user->categorias()->where('nome', 'Pets')->firstOrFail();

    $this->put(route('categorias.update', $categoria), ['nome' => 'Animais'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('categorias.index'));
    expect($categoria->refresh()->nome)->toBe('Animais');

    $this->delete(route('categorias.destroy', $categoria))
        ->assertRedirect(route('categorias.index'));
    $this->assertModelMissing($categoria);
});

test('o user_id enviado no formulário é ignorado', function () {
    $user = User::factory()->create();
    $outro = User::factory()->create();

    $this->actingAs($user)
        ->post(route('categorias.store'), ['nome' => 'Pets', 'user_id' => $outro->id]);

    expect($user->categorias()->where('nome', 'Pets')->exists())->toBeTrue()
        ->and($outro->categorias()->exists())->toBeFalse();
});

test('abrir, editar e excluir a categoria de outro usuário responde 403 e não altera nada (T1.7)', function () {
    $categoria = Categoria::factory()->create(['nome' => 'Original']);
    $this->actingAs(User::factory()->create());

    $this->get(route('categorias.edit', $categoria))->assertForbidden();
    $this->put(route('categorias.update', $categoria), ['nome' => 'Alterada'])->assertForbidden();
    $this->delete(route('categorias.destroy', $categoria))->assertForbidden();

    $this->assertModelExists($categoria);
    expect($categoria->refresh()->nome)->toBe('Original');
});
