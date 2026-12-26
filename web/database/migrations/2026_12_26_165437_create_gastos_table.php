<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            // Sem exclusão em cascata: a exclusão de conta apaga os gastos
            // explicitamente, antes das categorias (RN11).
            $table->foreignId('user_id')->constrained();
            // restrictOnDelete: o banco impede excluir uma categoria que tenha
            // gastos (RN07), mesmo que a regra da aplicação falhe.
            $table->foreignId('categoria_id')->constrained()->restrictOnDelete();
            $table->string('descricao', 255);
            // Tipo decimal, nunca ponto flutuante (RNF08). O máximo é
            // 99.999.999,99 (D06).
            $table->decimal('valor', 10, 2);
            $table->date('data');
            $table->timestamps();

            // A listagem filtra por usuário e ordena por data (RF02).
            $table->index(['user_id', 'data']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
