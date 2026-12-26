<?php

namespace App\Support;

/**
 * Nomes das filas (RNF10, ADR 0002, seção 2.5). E-mails e exportações têm
 * filas e supervisores próprios no Horizon, para que uma exportação demorada
 * não atrase o e-mail de verificação nem o de recuperação de senha.
 */
final class Filas
{
    public const EMAILS = 'emails';

    public const EXPORTACOES = 'exportacoes';

    /**
     * Jobs sem fila definida. Atendida pelo supervisor de e-mails, depois da
     * fila de e-mails.
     */
    public const PADRAO = 'default';

    /**
     * @return list<string>
     */
    public static function todas(): array
    {
        return [self::EMAILS, self::EXPORTACOES, self::PADRAO];
    }
}
