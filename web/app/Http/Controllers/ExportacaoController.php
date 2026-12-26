<?php

namespace App\Http\Controllers;

use App\Actions\Exportacoes\SolicitarExportacao;
use App\Http\Requests\Gastos\FiltrarGastosRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ExportacaoController extends Controller
{
    /**
     * Pede a exportação em CSV dos gastos do filtro atual (RF15). Os filtros
     * são validados como os da listagem.
     */
    public function store(FiltrarGastosRequest $request, SolicitarExportacao $solicitarExportacao): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $solicitarExportacao->handle($user, $request->filtros());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Exportação solicitada. O arquivo fica pronto em instantes.']);

        return back();
    }
}
