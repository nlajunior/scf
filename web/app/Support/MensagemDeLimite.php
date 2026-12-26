<?php

namespace App\Support;

use App\Enums\FaixaLimite;
use Carbon\CarbonInterface;

/**
 * Texto do aviso de limite mostrado depois de salvar um gasto (RF14).
 */
final class MensagemDeLimite
{
    /**
     * @param  array{nome: string, limite: string, total: string, percentual: int, faixa: FaixaLimite}  $aviso
     */
    public static function para(array $aviso, CarbonInterface $mes): string
    {
        $nomeDoMes = $mes->locale('pt_BR')->translatedFormat('F \d\e Y');
        $valores = Formatacao::moeda($aviso['total']).' de '.Formatacao::moeda($aviso['limite']);

        return match ($aviso['faixa']) {
            FaixaLimite::Proximo => "Você já usou {$aviso['percentual']}% do limite de {$aviso['nome']} em {$nomeDoMes} ({$valores}).",
            FaixaLimite::Ultrapassado => "Você ultrapassou o limite de {$aviso['nome']} em {$nomeDoMes} ({$valores}).",
        };
    }
}
