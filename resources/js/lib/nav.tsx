import type { NavGroup, NavLink } from '@eduksx/ui';
import {
    ClipboardList,
    Coins,
    FileCheck,
    FileUp,
    Gauge,
    House,
    KeyRound,
    Package,
    PackageCheck,
    Percent,
    ReceiptText,
    School,
    Settings2,
    ShoppingBasket,
    ShoppingCart,
    Sparkles,
    Stamp,
    Tags,
    Truck,
    Users,
    Wallet,
    Wrench,
} from '@eduksx/ui/lucide';
import type { ReactNode } from 'react';
import type { Can, Counts } from '@/types/shared';

/** Menü nach Recht: Wer etwas nicht darf, sieht es nicht. Daraus entsteht auch die Sitemap (S2). */
export function navGroups(can: Can, counts?: Counts | null): NavGroup[] {
    const groups: (Omit<NavGroup, 'items'> & {
        items: (NavLink | false | undefined)[];
    })[] = [
        {
            id: 'shop',
            label: 'Shop',
            icon: <ShoppingCart />,
            items: [
                link('start', 'Startseite', '/', <House />),
                can['products.read'] &&
                    link('katalog', 'Katalog', '/katalog', <Package />),
                can['own_orders.write'] &&
                    link(
                        'warenkorb',
                        counted('Warenkorb', counts?.cart),
                        '/warenkorb',
                        <ShoppingBasket />,
                    ),
                can['own_orders.read'] &&
                    link(
                        'bestellungen',
                        counted('Meine Bestellungen', counts?.returned),
                        '/bestellungen',
                        <ReceiptText />,
                    ),
                can['own_account.read'] &&
                    link('konto', 'Mein Konto', '/konto', <KeyRound />),
            ],
        },
        {
            id: 'einkauf',
            label: 'Einkauf',
            icon: <ClipboardList />,
            items: can['products.write']
                ? [
                      can['purchasing.read'] &&
                          link(
                              'einkauf-bestellungen',
                              counted('Bestellen', counts?.purchasing),
                              '/einkauf/bestellungen',
                              <PackageCheck />,
                          ),
                      can['free_requests.write'] &&
                          link(
                              'wuensche',
                              counted('Freie Wünsche', counts?.requests),
                              '/einkauf/wuensche',
                              <Sparkles />,
                          ),
                      link(
                          'artikel',
                          'Artikel',
                          '/einkauf/artikel',
                          <Package />,
                      ),
                      link(
                          'kategorien',
                          'Kategorien',
                          '/einkauf/kategorien',
                          <Tags />,
                      ),
                      link(
                          'lieferanten',
                          'Lieferanten',
                          '/einkauf/lieferanten',
                          <Truck />,
                      ),
                      link('mwst', 'MWST-Sätze', '/einkauf/mwst', <Percent />),
                      link('import', 'Import', '/einkauf/import', <FileUp />),
                  ]
                : [],
        },
        {
            id: 'finanzen',
            label: 'Finanzen',
            icon: <Coins />,
            items: [
                can['budget_orders.read'] &&
                    link(
                        'freigaben',
                        counted('Freigaben', counts?.approvals),
                        '/freigaben',
                        <Stamp />,
                    ),
                (can['budgets.read'] || can['budget_orders.read']) &&
                    link('budgets', 'Budgets', '/budgets', <Wallet />),
                can['budgets.export'] &&
                    link(
                        'belege',
                        'Bestellbelege',
                        '/budgets/belege',
                        <FileCheck />,
                    ),
                can['budgets.write'] &&
                    link(
                        'einheiten',
                        'Schulhäuser und Klassen',
                        '/budgets/einheiten',
                        <School />,
                    ),
            ],
        },
        {
            id: 'admin',
            label: 'Administration',
            icon: <Wrench />,
            items: can['administration.access']
                ? [
                      link('uebersicht', 'Übersicht', '/admin', <Gauge />),
                      can['accounts.read'] &&
                          link(
                              'benutzer',
                              'Benutzer',
                              '/admin/benutzer',
                              <Users />,
                          ),
                      link('system', 'System', '/admin/system', <Settings2 />),
                  ]
                : [],
        },
    ];

    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => typeof item === 'object'),
        }))
        .filter((group) => group.items.length > 0);
}

/** «Warenkorb (3)»; ohne Zahl, wenn nichts ansteht. */
const counted = (label: string, count = 0): string =>
    count > 0 ? `${label} (${count})` : label;

/** Name ohne Zähler, für den Pfad über der Seite. */
export const withoutCount = (label: string): string =>
    label.replace(/ \(\d+\)$/, '');

/** Informationsseiten (KONZEPT-MODULVORLAGE W1–W8), für alle lesbar und in der Fusszeile verlinkt. */
export const INFO_PAGES: readonly (readonly [string, string])[] = [
    ['/hilfe', 'Hilfe'],
    ['/datenschutz', 'Datenschutz'],
    ['/rechtliches', 'Rechtliches'],
    ['/impressum', 'Impressum'],
    ['/ki', 'KI-Hinweise'],
    ['/versionen', 'Das ist neu'],
    ['/entwickler', 'Für Entwickler'],
    ['/api/docs', 'API-Beschreibung'],
];

/** Seiten ohne eigenen Menüpunkt (S2), mit der Seite, unter der sie liegen, und dem Weg dorthin. */
export const HIDDEN_PAGES: readonly {
    path: string;
    label: string;
    parent: string;
    way: 'über Seite' | 'Ablauf' | 'Mail/Brief';
    needsAccount: boolean;
}[] = [
    {
        path: '/einrichten',
        label: 'Zugang einrichten',
        parent: 'Anmelden',
        way: 'Mail/Brief',
        needsAccount: false,
    },
    {
        path: '/bestaetigen',
        label: 'Mit Passkey bestätigen',
        parent: 'Mein Konto',
        way: 'Ablauf',
        needsAccount: true,
    },
];

const link = (
    id: string,
    label: string,
    href: string,
    icon: ReactNode,
): NavLink => ({ id, label, href, icon });

/** Eintrag zur Adresse; die längste passende Adresse gewinnt. */
export function currentEntry(
    groups: NavGroup[],
    path: string,
): { group: NavGroup; item: NavLink } | null {
    const hits = groups.flatMap((group) =>
        (group.items ?? [])
            .filter(
                ({ href }) =>
                    href && (path === href || path.startsWith(`${href}/`)),
            )
            .map((item) => ({ group, item })),
    );

    return (
        hits.sort(
            (a, b) => (b.item.href?.length ?? 0) - (a.item.href?.length ?? 0),
        )[0] ?? null
    );
}
