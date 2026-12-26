<?php

use App\Enums\StatusExportacao;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

// Com a fila sync dos testes, o job roda logo após o commit do pedido.
test('pedir a exportação pela rota gera o arquivo depois do commit', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $categoria = Categoria::factory()->for($user)->create();
    Gasto::factory()->count(3)->for($user)->for($categoria)->create();

    $this->actingAs($user)->post(route('exportacoes.store'))->assertSessionHasNoErrors();

    $exportacao = $user->exportacoes()->sole();
    expect($exportacao->status)->toBe(StatusExportacao::Concluida)
        ->and($exportacao->linhas)->toBe(3);
    Storage::disk('local')->assertExists($exportacao->caminho);
});
