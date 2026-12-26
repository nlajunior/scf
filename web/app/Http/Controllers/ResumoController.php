<?php

namespace App\Http\Controllers;

use App\Actions\Resumo\ResumoDoMes;
use App\Http\Requests\Resumo\ResumoRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class ResumoController extends Controller
{
    /**
     * Total do mês e total por categoria (RF11, RF12, HU05).
     */
    public function index(ResumoRequest $request, ResumoDoMes $resumoDoMes): Response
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
        ]);
    }
}
