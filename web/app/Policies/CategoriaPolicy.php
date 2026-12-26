<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

/**
 * Cada usuário só acessa as próprias categorias (RN05).
 */
class CategoriaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Categoria $categoria): bool
    {
        return $this->pertenceAoUsuario($user, $categoria);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Categoria $categoria): bool
    {
        return $this->pertenceAoUsuario($user, $categoria);
    }

    public function delete(User $user, Categoria $categoria): bool
    {
        return $this->pertenceAoUsuario($user, $categoria);
    }

    private function pertenceAoUsuario(User $user, Categoria $categoria): bool
    {
        return $user->id === $categoria->user_id;
    }
}
