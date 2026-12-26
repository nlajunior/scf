<?php

namespace App\Actions\Resumo;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ResumoDoMes
{
    /**
     * Total do mês (RF11) e total por categoria (RF12) dos gastos do usuário,
     * com o limite mensal de cada categoria (RF13).
     * As somas são feitas pelo banco, em decimal, e chegam como texto
     * ("0.30"), sem passar por ponto flutuante (RNF08).
     *
     * @return array{total: string, categorias: array<int, array{id: int, nome: string, limite: ?string, total: string}>}
     */
    public function handle(User $user, CarbonInterface $mes): array
    {
        $inicio = $mes->startOfMonth()->toDateString();
        $fim = $mes->endOfMonth()->toDateString();

        // Do primeiro ao último dia do mês, os dois incluídos. A consulta usa
        // o índice (user_id, data).
        $gastosDoMes = fn () => $user->gastos()->whereBetween('data', [$inicio, $fim]);

        $total = $gastosDoMes()->toBase()
            ->selectRaw('COALESCE(SUM(valor), 0) AS total')
            ->value('total');

        $categorias = $gastosDoMes()->toBase()
            ->join('categorias', 'categorias.id', '=', 'gastos.categoria_id')
            ->groupBy('categorias.id', 'categorias.nome', 'categorias.limite_mensal')
            ->select('categorias.id', 'categorias.nome', 'categorias.limite_mensal', DB::raw('SUM(gastos.valor) AS total'))
            ->orderByDesc('total')
            ->orderBy('categorias.nome')
            ->get()
            ->map(fn (object $linha) => [
                'id' => (int) $linha->id,
                'nome' => (string) $linha->nome,
                'limite' => $linha->limite_mensal === null ? null : (string) $linha->limite_mensal,
                'total' => (string) $linha->total,
            ])
            ->values()
            ->all();

        return [
            'total' => (string) $total,
            'categorias' => $categorias,
        ];
    }
}
