<?php

use App\Http\Requests\Categorias\SalvarCategoriaRequest;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Rotas só para os testes, que recebem o Form Request e não fazem mais nada.
// As rotas reais chegam com o controller.
beforeEach(function () {
    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('/_teste/categorias', fn (SalvarCategoriaRequest $request) => 'ok');
        Route::put('/_teste/categorias/{categoria}', fn (SalvarCategoriaRequest $request, Categoria $categoria) => 'ok');
    });
});

test('nome vazio é recusado com mensagem em português (T1.8)', function () {
    $this->actingAs(User::factory()->create())
        ->post('/_teste/categorias', ['nome' => ''])
        ->assertSessionHasErrors(['nome' => 'Informe o nome da categoria.']);
});

test('nome com 1, 2, 50 e 51 caracteres: aceitos apenas 2 e 50 (T1.8, D05)', function (int $tamanho, bool $aceito) {
    $resposta = $this->actingAs(User::factory()->create())
        ->post('/_teste/categorias', ['nome' => str_repeat('a', $tamanho)]);

    $aceito ? $resposta->assertSessionHasNoErrors() : $resposta->assertSessionHasErrors('nome');
})->with([
    '1 caractere' => [1, false],
    '2 caracteres' => [2, true],
    '50 caracteres' => [50, true],
    '51 caracteres' => [51, false],
]);

test('criar "lazer" quando já existe "Lazer" é recusado (T1.3)', function () {
    $user = User::factory()->create();
    $user->categorias()->create(['nome' => 'Lazer']);

    $this->actingAs($user)
        ->post('/_teste/categorias', ['nome' => 'lazer'])
        ->assertSessionHasErrors(['nome' => 'Você já tem uma categoria com esse nome.']);
});

test('salvar a edição sem mudar o nome é aceito (T1.4)', function () {
    $categoria = Categoria::factory()->create(['nome' => 'Lazer']);

    $this->actingAs($categoria->user)
        ->put("/_teste/categorias/{$categoria->id}", ['nome' => 'Lazer'])
        ->assertSessionHasNoErrors()
        ->assertOk();
});

test('editar para o nome de outra categoria do mesmo usuário é recusado (RN06)', function () {
    $user = User::factory()->create();
    $user->categorias()->create(['nome' => 'Lazer']);
    $categoria = $user->categorias()->create(['nome' => 'Pets']);

    $this->actingAs($user)
        ->put("/_teste/categorias/{$categoria->id}", ['nome' => 'LAZER'])
        ->assertSessionHasErrors('nome');
});

test('dois usuários podem criar "Pets" (T1.5)', function () {
    User::factory()->create()->categorias()->create(['nome' => 'Pets']);

    $this->actingAs(User::factory()->create())
        ->post('/_teste/categorias', ['nome' => 'Pets'])
        ->assertSessionHasNoErrors()
        ->assertOk();
});

test('editar a categoria de outro usuário é negado antes da validação (RN05)', function () {
    $categoria = Categoria::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put("/_teste/categorias/{$categoria->id}", ['nome' => ''])
        ->assertForbidden();
});
