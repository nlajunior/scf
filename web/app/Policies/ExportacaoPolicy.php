<?php

namespace App\Policies;

use App\Models\Exportacao;
use App\Models\User;

/**
 * Cada pessoa vê e baixa só as próprias exportações (RN05, RN12).
 */
class ExportacaoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Exportacao $exportacao): bool
    {
        return $user->id === $exportacao->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }
}
