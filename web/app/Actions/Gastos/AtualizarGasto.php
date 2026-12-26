<?php

namespace App\Actions\Gastos;

use App\Models\Gasto;

class AtualizarGasto
{
    /**
     * @param  array{categoria_id: int, descricao: string, valor: string, data: string}  $dados  Dados já validados.
     */
    public function handle(Gasto $gasto, array $dados): Gasto
    {
        $categoria = $gasto->user->categorias()->findOrFail($dados['categoria_id']);

        $gasto->update([
            'categoria_id' => $categoria->id,
            'descricao' => $dados['descricao'],
            'valor' => $dados['valor'],
            'data' => $dados['data'],
        ]);

        return $gasto;
    }
}
