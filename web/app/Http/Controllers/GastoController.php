<?php

namespace App\Http\Controllers;

use App\Actions\Gastos\AtualizarGasto;
use App\Actions\Gastos\CriarGasto;
use App\Actions\Gastos\ExcluirGasto;
use App\Actions\Gastos\FiltrarGastos;
use App\Actions\Limites\AvisosDeLimite;
use App\Http\Requests\Gastos\FiltrarGastosRequest;
use App\Http\Requests\Gastos\SalvarGastoRequest;
use App\Models\Gasto;
use App\Models\User;
use App\Support\MensagemDeLimite;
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

    public function store(SalvarGastoRequest $request, CriarGasto $criarGasto, AvisosDeLimite $avisosDeLimite): RedirectResponse
    {
        $gasto = $criarGasto->handle($this->usuario($request), $request->dados());

        $this->avisarSalvo($gasto, 'Gasto cadastrado.', $avisosDeLimite);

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

    public function update(SalvarGastoRequest $request, Gasto $gasto, AtualizarGasto $atualizarGasto, AvisosDeLimite $avisosDeLimite): RedirectResponse
    {
        $gasto = $atualizarGasto->handle($gasto, $request->dados());

        $this->avisarSalvo($gasto, 'Gasto atualizado.', $avisosDeLimite);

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
     * Confirma o gasto salvo e, se a categoria chegou a 80% do limite no mês
     * do gasto, troca a confirmação por um aviso (RF14). O gasto já foi
     * gravado: o limite nunca impede salvar (RN10).
     */
    private function avisarSalvo(Gasto $gasto, string $confirmacao, AvisosDeLimite $avisosDeLimite): void
    {
        $aviso = $avisosDeLimite->handle($gasto->user, $gasto->data, $gasto->categoria_id)[0] ?? null;

        Inertia::flash('toast', $aviso === null
            ? ['type' => 'success', 'message' => $confirmacao]
            : ['type' => 'warning', 'message' => $confirmacao.' '.MensagemDeLimite::para($aviso, $gasto->data)],
        );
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
