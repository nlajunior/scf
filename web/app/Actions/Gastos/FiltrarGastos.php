<?php

namespace App\Actions\Gastos;

use App\Models\Gasto;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FiltrarGastos
{
    /**
     * Consulta dos gastos do usuário com os filtros da listagem (RF05), do
     * mais recente para o mais antigo. Quem chama decide como paginar.
     *
     * @param  array{inicio: ?string, fim: ?string, categoria_id: ?int}  $filtros  Filtros já validados.
     * @return HasMany<Gasto, User>
     */
    public function handle(User $user, array $filtros): HasMany
    {
        // Parte sempre dos gastos do usuário: uma categoria de outra pessoa
        // não traz nada (RN05).
        return $user->gastos()
            ->when($filtros['inicio'], fn ($consulta, string $inicio) => $consulta->where('data', '>=', $inicio))
            ->when($filtros['fim'], fn ($consulta, string $fim) => $consulta->where('data', '<=', $fim))
            ->when($filtros['categoria_id'], fn ($consulta, int $categoria) => $consulta->where('categoria_id', $categoria))
            ->orderByDesc('data')
            ->orderByDesc('id');
    }
}
