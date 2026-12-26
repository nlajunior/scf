<?php

namespace App\Support;

/**
 * Valores em reais digitados nos formulários.
 */
final class ValorDecimal
{
    /**
     * Aceita o formato brasileiro, como "49,90", "1.234,56" ou "R$ 10,00", e
     * o converte para o formato com ponto antes da validação. Sem vírgula, o
     * valor segue como veio: "49.90" continua "49.90". Outros tipos voltam
     * sem mudança, para a validação recusar.
     */
    public static function normalizar(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $valor = str_replace(['R$', ' ', "\u{00A0}"], '', $valor);

        if (str_contains($valor, ',')) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }

        return $valor;
    }
}
