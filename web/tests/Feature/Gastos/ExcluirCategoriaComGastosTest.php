<?php

use App\Actions\Categorias\ExcluirCategoria;
use App\Exceptions\CategoriaComGastosException;
use App\Models\Categoria;
use App\Models\Gasto;

test('ExcluirCategoria recusa uma categoria com gastos (RN07)', function () {
    $gasto = Gasto::factory()->create();

    app(ExcluirCategoria::class)->handle($gasto->categoria);
})->throws(CategoriaComGastosException::class);

test('excluir categoria com gastos é recusado e o motivo é exibido (T2.11, CA2.10)', function () {
    $gasto = Gasto::factory()->create();
    $categoria = $gasto->categoria;

    $this->actingAs($gasto->user)
        ->delete(route('categorias.destroy', $categoria))
        ->assertRedirect(route('categorias.index'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => "A categoria {$categoria->nome} tem gastos e não pode ser excluída.",
        ]);

    $this->assertModelExists($categoria);
    $this->assertModelExists($gasto);
});

test('excluir categoria sem gastos remove a categoria (T2.11)', function () {
    $categoria = Categoria::factory()->create();

    $this->actingAs($categoria->user)
        ->delete(route('categorias.destroy', $categoria))
        ->assertRedirect(route('categorias.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $this->assertModelMissing($categoria);
});
