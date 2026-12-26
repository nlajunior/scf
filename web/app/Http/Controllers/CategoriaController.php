<?php

namespace App\Http\Controllers;

use App\Actions\Categorias\AtualizarCategoria;
use App\Actions\Categorias\CriarCategoria;
use App\Actions\Categorias\ExcluirCategoria;
use App\Exceptions\CategoriaComGastosException;
use App\Http\Requests\Categorias\SalvarCategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoriaController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Categoria::class);

        return Inertia::render('categorias/Index', [
            'categorias' => $request->user()->categorias()
                ->orderBy('nome')
                ->get(['id', 'nome', 'limite_mensal']),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Categoria::class);

        return Inertia::render('categorias/Create');
    }

    public function store(SalvarCategoriaRequest $request, CriarCategoria $criarCategoria): RedirectResponse
    {
        $criarCategoria->handle($request->user(), $request->dados());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoria cadastrada.']);

        return to_route('categorias.index');
    }

    public function edit(Categoria $categoria): Response
    {
        Gate::authorize('update', $categoria);

        return Inertia::render('categorias/Edit', [
            'categoria' => $categoria->only(['id', 'nome', 'limite_mensal']),
        ]);
    }

    public function update(SalvarCategoriaRequest $request, Categoria $categoria, AtualizarCategoria $atualizarCategoria): RedirectResponse
    {
        $atualizarCategoria->handle($categoria, $request->dados());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoria atualizada.']);

        return to_route('categorias.index');
    }

    public function destroy(Categoria $categoria, ExcluirCategoria $excluirCategoria): RedirectResponse
    {
        Gate::authorize('delete', $categoria);

        try {
            $excluirCategoria->handle($categoria);
        } catch (CategoriaComGastosException) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "A categoria {$categoria->nome} tem gastos e não pode ser excluída.",
            ]);

            return to_route('categorias.index');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoria excluída.']);

        return to_route('categorias.index');
    }
}
