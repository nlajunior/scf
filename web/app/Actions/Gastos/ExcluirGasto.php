<?php

namespace App\Actions\Gastos;

use App\Models\Gasto;

class ExcluirGasto
{
    /**
     * A exclusão é definitiva, sem lixeira (premissa 2 dos requisitos).
     */
    public function handle(Gasto $gasto): void
    {
        $gasto->delete();
    }
}
