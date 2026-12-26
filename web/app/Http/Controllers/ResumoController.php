<?php

namespace App\Http\Controllers;

use App\Actions\Limites\AvisosDeLimite;
use App\Actions\Resumo\ResumoDoMes;
use App\Http\Requests\Resumo\ResumoRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ResumoController extends Controller
{
    /**
     * Total do mês, total por categoria e avisos de limite (RF11, RF12,
     * RF14, HU05, HU06).
     */
    public function index(ResumoRequest $request, ResumoDoMes $resumoDoMes, AvisosDeLimite $avisosDeLimite): Response
    {
        /** @var User $user */
        $user = $request->user();
        $mes = $request->mes();

        return Inertia::render('resumo/Index', [
            'mes' => $mes->format('Y-m'),
            'mesAtual' => CarbonImmutable::today()->format('Y-m'),
            // Período do mês, para os links da listagem filtrada.
            'inicio' => $mes->startOfMonth()->toDateString(),
            'fim' => $mes->endOfMonth()->toDateString(),
            ...$resumoDoMes->handle($user, $mes),
            // Categorias que chegaram a 80% do limite no mês (RF14).
            'avisos' => array_map(fn (array $aviso) => [
                'categoria_id' => $aviso['categoria_id'],
                'nome' => $aviso['nome'],
                'limite' => $aviso['limite'],
                'total' => $aviso['total'],
                'percentual' => $aviso['percentual'],
                'faixa' => $aviso['faixa']->value,
            ], $avisosDeLimite->handle($user, $mes)),
        ]);
    }
}
