import type { AppFooterProps } from '@eduksx/ui';

/** Recht → vorhanden; nur für die Anzeige, geprüft wird immer auf dem Server. */
export type Can = Record<string, boolean>;

export type Counts = Record<
    'cart' | 'returned' | 'requests' | 'purchasing' | 'approvals',
    number
>;

/** Angaben auf jeder Seite (HandleInertiaRequests). */
export type SharedProps = {
    name: string;
    user: {
        name: string;
        role: string;
        organization: string;
        can: Can;
    } | null;
    /** Zähler der Seitenleiste */
    counts: Counts | null;
    footer: AppFooterProps;
    status: string | null;
    errors: Record<string, string>;
};

/** Angaben der Betreiberin (InstanceSettings). */
export type Imprint = Record<
    'operator' | 'address' | 'contact' | 'privacy_contact',
    string
>;
