<?php

use App\Http\Requests\Gastos\SalvarGastoRequest;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

// Rotas só para os testes, que recebem o Form Request e não fazem mais nada.
// As rotas reais chegam com o controller.
beforeEach(function () {
    Route::middleware(['web', 'auth'])->group(function () {
        Route::post('/_teste/gastos', fn (SalvarGastoRequest $request) => $request->dados());
        Route::put('/_teste/gastos/{gasto}', fn (SalvarGastoRequest $request, Gasto $gasto) => 'ok');
    });

    $this->user = User::factory()->create();
    $this->categoria = Categoria::factory()->for($this->user)->create();
    $this->travelTo(Carbon::parse('2026-03-10 12:00', 'America/Fortaleza'));
});

function dadosValidos(array $alteracoes = []): array
{
    return [
        'descricao' => 'Mercado do mês',
        'valor' => '49.90',
        'data' => '2026-03-10',
        'categoria_id' => test()->categoria->id,
        ...$alteracoes,
    ];
}

test('dados válidos são aceitos e chegam às Actions no formato certo', function () {
    $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos())
        ->assertSessionHasNoErrors()
        ->assertExactJson([
            'categoria_id' => $this->categoria->id,
            'descricao' => 'Mercado do mês',
            'valor' => '49.90',
            'data' => '2026-03-10',
        ]);
});

test('campos vazios são recusados com mensagens em português (RNF05)', function () {
    $this->actingAs($this->user)
        ->post('/_teste/gastos', [])
        ->assertSessionHasErrors([
            'descricao' => 'Informe a descrição do gasto.',
            'valor' => 'Informe o valor do gasto.',
            'data' => 'Informe a data do gasto.',
            'categoria_id' => 'Escolha uma categoria.',
        ]);
});

test('valores: aceitos apenas 0,01 e 99.999.999,99 (T2.2, RN01, D06)', function (string $valor, bool $aceito) {
    $resposta = $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['valor' => $valor]));

    $aceito ? $resposta->assertSessionHasNoErrors() : $resposta->assertSessionHasErrors('valor');
})->with([
    'zero' => ['0', false],
    'negativo' => ['-1', false],
    'um centavo' => ['0.01', true],
    'três casas decimais' => ['10.999', false],
    'máximo' => ['99999999.99', true],
    'acima do máximo' => ['100000000.00', false],
]);

test('datas de ontem, hoje e amanhã: recusada apenas a de amanhã (T2.3, RN02)', function (string $data, bool $aceita) {
    $resposta = $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['data' => $data]));

    $aceita
        ? $resposta->assertSessionHasNoErrors()
        : $resposta->assertSessionHasErrors(['data' => 'A data do gasto não pode ser futura.']);
})->with([
    'ontem' => ['2026-03-09', true],
    'hoje' => ['2026-03-10', true],
    'amanhã' => ['2026-03-11', false],
]);

test('às 22h no Brasil, já 1h do dia seguinte em UTC, o dia seguinte ainda é futuro (T2.4, D02)', function () {
    $this->travelTo(Carbon::parse('2026-03-10 22:00', 'America/Fortaleza'));

    $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['data' => '2026-03-11']))
        ->assertSessionHasErrors('data');

    $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['data' => '2026-03-10']))
        ->assertSessionHasNoErrors();
});

test('descrições com 2, 3, 255 e 256 caracteres: aceitas apenas 3 e 255 (T2.5, RN03)', function (int $tamanho, bool $aceita) {
    $resposta = $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['descricao' => str_repeat('a', $tamanho)]));

    $aceita ? $resposta->assertSessionHasNoErrors() : $resposta->assertSessionHasErrors('descricao');
})->with([
    '2 caracteres' => [2, false],
    '3 caracteres' => [3, true],
    '255 caracteres' => [255, true],
    '256 caracteres' => [256, false],
]);

test('categoria de outro usuário é recusada no campo categoria_id (T2.6, RN05)', function () {
    $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['categoria_id' => Categoria::factory()->create()->id]))
        ->assertSessionHasErrors(['categoria_id' => 'Escolha uma categoria válida.']);
});

test('editar o gasto de outro usuário é negado antes da validação (RN05)', function () {
    $gasto = Gasto::factory()->create();

    $this->actingAs($this->user)
        ->put("/_teste/gastos/{$gasto->id}", [])
        ->assertForbidden();
});

test('valores no formato brasileiro: aceitos apenas 0,01 e 99.999.999,99 (T2.2)', function (string $valor, bool $aceito) {
    $resposta = $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['valor' => $valor]));

    $aceito ? $resposta->assertSessionHasNoErrors() : $resposta->assertSessionHasErrors('valor');
})->with([
    'zero' => ['0', false],
    'negativo' => ['-1', false],
    'um centavo' => ['0,01', true],
    'três casas decimais' => ['10,999', false],
    'máximo' => ['99.999.999,99', true],
    'acima do máximo' => ['100.000.000,00', false],
]);

test('o valor com vírgula chega às Actions com ponto', function (string $digitado, string $esperado) {
    $this->actingAs($this->user)
        ->post('/_teste/gastos', dadosValidos(['valor' => $digitado]))
        ->assertSessionHasNoErrors()
        ->assertJsonPath('valor', $esperado);
})->with([
    'vírgula' => ['49,90', '49.90'],
    'milhar e vírgula' => ['1.234,56', '1234.56'],
    'com R$ e espaços' => ['R$ 1.234,56', '1234.56'],
    'uma casa decimal' => ['49,9', '49.9'],
    'ponto, sem vírgula' => ['49.90', '49.90'],
]);
