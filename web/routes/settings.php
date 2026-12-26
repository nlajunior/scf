<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Foto de perfil (ADR 0002, seção 2.6). A rota de leitura não recebe id:
    // cada pessoa só abre a própria foto (RN05). O envio é POST porque o PHP
    // não lê arquivos de um PATCH com multipart.
    Route::get('settings/profile/avatar', [ProfileController::class, 'avatar'])->name('avatar.show');
    Route::post('settings/profile/avatar', [ProfileController::class, 'atualizarAvatar'])
        ->middleware('throttle:10,1')
        ->name('avatar.update');
    Route::delete('settings/profile/avatar', [ProfileController::class, 'removerAvatar'])->name('avatar.destroy');

    // A tela de segurança pede a senha antes de abrir (por 3 horas): é dela
    // que saem os pedidos de ativar, desativar e ver os códigos dos dois
    // fatores, que o Fortify só aceita com a senha confirmada (RN15).
    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
