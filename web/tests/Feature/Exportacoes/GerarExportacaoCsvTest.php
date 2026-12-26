<?php

use App\Actions\Exportacoes\SolicitarExportacao;
use App\Enums\StatusExportacao;
use App\Jobs\GerarExportacaoCsv;
use App\Models\Categoria;
use App\Models\Exportacao;
use App\Models\Gasto;
use App\Models\User;
use App\Support\CsvDeGastos;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/**
 * Linhas do CSV gerado, já separadas em células, sem o BOM.
 *
 * @return list<list<string>>
 */
function linhasDoCsv(Exportacao $exportacao): array
{
    $conteudo = Storage::disk('local')->get($exportacao->caminho);
    expect($conteudo)->toStartWith(CsvDeGastos::BOM);

    $linhas = preg_split('/\r?\n/', trim(substr($conteudo, strlen(CsvDeGastos::BOM))));

    return array_map(fn (string $linha) => str_getcsv($linha, ';', '"', ''), $linhas);
}

function executar(Exportacao $exportacao): Exportacao
{
    app()->call([new GerarExportacaoCsv($exportacao), 'handle']);

    return $exportacao->fresh();
}

beforeEach(function () {
    Storage::fake('local');
    // A fila dos testes é sync: sem o fake, o job rodaria dentro do
    // SolicitarExportacao. Aqui cada teste executa o job quando quer.
    Queue::fake();
    $this->user = User::factory()->create();
    $this->mercado = Categoria::factory()->for($this->user)->create(['nome' => 'Mercado']);
    $this->lazer = Categoria::factory()->for($this->user)->create(['nome' => 'Lazer']);
});

// T5.6
test('solicitar a exportação grava o pedido e envia o job com os filtros', function () {
    $this->actingAs($this->user)
        ->from(route('gastos.index'))
        ->post(route('exportacoes.store'), ['inicio' => '2026-03-01', 'fim' => '2026-03-31', 'categoria' => $this->lazer->id])
        ->assertRedirect(route('gastos.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Exportação solicitada. O arquivo fica pronto em instantes.']);

    $exportacao = $this->user->exportacoes()->sole();
    expect($exportacao->status)->toBe(StatusExportacao::Processando)
        ->and($exportacao->filtros)->toEqual(['inicio' => '2026-03-01', 'fim' => '2026-03-31', 'categoria_id' => $this->lazer->id]);

    Queue::assertPushed(GerarExportacaoCsv::class, fn (GerarExportacaoCsv $job) => $job->exportacao->is($exportacao) && $job->afterCommit === true);
});

test('filtros inválidos não criam exportação', function () {
    $this->actingAs($this->user)
        ->post(route('exportacoes.store'), ['inicio' => '2026-03-31', 'fim' => '2026-03-01'])
        ->assertSessionHasErrors('fim');

    expect($this->user->exportacoes()->exists())->toBeFalse();
    Queue::assertNothingPushed();
});

// T5.7 e CA5.6: todos os gastos do filtro, e não só os de uma página.
test('o job gera o arquivo com cabeçalho e uma linha por gasto do filtro', function () {
    Gasto::factory()->count(20)->for($this->user)->for($this->mercado)->create(['data' => '2026-03-10']);
    Gasto::factory()->for($this->user)->for($this->lazer)->create(['data' => '2026-03-10']);
    Gasto::factory()->for($this->user)->for($this->mercado)->create(['data' => '2026-04-01']);
    Gasto::factory()->create(['data' => '2026-03-10']);

    $exportacao = executar(app(SolicitarExportacao::class)->handle($this->user, [
        'inicio' => '2026-03-01', 'fim' => '2026-03-31', 'categoria_id' => $this->mercado->id,
    ]));

    $linhas = linhasDoCsv($exportacao);
    expect($exportacao->status)->toBe(StatusExportacao::Concluida)
        ->and($exportacao->linhas)->toBe(20)
        ->and($exportacao->caminho)->toBe("exportacoes/{$this->user->id}/{$exportacao->id}.csv")
        ->and($exportacao->expira_em->equalTo($exportacao->concluida_em->addHours(24)))->toBeTrue()
        ->and($linhas)->toHaveCount(21)
        ->and($linhas[0])->toBe(['Data', 'Descrição', 'Categoria', 'Valor (R$)']);
});

