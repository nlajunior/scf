<?php

use App\Models\Categoria;
use App\Models\User;
use Database\Seeders\DesempenhoSeeder;

test('o seeder cria 10.000 gastos válidos para um usuário e pode rodar de novo', function () {
    $this->seed(DesempenhoSeeder::class);
    $this->seed(DesempenhoSeeder::class);

    $user = User::where('email', DesempenhoSeeder::EMAIL)->sole();
    $gastos = $user->gastos();

    expect($gastos->count())->toBe(10_000)
        ->and($user->categorias()->count())->toBe(6)
        ->and((clone $gastos)->where('data', '>', today()->toDateString())->exists())->toBeFalse()
        ->and((clone $gastos)->where('valor', '<=', 0)->exists())->toBeFalse()
        ->and((clone $gastos)->whereNotIn('categoria_id', $user->categorias()->select('id'))->exists())->toBeFalse()
        ->and(Categoria::count())->toBe(6);
});

test('o seeder se recusa a rodar em produção', function () {
    app()->detectEnvironment(fn () => 'production');

    // Chamado direto: o db:seed, em produção, pede confirmação antes.
    expect(fn () => app(DesempenhoSeeder::class)->setContainer(app())->__invoke())
        ->toThrow(RuntimeException::class, 'O DesempenhoSeeder não roda em produção.');

    expect(User::where('email', DesempenhoSeeder::EMAIL)->exists())->toBeFalse();
});
