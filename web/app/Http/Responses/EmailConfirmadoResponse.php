<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Depois de confirmar o e-mail, leva ao painel (ou à página que o usuário
 * tentou abrir) com uma mensagem, em vez do "?verified=1" do Fortify.
 */
class EmailConfirmadoResponse implements VerifyEmailResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'E-mail confirmado.']);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
