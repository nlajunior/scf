<?php

namespace App\Enums;

/**
 * Situação de uma exportação de gastos (RF17, HU08).
 */
enum StatusExportacao: string
{
    case Processando = 'processando';
    case Concluida = 'concluida';
    case Falha = 'falha';
    /** O arquivo passou das 24 horas e foi removido (RN12). */
    case Expirada = 'expirada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Processando => 'Em processamento',
            self::Concluida => 'Concluída',
            self::Falha => 'Com falha',
            self::Expirada => 'Expirada',
        };
    }
}
