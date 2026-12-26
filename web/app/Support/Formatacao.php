<?php

namespace App\Support;

/**
 * Formatação no padrão brasileiro para textos montados no servidor, como as
 * mensagens de aviso. As telas formatam no Vue (lib/formatacao.ts).
 */
final class Formatacao
{
    /**
     * "1234.5" → "R$ 1.234,50", sobre o texto, sem ponto flutuante (RNF08).
     */
    public static function moeda(string $valor): string
    {
        [$inteiros, $centavos] = array_pad(explode('.', $valor, 2), 2, '');
        $milhares = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $inteiros);

        return 'R$ '.$milhares.','.str_pad(substr($centavos, 0, 2), 2, '0');
    }
}
