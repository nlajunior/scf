<?php

namespace App\Http\Controllers;

use App\Actions\Gastos\AtualizarGasto;
use App\Actions\Gastos\CriarGasto;
use App\Actions\Gastos\ExcluirGasto;
use App\Actions\Gastos\FiltrarGastos;
use App\Http\Requests\Gastos\FiltrarGastosRequest;
use App\Http\Requests\Gastos\SalvarGastoRequest;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GastoController extends Controller
{
    /**
     * Lista os gastos do mais recente para o mais antigo, 15 por página
     * (RF02), com os filtros por período e categoria (RF05). Os filtros
     * ficam na URL e passam para os links da paginação.
     */
    public function index(FiltrarGastosRequest $request, FiltrarGastos $filtrarGastos): Response
    {
        $filtros = $request->filtros();

        $gastos = $filtrarGastos->handle($this->usuario($request), $filtros)
            ->with('categoria:id,nome')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Gasto $gasto) => [
                'id' => $gasto->id,
                'descricao' => $gasto->descricao,
                'valor' => $gasto->valor,
                'data' => $gasto->data->toDateString(),
                'categoria' => $gasto->categoria->nome,
            ]);

        return Inertia::render('gastos/Index', [
            'gastos' => $gastos,
            'filtros' => $filtros,
            'categorias' => $this->categorias($request),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Gasto::class);

        return Inertia::render('gastos/Create', [
            'categorias' => $this->categorias($request),
            'hoje' => today()->toDateString(),
        ]);
    }

    public function store(SalvarGastoRequest $request, CriarGasto $criarGasto): RedirectResponse
    {
        $criarGasto->handle($this->usuario($request), $request->dados());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto cadastrado.']);

        return to_route('gastos.index');
    }

    public function edit(Request $request, Gasto $gasto): Response
    {
        Gate::authorize('update', $gasto);

        return Inertia::render('gastos/Edit', [
            'gasto' => [
                'id' => $gasto->id,
                'descricao' => $gasto->descricao,
                'valor' => $gasto->valor,
                'data' => $gasto->data->toDateString(),
                'categoria_id' => $gasto->categoria_id,
            ],
            'categorias' => $this->categorias($request),
            'hoje' => today()->toDateString(),
        ]);
    }

    public function update(SalvarGastoRequest $request, Gasto $gasto, AtualizarGasto $atualizarGasto): RedirectResponse
    {
        $atualizarGasto->handle($gasto, $request->dados());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto atualizado.']);

        return to_route('gastos.index');
    }

    public function destroy(Gasto $gasto, ExcluirGasto $excluirGasto): RedirectResponse
    {
        Gate::authorize('delete', $gasto);

        $excluirGasto->handle($gasto);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gasto excluído.']);

        return to_route('gastos.index');
    }

    /**
     * @return array<int, array{id: int, nome: string}>
     */
    private function categorias(Request $request): array
    {
        return $this->usuario($request)->categorias()
            ->orderBy('nome')
            ->get(['id', 'nome'])
            ->map(fn ($categoria) => ['id' => $categoria->id, 'nome' => $categoria->nome])
            ->values()
            ->all();
    }

    private function usuario(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
