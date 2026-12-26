<?php

namespace App\Actions\Limites;

use App\Enums\FaixaLimite;
use App\Models\User;
use Carbon\CarbonInterface;

class AvisosDeLimite
{
    public function __construct(private CalcularFaixaDoLimite $calcularFaixa) {}

    /**
     * Avisos de limite do mês (RF14): uma linha por categoria com limite cujo
     * total no mês chegou a 80% dele. Só contam os gastos do próprio mês, e
     * as somas são feitas pelo banco.
     *
     * @param  int|null  $categoriaId  Restringe a uma categoria, como a do gasto recém-salvo.
     * @return array<int, array{categoria_id: int, nome: string, limite: string, total: string, percentual: int, faixa: FaixaLimite}>
     */
    public function handle(User $user, CarbonInterface $mes, ?int $categoriaId = null): array
    {
        $inicio = $mes->startOfMonth()->toDateString();
        $fim = $mes->endOfMonth()->toDateString();

        $linhas = $user->categorias()
            ->whereNotNull('limite_mensal')
            ->when($categoriaId, fn ($consulta, int $id) => $consulta->whereKey($id))
            ->withSum(['gastos as total' => fn ($consulta) => $consulta->whereBetween('data', [$inicio, $fim])], 'valor')
            ->orderBy('nome')
            ->get();

        $avisos = [];

        foreach ($linhas as $categoria) {
            /** @var numeric-string $limite */
            $limite = $categoria->limite_mensal;
            // SUM sem gastos no mês volta nulo.
            /** @var numeric-string $total */
            $total = (string) ($categoria->getAttribute('total') ?? '0.00');

            $faixa = $this->calcularFaixa->handle($total, $limite);

            if ($faixa === null) {
                continue;
            }

            $avisos[] = [
                'categoria_id' => $categoria->id,
                'nome' => $categoria->nome,
                'limite' => $limite,
                'total' => $total,
                'percentual' => $this->calcularFaixa->percentual($total, $limite),
                'faixa' => $faixa,
            ];
        }

        return $avisos;
    }
}
