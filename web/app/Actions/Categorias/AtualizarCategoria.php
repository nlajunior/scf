<?php

namespace App\Actions\Categorias;

use App\Models\Categoria;

class AtualizarCategoria
{
    /**
     * @param  array{nome: string}  $dados  Dados já validados.
     */
    public function handle(Categoria $categoria, array $dados): Categoria
    {
        $categoria->update([
            'nome' => $dados['nome'],
        ]);

        return $categoria;
    }
}
