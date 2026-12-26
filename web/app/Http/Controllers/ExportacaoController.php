<?php

namespace App\Http\Controllers;

use App\Actions\Exportacoes\SolicitarExportacao;
use App\Http\Requests\Gastos\FiltrarGastosRequest;
use App\Models\Exportacao;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportacaoController extends Controller
{
    /**
     * Exportações do usuário, das mais recentes, com status e link (RF17,
     * D08).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Exportacao::class);

        $user = $this->usuario($request);
        $categorias = $user->categorias()->pluck('nome', 'id');

        $exportacoes = $user->exportacoes()
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->through(fn (Exportacao $exportacao) => [
                'id' => $exportacao->id,
                'status' => $exportacao->status->value,
                'rotulo' => $exportacao->status->rotulo(),
                // Data e hora no fuso da aplicação; o Vue só formata.
                'pedida_em' => $exportacao->created_at?->format('Y-m-d H:i'),
                'expira_em' => $exportacao->expira_em?->format('Y-m-d H:i'),
                'linhas' => $exportacao->linhas,
                'disponivel' => $exportacao->disponivel(),
                'filtros' => [
                    'inicio' => $exportacao->filtros['inicio'] ?? null,
                    'fim' => $exportacao->filtros['fim'] ?? null,
                    // A categoria pode ter sido excluída depois do pedido.
                    'categoria' => isset($exportacao->filtros['categoria_id'])
                        ? ($categorias[$exportacao->filtros['categoria_id']] ?? 'Categoria excluída')
                        : null,
                ],
            ]);

        return Inertia::render('exportacoes/Index', [
            'exportacoes' => $exportacoes,
        ]);
    }

    /**
     * Pede a exportação em CSV dos gastos do filtro atual (RF15). Os filtros
     * são validados como os da listagem.
     */
    public function store(FiltrarGastosRequest $request, SolicitarExportacao $solicitarExportacao): RedirectResponse
    {
        $solicitarExportacao->handle($this->usuario($request), $request->filtros());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Exportação solicitada. O arquivo fica pronto em instantes.']);

        return to_route('exportacoes.index');
    }

    /**
     * Baixa o arquivo: só o dono (403 para os demais) e só dentro das 24
     * horas (RN05, RN12).
     */
    public function download(Exportacao $exportacao): StreamedResponse|RedirectResponse
    {
        Gate::authorize('view', $exportacao);

        $disco = Storage::disk('local');

        if (! $exportacao->disponivel() || ! $disco->exists((string) $exportacao->caminho)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Este arquivo não está mais disponível. Peça uma nova exportação.']);

            return to_route('exportacoes.index');
        }

        return $disco->download(
            (string) $exportacao->caminho,
            'gastos-'.$exportacao->created_at?->format('Y-m-d-His').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    private function usuario(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
