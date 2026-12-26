/** Gasto como aparece na listagem. */
export type Gasto = {
    id: number;
    descricao: string;
    /** Texto decimal, como "49.90" (RNF08). */
    valor: string;
    /** Data no formato aaaa-mm-dd. */
    data: string;
    categoria: string;
};

/** Gasto como chega ao formulário de edição. */
export type GastoEdicao = {
    id: number;
    descricao: string;
    valor: string;
    data: string;
    categoria_id: number;
};

/** Filtros da listagem de gastos, como vieram da URL (RF05). */
export type FiltrosGastos = {
    /** Data inicial (aaaa-mm-dd), incluída no período. */
    inicio: string | null;
    /** Data final (aaaa-mm-dd), incluída no período. */
    fim: string | null;
    categoria_id: number | null;
};
