<?php

namespace App\Actions\Categorias;

use App\Exceptions\CategoriaComGastosException;
use App\Models\Categoria;

class ExcluirCategoria
{
    /**
     * @throws CategoriaComGastosException quando a categoria tem gastos (RN07).
     */
    public function handle(Categoria $categoria): void
    {
        // A chave estrangeira também impede a exclusão. A checagem aqui
        // permite explicar o motivo ao usuário.
        if ($categoria->gastos()->exists()) {
            throw new CategoriaComGastosException($categoria);
        }

        $categoria->delete();
    }
}
