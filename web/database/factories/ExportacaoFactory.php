<?php

namespace Database\Factories;

use App\Enums\StatusExportacao;
use App\Models\Exportacao;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exportacao>
 */
class ExportacaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'filtros' => ['inicio' => null, 'fim' => null, 'categoria_id' => null],
            'status' => StatusExportacao::Processando,
        ];
    }

    /**
     * Concluída agora, com o arquivo no caminho padrão e 24 horas de prazo.
     */
    public function concluida(): static
    {
        return $this->state(fn (array $atributos) => [
            'status' => StatusExportacao::Concluida,
            'linhas' => 0,
            'concluida_em' => now(),
            'expira_em' => now()->addHours(Exportacao::HORAS_DISPONIVEL),
        ])->afterCreating(function (Exportacao $exportacao) {
            $exportacao->update(['caminho' => "exportacoes/{$exportacao->user_id}/{$exportacao->id}.csv"]);
        });
    }

    public function comFalha(): static
    {
        return $this->state(['status' => StatusExportacao::Falha]);
    }
}
