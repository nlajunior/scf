<?php

use App\Actions\Limites\CalcularFaixaDoLimite;
use App\Enums\FaixaLimite;

// T5.2, CA5.3 e CA5.4: limite de R$ 500,00 (D07).
test('a faixa segue 80% e 100% do limite', function (string $total, ?FaixaLimite $esperada) {
    expect((new CalcularFaixaDoLimite)->handle($total, '500.00'))->toBe($esperada);
})->with([
    '0,00' => ['0.00', null],
    '399,99' => ['399.99', null],
    '400,00 (80%)' => ['400.00', FaixaLimite::Proximo],
    '450,00' => ['450.00', FaixaLimite::Proximo],
    '500,00 (100%)' => ['500.00', FaixaLimite::Proximo],
    '500,01' => ['500.01', FaixaLimite::Ultrapassado],
    '1.000,00' => ['1000.00', FaixaLimite::Ultrapassado],
]);

// T5.3: sem limite, nenhum aviso.
test('categoria sem limite nunca tem aviso', function () {
    expect((new CalcularFaixaDoLimite)->handle('99999.00', null))->toBeNull();
});

test('limites com centavos também respeitam os 80% exatos', function () {
    $faixa = new CalcularFaixaDoLimite;

    // 80% de 0,10 é 0,08.
    expect($faixa->handle('0.07', '0.10'))->toBeNull()
        ->and($faixa->handle('0.08', '0.10'))->toBe(FaixaLimite::Proximo)
        ->and($faixa->handle('0.11', '0.10'))->toBe(FaixaLimite::Ultrapassado);
});

test('o percentual é arredondado para baixo', function () {
    $faixa = new CalcularFaixaDoLimite;

    expect($faixa->percentual('399.99', '500.00'))->toBe(79)
        ->and($faixa->percentual('400.00', '500.00'))->toBe(80)
        ->and($faixa->percentual('500.01', '500.00'))->toBe(100)
        ->and($faixa->percentual('760.00', '500.00'))->toBe(152);
});
