<?php

use App\Actions\Categorias\CriarCategoriasIniciais;
use App\Models\Categoria;
use App\Models\User;

test('excluir uma conta com categorias remove as dela e mantém as de outros usuários (T1.9)', function () {
    $user = User::factory()->create();
    app(CriarCategoriasIniciais::class)->handle($user);
    $outro = User::factory()->create();
    $categoriaDoOutro = Categoria::factory()->for($outro)->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertModelMissing($user);
    expect(Categoria::where('user_id', $user->id)->exists())->toBeFalse();
    $this->assertModelExists($categoriaDoOutro);
    $this->assertModelExists($outro);
});

test('com a senha incorreta, nem a conta nem as categorias são apagadas', function () {
    $user = User::factory()->create();
    app(CriarCategoriasIniciais::class)->handle($user);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'senha-errada'])
        ->assertSessionHasErrors('password');

    $this->assertModelExists($user);
    expect($user->categorias()->count())->toBe(6);
});

test('uma conta criada pelo cadastro, com as categorias iniciais, pode ser excluída', function () {
    $this->post(route('register.store'), [
        'name' => 'Pessoa Nova',
        'email' => 'nova@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::where('email', 'nova@example.com')->exists())->toBeFalse()
        ->and(Categoria::count())->toBe(0);
});
