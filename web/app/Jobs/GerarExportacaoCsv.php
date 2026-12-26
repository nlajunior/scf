<?php

namespace App\Jobs;

use App\Actions\Gastos\FiltrarGastos;
use App\Enums\StatusExportacao;
use App\Models\Exportacao;
use App\Models\Gasto;
use App\Support\CsvDeGastos;
use App\Support\Filas;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Gera o CSV de uma exportação no disco privado (RF15, RF17).
 *
 * É idempotente (ADR, regra 3): o arquivo tem sempre o mesmo caminho e é
 * escrito de uma vez, então repetir o job substitui o arquivo, sem linhas
 * duplicadas; e uma exportação que já saiu de "em processamento" não é
 * gerada de novo.
 */
class GerarExportacaoCsv implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Segundos até o worker interromper o job. Fica abaixo do retry_after da
     * conexão redis (360 s): senão, o Redis entregaria a outro processo uma
     * exportação que ainda está rodando.
     */
    public int $timeout = 300;

    /**
     * Se a conta foi excluída antes de o job rodar, a exportação não existe
     * mais e o job é descartado.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Exportacao $exportacao)
    {
        // Só entra na fila depois do commit que gravou a exportação (ADR,
        // regra 4).
        $this->afterCommit();

        // Fila própria, para não atrasar os e-mails (RNF10).
        $this->onQueue(Filas::EXPORTACOES);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(FiltrarGastos $filtrarGastos): void
    {
        $exportacao = $this->exportacao->fresh();

        if ($exportacao === null || $exportacao->status !== StatusExportacao::Processando) {
            return;
        }

        $arquivo = fopen('php://temp', 'w+');
        if ($arquivo === false) {
            throw new RuntimeException('Não foi possível criar o arquivo temporário.');
        }

        fwrite($arquivo, CsvDeGastos::BOM);
        fputcsv($arquivo, CsvDeGastos::cabecalho(), CsvDeGastos::SEPARADOR, escape: '');

        // Todos os gastos do filtro, e não só os de uma página (CA5.6), em
        // lotes para não carregar tudo na memória.
        $linhas = 0;
        $filtrarGastos->handle($exportacao->user, $exportacao->filtros)
            ->with('categoria:id,nome')
            ->lazy(1_000)
            ->each(function (Gasto $gasto) use ($arquivo, &$linhas) {
                fputcsv($arquivo, CsvDeGastos::linha($gasto), CsvDeGastos::SEPARADOR, escape: '');
                $linhas++;
            });

        rewind($arquivo);
        $caminho = self::caminho($exportacao);
        Storage::disk('local')->put($caminho, $arquivo);
        fclose($arquivo);

        // A conta pode ter sido excluída enquanto o arquivo era gerado: nesse
        // caso, o arquivo não pode ficar no disco (RN11).
        if (! Exportacao::whereKey($exportacao->id)->exists()) {
            Storage::disk('local')->delete($caminho);

            return;
        }

        $exportacao->update([
            'status' => StatusExportacao::Concluida,
            'caminho' => $caminho,
            'linhas' => $linhas,
            'concluida_em' => now(),
            'expira_em' => now()->addHours(Exportacao::HORAS_DISPONIVEL),
        ]);
    }

    /**
     * Esgotadas as tentativas, a exportação fica "com falha" (CA5.9) e um
     * arquivo parcial, se houver, é removido.
     */
    public function failed(?Throwable $erro): void
    {
        $exportacao = $this->exportacao->fresh();

        if ($exportacao === null) {
            return;
        }

        Storage::disk('local')->delete(self::caminho($exportacao));
        $exportacao->update(['status' => StatusExportacao::Falha, 'caminho' => null]);
    }

    public static function caminho(Exportacao $exportacao): string
    {
        return "exportacoes/{$exportacao->user_id}/{$exportacao->id}.csv";
    }
}
