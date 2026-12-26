<?php

use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportacaoController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\ResumoController;
use Illuminate\Support\Facades\Route;

// Sem página inicial (RF21): o visitante vai para o login, e o usuário
// autenticado que chega ao login é levado ao painel pelo middleware guest.
Route::redirect('/', '/login')->name('home');

// Rotas do domínio: exigem o e-mail confirmado (RN13). As configurações
// (routes/settings.php) ficam só com auth, para que um usuário com o e-mail
// errado consiga corrigi-lo ou excluir a conta (D11).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('resumo', [ResumoController::class, 'index'])->name('resumo.index');
    Route::resource('gastos', GastoController::class)->except('show');
    Route::get('exportacoes', [ExportacaoController::class, 'index'])->name('exportacoes.index');
    Route::post('exportacoes', [ExportacaoController::class, 'store'])->name('exportacoes.store');
    Route::get('exportacoes/{exportacao}/download', [ExportacaoController::class, 'download'])->name('exportacoes.download');
    Route::resource('categorias', CategoriaController::class)->except('show');
});

require __DIR__.'/settings.php';
