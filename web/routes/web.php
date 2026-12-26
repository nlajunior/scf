<?php

use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ExportacaoController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\ResumoController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('resumo', [ResumoController::class, 'index'])->name('resumo.index');
    Route::resource('gastos', GastoController::class)->except('show');
    Route::get('exportacoes', [ExportacaoController::class, 'index'])->name('exportacoes.index');
    Route::post('exportacoes', [ExportacaoController::class, 'store'])->name('exportacoes.store');
    Route::get('exportacoes/{exportacao}/download', [ExportacaoController::class, 'download'])->name('exportacoes.download');
    Route::resource('categorias', CategoriaController::class)->except('show');
});

require __DIR__.'/settings.php';
