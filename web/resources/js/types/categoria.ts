export type Categoria = {
    id: number;
    nome: string;
};

/** Categoria como aparece na tela de categorias, com o limite mensal. */
export type CategoriaComLimite = Categoria & {
    /** Texto decimal, como "500.00". Nulo: sem limite (RN09). */
    limite_mensal: string | null;
};
