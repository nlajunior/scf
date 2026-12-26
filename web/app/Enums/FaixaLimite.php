<?php

namespace App\Enums;

/**
 * Faixa de aviso do limite mensal de uma categoria (RF14, D07).
 */
enum FaixaLimite: string
{
    /** De 80% a 100% do limite, os dois incluídos. */
    case Proximo = 'proximo';

    /** Acima de 100% do limite. */
    case Ultrapassado = 'ultrapassado';
}
