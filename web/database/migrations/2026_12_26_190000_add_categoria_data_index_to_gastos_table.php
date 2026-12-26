<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A listagem filtrada por categoria (RF05) ordena por data. Com o índice
 * só em categoria_id, o MySQL ordenava as linhas em memória (filesort). O
 * índice (categoria_id, data) entrega as linhas já na ordem e também serve
 * à chave estrangeira, por isso substitui o índice antigo.
 */
return new class extends Migration
{
    private const INDICE_DA_CHAVE = 'gastos_categoria_id_foreign';

    public function up(): void
    {
        Schema::table('gastos', function (Blueprint $table) {
            $table->index(['categoria_id', 'data']);
        });

        // O índice que o MySQL cria sozinho para a chave estrangeira some ao
        // surgir o composto. Se ele foi criado explicitamente (pelo down()),
        // continua lá e é removido aqui.
        if (Schema::hasIndex('gastos', self::INDICE_DA_CHAVE)) {
            Schema::table('gastos', function (Blueprint $table) {
                $table->dropIndex(self::INDICE_DA_CHAVE);
            });
        }
    }

    public function down(): void
    {
        // A chave estrangeira precisa de um índice em categoria_id antes de
        // o composto sair.
        Schema::table('gastos', function (Blueprint $table) {
            $table->index('categoria_id', self::INDICE_DA_CHAVE);
            $table->dropIndex(['categoria_id', 'data']);
        });
    }
};
