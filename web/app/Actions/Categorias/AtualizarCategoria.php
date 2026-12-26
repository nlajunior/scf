<?php

namespace App\Actions\Categorias;

use App\Models\Categoria;

class AtualizarCategoria
{
    /**
     * @param  array{nome: string, limite_mensal: ?string}  $dados  Dados já validados.
     */
    public function handle(Categoria $categoria, array $dados): Categoria
    {
        $categoria->update([
            'nome' => $dados['nome'],
            // Nulo remove o limite (RN09).
            'limite_mensal' => $dados['limite_mensal'],
        ]);

        return $categoria;
    }
}
