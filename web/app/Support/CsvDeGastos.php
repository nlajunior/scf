<?php

namespace App\Support;

use App\Models\Gasto;

/**
 * Formato do CSV de gastos (RF15), pensado para abrir direto em uma
 * planilha em português: BOM UTF-8 para os acentos, ";" como separador,
 * datas em dd/mm/aaaa e valores com vírgula decimal.
 */
final class CsvDeGastos
{
    public const BOM = "\u{FEFF}";

    public const SEPARADOR = ';';

    /**
     * @return list<string>
     */
    public static function cabecalho(): array
    {
        return ['Data', 'Descrição', 'Categoria', 'Valor (R$)'];
    }

    /**
     * @return list<string>
     */
    public static function linha(Gasto $gasto): array
    {
        return [
            $gasto->data->format('d/m/Y'),
            self::comoTexto($gasto->descricao),
            self::comoTexto($gasto->categoria->nome),
            // "1234.50" → "1234,50": sem separador de milhar, para a
            // planilha reconhecer o número.
            str_replace('.', ',', $gasto->valor),
        ];
    }

    /**
     * Uma célula que começa com =, +, -, @, tabulação ou retorno seria lida
     * como fórmula pela planilha (injeção de CSV). O apóstrofo no início faz
     * a planilha tratá-la como texto.
     */
    public static function comoTexto(string $valor): string
    {
        return $valor !== '' && str_contains("=+-@\t\r", $valor[0])
            ? "'".$valor
            : $valor;
    }
}
