export type User = {
    id: string;
    name: string;
    email: string;
};

export type Auth = {
    user: User | null;
};
