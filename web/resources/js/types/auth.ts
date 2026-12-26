// Campos enviados pelo HandleInertiaRequests: só o que as telas usam.
export type User = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    // Endereço da foto, com o nome do arquivo como versão, ou nulo.
    avatar: string | null;
};

export type Auth = {
    user: User;
};

// Textos que mudam conforme a etapa das telas de dois fatores.
export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
