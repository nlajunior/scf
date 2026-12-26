/**
 * Formatação no padrão brasileiro (RNF06). As funções trabalham sobre o
 * texto recebido do servidor, sem converter para número nem para Date:
 * assim não há erro de ponto flutuante (RNF08) nem mudança de dia pelo fuso
 * do navegador.
 */

/** "1234.5" → "R$ 1.234,50" */
export function formatarMoeda(valor: string): string {
    return `R$ ${formatarDecimal(valor)}`;
}

/** "1234.5" → "1.234,50" */
export function formatarDecimal(valor: string): string {
    const negativo = valor.startsWith('-');
    const [inteiros, centavos = ''] = valor.replace('-', '').split('.');
    const milhares = inteiros.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${negativo ? '-' : ''}${milhares},${centavos.padEnd(2, '0').slice(0, 2)}`;
}

/** "2026-03-10" → "10/03/2026" */
export function formatarData(data: string): string {
    const [ano, mes, dia] = data.split('-');

    return `${dia}/${mes}/${ano}`;
}

/** Valor para preencher o campo do formulário: "1234.50" → "1234,50" */
export function valorParaCampo(valor: string): string {
    return valor.replace('.', ',');
}
