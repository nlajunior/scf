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

/** Exportação como aparece na tela de exportações (RF17). */
export type Exportacao = {
    id: number;
    status: 'processando' | 'concluida' | 'falha' | 'expirada';
    rotulo: string;
    /** "aaaa-mm-dd hh:mm", no fuso da aplicação. */
    pedida_em: string;
    expira_em: string | null;
    linhas: number | null;
    disponivel: boolean;
    filtros: {
        inicio: string | null;
        fim: string | null;
        categoria: string | null;
    };
};
