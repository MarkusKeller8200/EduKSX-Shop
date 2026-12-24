/** Angaben auf jeder Seite (HandleInertiaRequests). */
export type SharedProps = {
    name: string;
    user: { name: string; can: { accounts: boolean } } | null;
    status: string | null;
    errors: Record<string, string>;
};
