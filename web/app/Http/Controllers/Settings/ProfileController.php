<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Conta\AtualizarAvatar;
use App\Actions\Conta\AtualizarPerfil;
use App\Actions\Conta\ExcluirConta;
use App\Actions\Conta\RemoverAvatar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AvatarRequest;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'status' => $request->session()->get('status'),
            'avatar' => $request->user()->urlDoAvatar(),
        ]);
    }

    /**
     * Devolve a foto do usuário autenticado, guardada no disco privado.
     */
    public function avatar(Request $request): StreamedResponse
    {
        $caminho = $request->user()->avatar;
        $disco = Storage::disk('local');

        abort_if($caminho === null || ! $disco->exists($caminho), 404);

        return $disco->response($caminho, headers: [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function atualizarAvatar(AvatarRequest $request, AtualizarAvatar $atualizarAvatar): RedirectResponse
    {
        $atualizarAvatar->handle($request->user(), $request->arquivo());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Foto atualizada.']);

        return to_route('profile.edit');
    }

    public function removerAvatar(Request $request, RemoverAvatar $removerAvatar): RedirectResponse
    {
        $removerAvatar->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Foto removida.']);

        return to_route('profile.edit');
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
