<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Limite mensal opcional por categoria (RF13, RN09). Vale para todos os
 * meses até ser alterado, por isso fica na própria categoria, sem histórico.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // Mesmo tipo do valor dos gastos (RNF08). Nulo: sem limite.
            $table->decimal('limite_mensal', 10, 2)->nullable()->after('nome');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn('limite_mensal');
        });
    }
};
