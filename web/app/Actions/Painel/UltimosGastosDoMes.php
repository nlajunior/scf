<?php

namespace App\Actions\Painel;

use App\Actions\Gastos\FiltrarGastos;
use App\Models\Gasto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class UltimosGastosDoMes
{
    /**
     * Quantos gastos o painel lista abaixo do gráfico (D14).
     */
    public const QUANTIDADE = 10;

    public function __construct(private FiltrarGastos $filtrarGastos) {}

    /**
     * Os gastos mais recentes do mês, na mesma ordem da listagem (RF23).
     *
     * @return Collection<int, Gasto>
     */
    public function handle(User $user, CarbonInterface $mes, ?int $categoriaId = null): Collection
    {
        $inicio = CarbonImmutable::parse($mes)->startOfMonth();

        return $this->filtrarGastos->handle($user, [
            'inicio' => $inicio->toDateString(),
            'fim' => $inicio->endOfMonth()->toDateString(),
            'categoria_id' => $categoriaId,
        ])
            ->with('categoria:id,nome')
            ->limit(self::QUANTIDADE)
            ->get();
    }
}
