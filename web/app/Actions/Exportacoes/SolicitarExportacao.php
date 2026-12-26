<?php

namespace App\Actions\Exportacoes;

use App\Jobs\GerarExportacaoCsv;
use App\Models\Exportacao;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SolicitarExportacao
{
    /**
     * Registra o pedido de exportação com os filtros da listagem e envia o
     * job que gera o CSV (RF15, RF17). O job só entra na fila depois do
     * commit.
     *
     * @param  array{inicio: ?string, fim: ?string, categoria_id: ?int}  $filtros  Filtros já validados.
     */
    public function handle(User $user, array $filtros): Exportacao
    {
        return DB::transaction(function () use ($user, $filtros) {
            $exportacao = $user->exportacoes()->create(['filtros' => $filtros]);

            GerarExportacaoCsv::dispatch($exportacao);

            return $exportacao;
        });
    }
}
