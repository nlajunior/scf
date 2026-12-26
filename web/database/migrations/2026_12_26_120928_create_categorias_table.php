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
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            // Sem exclusão em cascata: a exclusão de conta apaga os dados do
            // usuário explicitamente, na ordem certa (RN11).
            $table->foreignId('user_id')->constrained();
            // De 2 a 50 caracteres (D05). A collation utf8mb4_unicode_ci
            // torna o índice único insensível a maiúsculas (RN06).
            $table->string('nome', 50);
            $table->timestamps();

            $table->unique(['user_id', 'nome']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
