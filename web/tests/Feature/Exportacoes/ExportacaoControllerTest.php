<?php

use App\Enums\StatusExportacao;
use App\Jobs\GerarExportacaoCsv;
use App\Models\Categoria;
use App\Models\Exportacao;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
});

function concluidaComArquivo(User $user, string $conteudo = "\u{FEFF}Data;Descrição\n"): Exportacao
{
    $exportacao = Exportacao::factory()->for($user)->concluida()->create();
    Storage::disk('local')->put($exportacao->caminho, $conteudo);

    return $exportacao;
}

test('visitante é levado ao login', function () {
    $this->get(route('exportacoes.index'))->assertRedirect(route('login'));
});

// T5.12 e CA5.9
test('a tela mostra o status de cada exportação (CA5.9)', function () {
    $this->travelTo('2026-03-10 09:00');
    $processando = Exportacao::factory()->for($this->user)->create();
    $this->travelTo('2026-03-10 09:05');
    $falha = Exportacao::factory()->for($this->user)->comFalha()->create();
    $this->travelTo('2026-03-10 09:10');
    $concluida = concluidaComArquivo($this->user);
    Exportacao::factory()->create();

    $this->actingAs($this->user)
        ->get(route('exportacoes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('exportacoes/Index')
            ->has('exportacoes.data', 3)
            ->where('exportacoes.data.0.id', $concluida->id)
            ->where('exportacoes.data.0.rotulo', 'Concluída')
            ->where('exportacoes.data.0.disponivel', true)
            ->where('exportacoes.data.0.pedida_em', '2026-03-10 09:10')
            ->where('exportacoes.data.0.expira_em', '2026-03-11 09:10')
            ->where('exportacoes.data.1.id', $falha->id)
            ->where('exportacoes.data.1.status', 'falha')
            ->where('exportacoes.data.1.rotulo', 'Com falha')
            ->where('exportacoes.data.2.id', $processando->id)
            ->where('exportacoes.data.2.rotulo', 'Em processamento')
            ->where('exportacoes.data.2.disponivel', false),
        );
});

test('a exportação concluída pelo job e a que falhou aparecem com o status certo (T5.12)', function () {
    $ok = Exportacao::factory()->for($this->user)->create();
    $ruim = Exportacao::factory()->for($this->user)->create();

    app()->call([new GerarExportacaoCsv($ok), 'handle']);
    (new GerarExportacaoCsv($ruim))->failed(new RuntimeException('Falha simulada'));

    $this->actingAs($this->user)
        ->get(route('exportacoes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('exportacoes.data', fn ($itens) => collect($itens)->pluck('rotulo', 'id')->all() === [
                $ruim->id => 'Com falha',
                $ok->id => 'Concluída',
            ]),
        );
});

test('a tela descreve os filtros da exportação, mesmo com a categoria excluída', function () {
    $categoria = Categoria::factory()->for($this->user)->create(['nome' => 'Lazer']);
    Exportacao::factory()->for($this->user)->create(['filtros' => ['inicio' => '2026-03-01', 'fim' => null, 'categoria_id' => $categoria->id]]);
    Exportacao::factory()->for($this->user)->create(['filtros' => ['inicio' => null, 'fim' => null, 'categoria_id' => 999999]]);

    $this->actingAs($this->user)
        ->get(route('exportacoes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('exportacoes.data.1.filtros', ['inicio' => '2026-03-01', 'fim' => null, 'categoria' => 'Lazer'])
            ->where('exportacoes.data.0.filtros', ['inicio' => null, 'fim' => null, 'categoria' => 'Categoria excluída']),
        );
});

test('o dono baixa o arquivo dentro das 24 horas', function () {
    $this->travelTo('2026-03-10 09:10:05');
    $exportacao = concluidaComArquivo($this->user, "\u{FEFF}Data;Descrição\n10/03/2026;Pão\n");

    $resposta = $this->actingAs($this->user)->get(route('exportacoes.download', $exportacao));

    $resposta->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertDownload('gastos-2026-03-10-091005.csv');
    expect($resposta->streamedContent())->toBe("\u{FEFF}Data;Descrição\n10/03/2026;Pão\n");
});

// T5.10 e CA5.8
test('baixar o arquivo de outro usuário responde 403 (T5.10, RN05)', function () {
    $deOutro = concluidaComArquivo(User::factory()->create());

    $this->actingAs($this->user)
        ->get(route('exportacoes.download', $deOutro))
        ->assertForbidden();
});

test('exportação em processamento, com falha ou vencida não é baixada (RN12)', function () {
    $processando = Exportacao::factory()->for($this->user)->create();
    $vencida = concluidaComArquivo($this->user);

    $this->actingAs($this->user)
        ->get(route('exportacoes.download', $processando))
        ->assertRedirect(route('exportacoes.index'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Este arquivo não está mais disponível. Peça uma nova exportação.']);

    $this->travel(24)->hours();

    $this->actingAs($this->user)
        ->get(route('exportacoes.download', $vencida))
        ->assertRedirect(route('exportacoes.index'));
});

test('o arquivo que sumiu do disco não quebra o download', function () {
    $exportacao = Exportacao::factory()->for($this->user)->concluida()->create();

    $this->actingAs($this->user)
        ->get(route('exportacoes.download', $exportacao))
        ->assertRedirect(route('exportacoes.index'));
});

test('pedir a exportação leva à tela de exportações', function () {
    $this->actingAs($this->user)
        ->post(route('exportacoes.store'))
        ->assertRedirect(route('exportacoes.index'));

    expect($this->user->exportacoes()->sole()->status)->toBe(StatusExportacao::Concluida);
});
