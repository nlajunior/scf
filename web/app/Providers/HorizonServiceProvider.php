<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Quem abre o painel do Horizon fora do ambiente local (ADR 5): somente
     * pessoas logadas com um e-mail listado em HORIZON_EMAILS. Visitantes
     * e os demais usuários recebem 403.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function (User $user): bool {
            /** @var list<string> $autorizados */
            $autorizados = config('horizon.emails_autorizados', []);

            return in_array(mb_strtolower($user->email), $autorizados, true);
        });
    }
}
