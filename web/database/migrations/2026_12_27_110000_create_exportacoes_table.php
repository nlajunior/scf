<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos de exportação de gastos em CSV (RF15, RF17). O arquivo é gerado
 * pela fila e fica disponível por 24 horas (RN12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exportacoes', function (Blueprint $table) {
            $table->id();
            // Sem exclusão em cascata: a exclusão de conta apaga as
            // exportações explicitamente, antes dos gastos (RN11).
            $table->foreignId('user_id')->constrained();
            // Filtros da listagem no momento do pedido: inicio, fim e
            // categoria_id, como em FiltrarGastos.
            $table->json('filtros');
            // processando, concluida, falha ou expirada (StatusExportacao).
            $table->string('status', 20)->default('processando');
            // Caminho no disco privado. Nulo até o arquivo ser gerado e
            // depois de removido.
            $table->string('caminho')->nullable();
            $table->unsignedInteger('linhas')->nullable();
            $table->timestamp('concluida_em')->nullable();
            $table->timestamp('expira_em')->nullable();
            $table->timestamps();

            // A tela lista as exportações do usuário, das mais recentes.
            $table->index(['user_id', 'created_at']);
            // A limpeza agendada procura as concluídas já vencidas.
            $table->index(['status', 'expira_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exportacoes');
    }
};
