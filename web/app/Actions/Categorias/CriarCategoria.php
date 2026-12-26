<?php

namespace App\Actions\Categorias;

use App\Models\Categoria;
use App\Models\User;

class CriarCategoria
{
    /**
     * @param  array{nome: string, limite_mensal: ?string}  $dados  Dados já validados.
     */
    public function handle(User $user, array $dados): Categoria
    {
        return $user->categorias()->create([
            'nome' => $dados['nome'],
            // Nulo remove o limite (RN09).
            'limite_mensal' => $dados['limite_mensal'],
        ]);
    }
}
