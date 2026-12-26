<?php

namespace App\Http\Controllers;

use App\Actions\Painel\GastosPorDia;
use App\Actions\Painel\UltimosGastosDoMes;
use App\Http\Requests\Painel\PainelRequest;
use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Painel: gráfico com o total de cada dia do mês e os últimos gastos,
     * com filtros de mês e categoria (RF22 a RF24, HU12).
     */
    public function index(PainelRequest $request, GastosPorDia $gastosPorDia, UltimosGastosDoMes $ultimosGastos): Response
    {
        /** @var User $user */
        $user = $request->user();
        $mes = $request->mes();
        $categoriaId = $request->categoriaId();

        return Inertia::render('Dashboard', [
            'mes' => $mes->format('Y-m'),
            'mesAtual' => CarbonImmutable::today()->format('Y-m'),
            'categoria' => $categoriaId,
            // Período do mês, para o link "Ver todos" da listagem filtrada.
            'inicio' => $mes->startOfMonth()->toDateString(),
            'fim' => $mes->endOfMonth()->toDateString(),
            ...$gastosPorDia->handle($user, $mes, $categoriaId),
            'ultimos' => $ultimosGastos->handle($user, $mes, $categoriaId)
                ->map(fn (Gasto $gasto) => [
                    'id' => $gasto->id,
                    'descricao' => $gasto->descricao,
                    'valor' => $gasto->valor,
                    'data' => $gasto->data->toDateString(),
                    'categoria' => $gasto->categoria->nome,
                ])
                ->values()
                ->all(),
            'categorias' => $user->categorias()->orderBy('nome')->get(['id', 'nome'])
                ->map(fn ($categoria) => ['id' => $categoria->id, 'nome' => $categoria->nome])
                ->values()
                ->all(),
        ]);
    }
}
