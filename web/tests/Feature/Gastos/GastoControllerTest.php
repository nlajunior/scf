<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('visitante é levado ao login ao abrir os gastos (HU03)', function () {
    $this->get(route('gastos.index'))->assertRedirect(route('login'));
});

test('a lista mostra 15 gastos por página, do mais recente para o mais antigo (T2.7, RF02)', function () {
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();
    foreach (range(1, 16) as $dia) {
        Gasto::factory()->for($user)->for($categoria)->create([
            'descricao' => "Gasto do dia {$dia}",
            'data' => sprintf('2026-01-%02d', $dia),
        ]);
    }

    $this->actingAs($user)
        ->get(route('gastos.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('gastos/Index')
            ->has('gastos.data', 15)
            ->where('gastos.data.0.descricao', 'Gasto do dia 16')
            ->where('gastos.data.14.descricao', 'Gasto do dia 2')
            ->where('gastos.total', 16)
            ->where('gastos.last_page', 2),
        );

    $this->actingAs($user)
        ->get(route('gastos.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gastos.data', 1)
            ->where('gastos.data.0.descricao', 'Gasto do dia 1'),
        );
});

test('a lista mostra somente os gastos do usuário, com os campos necessários (RN05)', function () {
    $gasto = Gasto::factory()->create(['valor' => '49.90', 'data' => '2026-03-10']);
    Gasto::factory()->create();

    $this->actingAs($gasto->user)
        ->get(route('gastos.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gastos.data', 1)
            ->where('gastos.data.0', [
                'id' => $gasto->id,
                'descricao' => $gasto->descricao,
                'valor' => '49.90',
                'data' => '2026-03-10',
                'categoria' => $gasto->categoria->nome,
            ]),
        );
});

test('a tela de novo gasto traz as categorias do usuário e a data de hoje no fuso do Brasil', function () {
    $this->travelTo(Carbon::parse('2026-03-10 22:00', 'America/Fortaleza'));
    $user = User::factory()->create();
    $user->categorias()->createMany([['nome' => 'Transporte'], ['nome' => 'Alimentação']]);
    Categoria::factory()->create(['nome' => 'De outra pessoa']);

    $this->actingAs($user)
        ->get(route('gastos.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('gastos/Create')
            ->has('categorias', 2)
            ->where('categorias.0.nome', 'Alimentação')
            ->where('hoje', '2026-03-10'),
        );
});

test('cadastrar um gasto válido volta à lista com mensagem de sucesso (T2.1, CA2.1)', function () {
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('gastos.store'), [
            'descricao' => 'Mercado',
            'valor' => '49.90',
            'data' => today()->toDateString(),
            'categoria_id' => $categoria->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('gastos.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Gasto cadastrado.']);

    $this->assertDatabaseHas('gastos', ['user_id' => $user->id, 'descricao' => 'Mercado', 'valor' => '49.90']);
});

test('após um erro, os dados digitados voltam ao formulário (CA2.5)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('gastos.create'))
        ->post(route('gastos.store'), ['descricao' => 'Mercado', 'valor' => '0'])
        ->assertRedirect(route('gastos.create'))
        ->assertSessionHasErrors('valor')
        ->assertSessionHasInput('descricao', 'Mercado');
});

test('a tela de edição traz o gasto e editar com dados válidos e inválidos altera e recusa (T2.8)', function () {
    $gasto = Gasto::factory()->create(['descricao' => 'Original', 'valor' => '10.00', 'data' => '2026-01-05']);
    $this->actingAs($gasto->user);

    $this->get(route('gastos.edit', $gasto))
        ->assertInertia(fn (Assert $page) => $page
            ->component('gastos/Edit')
            ->where('gasto', [
                'id' => $gasto->id,
                'descricao' => 'Original',
                'valor' => '10.00',
                'data' => '2026-01-05',
                'categoria_id' => $gasto->categoria_id,
            ]),
        );

    $this->put(route('gastos.update', $gasto), [
        'descricao' => 'Alterado',
        'valor' => '12.50',
        'data' => '2026-01-06',
        'categoria_id' => $gasto->categoria_id,
    ])->assertRedirect(route('gastos.index'));
    expect($gasto->refresh()->descricao)->toBe('Alterado');

    $this->put(route('gastos.update', $gasto), [
        'descricao' => 'Alterado de novo',
        'valor' => '-5',
        'data' => '2026-01-06',
        'categoria_id' => $gasto->categoria_id,
    ])->assertSessionHasErrors('valor');
    expect($gasto->refresh()->descricao)->toBe('Alterado');
});

test('excluir o próprio gasto remove o registro (T2.9)', function () {
    $gasto = Gasto::factory()->create();

    $this->actingAs($gasto->user)
        ->delete(route('gastos.destroy', $gasto))
        ->assertRedirect(route('gastos.index'));

    $this->assertModelMissing($gasto);
});

test('abrir, editar e excluir o gasto de outro usuário responde 403 e não altera nada (T2.10)', function () {
    $gasto = Gasto::factory()->create(['descricao' => 'Original']);
    $this->actingAs(User::factory()->create());

    $this->get(route('gastos.edit', $gasto))->assertForbidden();
    $this->put(route('gastos.update', $gasto), ['descricao' => 'Alterado'])->assertForbidden();
    $this->delete(route('gastos.destroy', $gasto))->assertForbidden();

    $this->assertModelExists($gasto);
    expect($gasto->refresh()->descricao)->toBe('Original');
});
