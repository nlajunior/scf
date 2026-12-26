<?php

use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\GastoController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('gastos', GastoController::class)->except('show');
    Route::resource('categorias', CategoriaController::class)->except('show');
});

require __DIR__.'/settings.php';
