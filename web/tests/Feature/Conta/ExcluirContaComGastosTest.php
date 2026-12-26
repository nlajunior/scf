<?php

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;

test('excluir uma conta com categorias e gastos remove os dados dela e mantém os de outros usuários (T2.13)', function () {
    $user = User::factory()->create();
    Gasto::factory()->count(3)->for($user)->create();
    $gastoDoOutro = Gasto::factory()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertModelMissing($user);
    expect(Gasto::where('user_id', $user->id)->exists())->toBeFalse()
        ->and(Categoria::where('user_id', $user->id)->exists())->toBeFalse();
    $this->assertModelExists($gastoDoOutro);
    $this->assertModelExists($gastoDoOutro->categoria);
    $this->assertModelExists($gastoDoOutro->user);
});