test('cada linha traz data, descrição, categoria e valor no formato brasileiro (CA5.7)', function () {
    Gasto::factory()->for($this->user)->for($this->mercado)->create(['descricao' => 'Pão de açúcar; "integral"', 'valor' => '1234.50', 'data' => '2026-03-05']);
    Gasto::factory()->for($this->user)->for($this->lazer)->create(['descricao' => 'Cinema', 'valor' => '30.00', 'data' => '2026-03-09']);

    $linhas = linhasDoCsv(executar(app(SolicitarExportacao::class)->handle($this->user, ['inicio' => null, 'fim' => null, 'categoria_id' => null])));

    expect(array_slice($linhas, 1))->toBe([
        ['09/03/2026', 'Cinema', 'Lazer', '30,00'],
        ['05/03/2026', 'Pão de açúcar; "integral"', 'Mercado', '1234,50'],
    ]);
});

// T5.8
test('executar o mesmo job duas vezes deixa um único arquivo, sem linhas repetidas', function () {
    Gasto::factory()->count(3)->for($this->user)->for($this->mercado)->create();
    $exportacao = app(SolicitarExportacao::class)->handle($this->user, ['inicio' => null, 'fim' => null, 'categoria_id' => null]);

    executar($exportacao);
    $concluidaEm = $exportacao->fresh()->concluida_em;
    $this->travel(5)->minutes();
    executar($exportacao);

    expect(Storage::disk('local')->allFiles('exportacoes'))->toBe(["exportacoes/{$this->user->id}/{$exportacao->id}.csv"])
        ->and(linhasDoCsv($exportacao->fresh()))->toHaveCount(4)
        ->and($exportacao->fresh()->concluida_em->equalTo($concluidaEm))->toBeTrue();
});

test('uma nova tentativa depois de falhar no meio substitui o arquivo parcial', function () {
    Gasto::factory()->count(2)->for($this->user)->for($this->mercado)->create();
    $exportacao = app(SolicitarExportacao::class)->handle($this->user, ['inicio' => null, 'fim' => null, 'categoria_id' => null]);
    Storage::disk('local')->put(GerarExportacaoCsv::caminho($exportacao), "parcial\nlixo\n");

    expect(linhasDoCsv(executar($exportacao)))->toHaveCount(3);
});

// T5.9
test('células que começam com =, +, - ou @ são exportadas como texto', function () {
    foreach (['=SOMA(1;2)', '+5', '-3', '@cmd', 'Normal'] as $descricao) {
        Gasto::factory()->for($this->user)->for($this->mercado)->create(['descricao' => $descricao]);
    }
    $categoriaPerigosa = Categoria::factory()->for($this->user)->create(['nome' => '=HIPERLINK("x")']);
    Gasto::factory()->for($this->user)->for($categoriaPerigosa)->create(['descricao' => 'Ok']);

    $linhas = linhasDoCsv(executar(app(SolicitarExportacao::class)->handle($this->user, ['inicio' => null, 'fim' => null, 'categoria_id' => null])));
    $descricoes = array_column(array_slice($linhas, 1), 1);
    $categorias = array_column(array_slice($linhas, 1), 2);

    expect($descricoes)->toContain("'=SOMA(1;2)", "'+5", "'-3", "'@cmd", 'Normal')
        ->and($categorias)->toContain("'=HIPERLINK(\"x\")");
});

test('uma exportação que já saiu de "em processamento" não é gerada de novo', function () {
    $falha = Exportacao::factory()->for($this->user)->comFalha()->create();

    executar($falha);

    expect($falha->fresh()->status)->toBe(StatusExportacao::Falha)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('quando as tentativas acabam, a exportação fica com falha e sem arquivo parcial (T5.12)', function () {
    $exportacao = app(SolicitarExportacao::class)->handle($this->user, ['inicio' => null, 'fim' => null, 'categoria_id' => null]);
    Storage::disk('local')->put(GerarExportacaoCsv::caminho($exportacao), 'parcial');

    (new GerarExportacaoCsv($exportacao))->failed(new RuntimeException('Disco cheio'));

    expect($exportacao->fresh())->status->toBe(StatusExportacao::Falha)->caminho->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('o job tem tentativas e intervalo e é descartado se a exportação sumir', function () {
    $job = new GerarExportacaoCsv(Exportacao::factory()->create());

    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([10, 60])
        ->and($job->deleteWhenMissingModels)->toBeTrue();
});
