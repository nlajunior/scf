<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('gravar 49,90 e ler de volta devolve "49.90" (T2.12, RNF08)', function () {
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('gastos.store'), [
            'descricao' => 'Mercado',
            'valor' => '49,90',
            'data' => today()->toDateString(),
            'categoria_id' => $categoria->id,
        ])
        ->assertSessionHasNoErrors();

    $gasto = Gasto::where('user_id', $user->id)->sole();
    expect($gasto->valor)->toBe('49.90');

    $this->get(route('gastos.index'))
        ->assertInertia(fn (Assert $page) => $page->where('gastos.data.0.valor', '49.90'));
});
