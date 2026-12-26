// Campos enviados pelo HandleInertiaRequests: só o que as telas usam.
export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    email_verified_at: string | null;
};

export type Auth = {
    user: User;
};
