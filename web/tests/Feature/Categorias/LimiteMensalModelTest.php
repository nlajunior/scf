<?php

use App\Models\Categoria;

test('a categoria nasce sem limite mensal (RN09)', function () {
    $categoria = Categoria::factory()->create();

    expect($categoria->fresh()->limite_mensal)->toBeNull();
});

test('o limite mensal é guardado em decimal e lido como texto (RNF08)', function () {
    $categoria = Categoria::factory()->comLimite('500.1')->create();

    expect($categoria->fresh()->limite_mensal)->toBe('500.10');
});
