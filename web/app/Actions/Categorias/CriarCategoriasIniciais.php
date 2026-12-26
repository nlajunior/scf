<?php

namespace App\Actions\Categorias;

use App\Models\User;

/**
 * Categorias com que toda conta nova começa (RF07).
 */
class CriarCategoriasIniciais
{
    public const NOMES = ['Alimentação', 'Moradia', 'Transporte', 'Saúde', 'Lazer', 'Outros'];

    public function handle(User $user): void
    {
        $user->categorias()->createMany(
            array_map(fn (string $nome) => ['nome' => $nome], self::NOMES),
        );
    }
}
