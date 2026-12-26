<?php

use App\Models\Categoria;
use App\Models\User;

// T5.1 e CA5.1: o limite é opcional e, quando informado, maior que zero.
test('o limite aceita vazio e valores positivos e recusa zero e negativos', function (?string $limite, bool $aceito, ?string $gravado = null) {
    $user = User::factory()->create();

    $resposta = $this->actingAs($user)->post(route('categorias.store'), [
        'nome' => 'Mercado',
        'limite_mensal' => $limite,
    ]);

    if ($aceito) {
        $resposta->assertSessionHasNoErrors()->assertRedirect(route('categorias.index'));
        expect($user->categorias()->sole()->limite_mensal)->toBe($gravado);
    } else {
        $resposta->assertSessionHasErrors(['limite_mensal' => 'O limite deve ser maior que zero.']);
        expect($user->categorias()->exists())->toBeFalse();
    }
})->with([
    'vazio' => ['', true, null],
    'nulo' => [null, true, null],
    '0' => ['0', false],
    '-1' => ['-1', false],
    '500' => ['500', true, '500.00'],
    '500,50 com vírgula' => ['500,50', true, '500.50'],
    'R$ 1.500,00' => ['R$ 1.500,00', true, '1500.00'],
]);

test('o limite recusa texto e mais de duas casas decimais', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('categorias.store'), ['nome' => 'Mercado', 'limite_mensal' => 'muito'])
        ->assertSessionHasErrors(['limite_mensal' => 'Informe um limite numérico, como 500,00.']);

    $this->actingAs(User::factory()->create())
        ->post(route('categorias.store'), ['nome' => 'Mercado', 'limite_mensal' => '10,123'])
        ->assertSessionHasErrors(['limite_mensal' => 'O limite deve ter no máximo duas casas decimais.']);
});

test('o limite pode ser definido, alterado e removido na edição (CA5.2)', function () {
    $categoria = Categoria::factory()->create(['nome' => 'Lazer']);
    $editar = fn (?string $limite) => $this->actingAs($categoria->user)
        ->put(route('categorias.update', $categoria), ['nome' => 'Lazer', 'limite_mensal' => $limite])
        ->assertSessionHasNoErrors();

    $editar('300,00');
    expect($categoria->fresh()->limite_mensal)->toBe('300.00');

    $editar('450');
    expect($categoria->fresh()->limite_mensal)->toBe('450.00');

    $editar('');
    expect($categoria->fresh()->limite_mensal)->toBeNull();
});

test('editar só o nome mantém o limite quando o campo vem preenchido', function () {
    $categoria = Categoria::factory()->comLimite('200.00')->create();

    $this->actingAs($categoria->user)
        ->put(route('categorias.update', $categoria), ['nome' => 'Novo nome', 'limite_mensal' => '200.00'])
        ->assertSessionHasNoErrors();

    expect($categoria->fresh())->nome->toBe('Novo nome')->limite_mensal->toBe('200.00');
});
