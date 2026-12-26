<?php

use App\Actions\Conta\ExcluirConta;
use App\Actions\Exportacoes\SolicitarExportacao;
use App\Jobs\GerarExportacaoCsv;
use App\Models\Exportacao;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function exportacaoDe(User $user): Exportacao
{
    $exportacao = Exportacao::factory()->for($user)->concluida()->create();
    Storage::disk('local')->put($exportacao->caminho, 'Data;Descrição');

    return $exportacao;
}

// T5.13 e CA5.11
test('excluir uma conta com exportações remove registros e arquivos e mantém os de outros (T5.13)', function () {
    $user = User::factory()->create();
    Gasto::factory()->count(2)->for($user)->create();
    $minhas = [exportacaoDe($user), exportacaoDe($user), Exportacao::factory()->for($user)->comFalha()->create()];
    $doOutro = exportacaoDe(User::factory()->create());

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertModelMissing($user);
    foreach ($minhas as $exportacao) {
        $this->assertModelMissing($exportacao);
    }
    Storage::disk('local')->assertExists($doOutro->caminho);
    expect(Storage::disk('local')->directories('exportacoes'))->toBe(["exportacoes/{$doOutro->user_id}"]);
    $this->assertModelExists($doOutro);
});

test('se a transação falhar, os arquivos da conta continuam no disco', function () {
    $user = User::factory()->create();
    $exportacao = exportacaoDe($user);

    try {
        DB::transaction(function () use ($user) {
            app(ExcluirConta::class)->handle($user);

            throw new RuntimeException('Falha depois de excluir');
        });
    } catch (RuntimeException) {
    }

    $this->assertModelExists($user);
    $this->assertModelExists($exportacao);
    Storage::disk('local')->assertExists($exportacao->caminho);
});

test('o job de uma conta excluída enquanto rodava não deixa arquivo no disco', function () {
    Queue::fake();
    $user = User::factory()->create();
    Gasto::factory()->for($user)->create();
    $exportacao = app(SolicitarExportacao::class)->handle($user, ['inicio' => null, 'fim' => null, 'categoria_id' => null]);

    // A exportação some enquanto o job lê os gastos, antes de gravar o
    // arquivo, como na exclusão da conta durante a geração.
    Gasto::retrieved(fn () => Exportacao::whereKey($exportacao->id)->delete());
    app()->call([new GerarExportacaoCsv($exportacao), 'handle']);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});
