<?php

namespace App\Actions\Gastos;

use App\Models\Gasto;
use App\Models\User;

class CriarGasto
{
    /**
     * @param  array{categoria_id: int, descricao: string, valor: string, data: string}  $dados  Dados já validados.
     */
    public function handle(User $user, array $dados): Gasto
    {
        // A categoria é buscada entre as do usuário: um gasto nunca usa a
        // categoria de outra pessoa (RN04, RN05).
        $categoria = $user->categorias()->findOrFail($dados['categoria_id']);

        return $user->gastos()->create([
            'categoria_id' => $categoria->id,
            'descricao' => $dados['descricao'],
            'valor' => $dados['valor'],
            'data' => $dados['data'],
        ]);
    }
}
