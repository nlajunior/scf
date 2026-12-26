<?php

namespace App\Actions\Categorias;

use App\Models\Categoria;
use App\Models\User;

class CriarCategoria
{
    /**
     * @param  array{nome: string}  $dados  Dados já validados.
     */
    public function handle(User $user, array $dados): Categoria
    {
        return $user->categorias()->create([
            'nome' => $dados['nome'],
        ]);
    }
}
