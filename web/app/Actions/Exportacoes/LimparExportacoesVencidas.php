<?php

namespace App\Actions\Exportacoes;

use App\Enums\StatusExportacao;
use App\Models\Exportacao;
use Illuminate\Support\Facades\Storage;

class LimparExportacoesVencidas
{
    /**
     * Remove os arquivos das exportações concluídas há mais de 24 horas e as
     * marca como expiradas (RN12). O registro fica, para a tela mostrar que
     * o arquivo venceu. Devolve quantas exportações foram limpas.
     */
    public function handle(): int
    {
        $limpas = 0;

        Exportacao::query()
            ->where('status', StatusExportacao::Concluida)
            ->where('expira_em', '<=', now())
            ->lazyById(100)
            ->each(function (Exportacao $exportacao) use (&$limpas) {
                if ($exportacao->caminho !== null) {
                    Storage::disk('local')->delete($exportacao->caminho);
                }

                $exportacao->update(['status' => StatusExportacao::Expirada, 'caminho' => null]);
                $limpas++;
            });

        return $limpas;
    }
}
