<?php

namespace App\Policies;

use App\Models\Gasto;
use App\Models\User;

/**
 * Cada usuário só acessa os próprios gastos (RN05).
 */
class GastoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Gasto $gasto): bool
    {
        return $this->pertenceAoUsuario($user, $gasto);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Gasto $gasto): bool
    {
        return $this->pertenceAoUsuario($user, $gasto);
    }

    public function delete(User $user, Gasto $gasto): bool
    {
        return $this->pertenceAoUsuario($user, $gasto);
    }

    private function pertenceAoUsuario(User $user, Gasto $gasto): bool
    {
        return $user->id === $gasto->user_id;
    }
}
