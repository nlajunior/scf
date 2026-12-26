<?php

namespace App\Exceptions;

use App\Models\Categoria;
use RuntimeException;

/**
 * Lançada ao tentar excluir uma categoria que tem gastos (RN07).
 */
class CategoriaComGastosException extends RuntimeException
{
    public function __construct(public readonly Categoria $categoria)
    {
        parent::__construct("A categoria [{$categoria->id}] tem gastos e não pode ser excluída.");
    }
}
