<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Conta\AtualizarPerfil;
use App\Actions\Conta\ExcluirConta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, AtualizarPerfil $atualizarPerfil): RedirectResponse
    {
        $emailMudou = $atualizarPerfil->handle($request->user(), $request->dados());

        Inertia::flash('toast', $emailMudou
            ? ['type' => 'warning', 'message' => 'Perfil atualizado. Enviamos um link para confirmar o novo e-mail.']
            : ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, ExcluirConta $excluirConta): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $excluirConta->handle($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
