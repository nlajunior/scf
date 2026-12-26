<?php

use App\Enums\StatusExportacao;
use App\Models\Exportacao;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

function exportacaoComArquivo(?User $user = null): Exportacao
{
    $exportacao = Exportacao::factory()->for($user ?? User::factory())->concluida()->create();
    Storage::disk('local')->put($exportacao->caminho, 'Data;Descrição');

    return $exportacao;
}

// T5.11 e CA5.10
test('a limpeza após 24 horas remove o arquivo e o link fica indisponível (T5.11)', function () {
    $exportacao = exportacaoComArquivo();
    $caminho = $exportacao->caminho;

    $this->travel(24)->hours();
    $this->artisan('exportacoes:limpar')
        ->expectsOutput('1 exportação vencida foi limpa.')
        ->assertSuccessful();

    Storage::disk('local')->assertMissing($caminho);
    expect($exportacao->fresh())->status->toBe(StatusExportacao::Expirada)->caminho->toBeNull();

    $this->actingAs($exportacao->user)
        ->get(route('exportacoes.download', $exportacao))
        ->assertRedirect(route('exportacoes.index'));

    $this->actingAs($exportacao->user)
        ->get(route('exportacoes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('exportacoes.data.0.rotulo', 'Expirada')
            ->where('exportacoes.data.0.disponivel', false),
        );
});

test('antes das 24 horas o arquivo continua disponível', function () {
    $exportacao = exportacaoComArquivo();

    $this->travel(23 * 60 + 59)->minutes();
    $this->artisan('exportacoes:limpar')->expectsOutput('0 exportações vencidas foram limpas.');

    Storage::disk('local')->assertExists($exportacao->caminho);
    expect($exportacao->fresh()->status)->toBe(StatusExportacao::Concluida);
});

test('a limpeza não mexe em exportações em processamento nem com falha', function () {
    $processando = Exportacao::factory()->create();
    $falha = Exportacao::factory()->comFalha()->create();

    $this->travel(48)->hours();
    $this->artisan('exportacoes:limpar')->assertSuccessful();

    expect($processando->fresh()->status)->toBe(StatusExportacao::Processando)
        ->and($falha->fresh()->status)->toBe(StatusExportacao::Falha);
});

test('limpa as vencidas de todos os usuários e mantém as recentes', function () {
    $antigas = [exportacaoComArquivo(), exportacaoComArquivo()];
    $this->travel(25)->hours();
    $recente = exportacaoComArquivo();

    $this->artisan('exportacoes:limpar')->expectsOutput('2 exportações vencidas foram limpas.');

    expect(array_map(fn (Exportacao $e) => $e->fresh()->status, $antigas))->each->toBe(StatusExportacao::Expirada)
        ->and(Storage::disk('local')->allFiles())->toBe([$recente->caminho]);
});

test('a limpeza está agendada a cada 15 minutos', function () {
    $eventos = collect(app(Schedule::class)->events())
        ->filter(fn (Event $evento) => str_contains((string) $evento->command, 'exportacoes:limpar'));

    expect($eventos)->toHaveCount(1)
        ->and($eventos->first()->expression)->toBe('*/15 * * * *')
        ->and($eventos->first()->withoutOverlapping)->toBeTrue();
});
