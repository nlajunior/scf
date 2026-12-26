<?php

namespace App\Actions\Painel;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class GastosPorDia
{
    /**
     * Total de cada dia do mês, para o gráfico do painel (RF22), e o total do
     * mês. As somas são feitas pelo banco e chegam como texto ("45.90"), sem
     * ponto flutuante (RNF08). Os dias sem gastos entram com "0.00", então a
     * lista tem um item por dia do mês (RN17).
     *
     * @return array{total: string, dias: list<array{data: string, total: string}>}
     */
    public function handle(User $user, CarbonInterface $mes, ?int $categoriaId = null): array
    {
        $inicio = CarbonImmutable::parse($mes)->startOfMonth();
        $fim = $inicio->endOfMonth();

        // A consulta usa o índice (user_id, data) e parte dos gastos do
        // usuário (RN05).
        $gastosDoMes = fn () => $user->gastos()->toBase()
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->when($categoriaId, fn ($consulta, int $categoria) => $consulta->where('categoria_id', $categoria));

        /** @var array<string, string> $porDia */
        $porDia = $gastosDoMes()
            ->groupBy('data')
            ->selectRaw('data, SUM(valor) AS total')
            ->pluck('total', 'data')
            ->mapWithKeys(fn ($total, $data) => [substr((string) $data, 0, 10) => (string) $total])
            ->all();

        $total = (string) $gastosDoMes()->selectRaw('COALESCE(SUM(valor), 0) AS total')->value('total');

        $dias = [];
        for ($dia = $inicio; $dia->lte($fim); $dia = $dia->addDay()) {
            $data = $dia->toDateString();
            $dias[] = ['data' => $data, 'total' => $porDia[$data] ?? '0.00'];
        }

        return ['total' => $total, 'dias' => $dias];
    }
}
