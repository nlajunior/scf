<?php

namespace App\Actions\Limites;

use App\Enums\FaixaLimite;

class CalcularFaixaDoLimite
{
    /**
     * Faixa de aviso para o total gasto no mês diante do limite (D07):
     * abaixo de 80%, nenhuma; de 80% a 100%, proximidade; acima de 100%,
     * ultrapassado. Sem limite, nunca há aviso (RN09).
     *
     * As contas usam bcmath sobre os textos decimais ("500.00"), sem ponto
     * flutuante (RNF08): 400,00 de 500,00 é exatamente 80%.
     *
     * @param  numeric-string  $total
     * @param  numeric-string|null  $limite
     */
    public function handle(string $total, ?string $limite): ?FaixaLimite
    {
        if ($limite === null) {
            return null;
        }

        if (bccomp($total, $limite, 2) > 0) {
            return FaixaLimite::Ultrapassado;
        }

        // total >= 80% do limite  ⇔  total × 100 >= limite × 80
        if (bccomp(bcmul($total, '100', 2), bcmul($limite, '80', 2), 2) >= 0) {
            return FaixaLimite::Proximo;
        }

        return null;
    }

    /**
     * Percentual do limite já usado, arredondado para baixo: 399,99 de 500,00
     * é 79%, e não 80%, para a mensagem não contradizer a faixa.
     *
     * @param  numeric-string  $total
     * @param  numeric-string  $limite
     */
    public function percentual(string $total, string $limite): int
    {
        return (int) bcdiv(bcmul($total, '100', 2), $limite, 0);
    }
}
