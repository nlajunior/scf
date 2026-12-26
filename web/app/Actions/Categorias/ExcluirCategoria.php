<?php

namespace App\Actions\Categorias;

use App\Models\Categoria;

class ExcluirCategoria
{
    /**
     * Na Fase 2, passará a recusar categorias com gastos (RN07).
     */
    public function handle(Categoria $categoria): void
    {
        $categoria->delete();
    }
}
