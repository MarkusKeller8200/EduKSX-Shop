import { usePage } from '@inertiajs/react';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import { HIDDEN_PAGES, INFO_PAGES, navGroups } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

type Group = {
    id: string;
    label: string;
    links: readonly (readonly [string, string])[];
};

/** Alle Seiten, die die Person öffnen darf, aus den Daten des Menüs (KONZEPT-MODULVORLAGE S1–S4). */
export default function SitemapPage() {
    const { user } = usePage<SharedProps>().props;
    const menu: Group[] = user
        ? navGroups(user.can).map(({ id, label, items }) => ({
              id,
              label,
              links: (items ?? []).map(
                  (item) => [item.href ?? '/', item.label] as const,
              ),
          }))
        : [
              {
                  id: 'shop',
                  label: 'Shop',
                  links: [
                      ['/', 'Startseite'],
                      ['/anmelden', 'Anmelden'],
                  ],
              },
          ];
    const groups = [
        ...menu,
        { id: 'info', label: 'Informationen', links: INFO_PAGES },
    ];

    return (
        <InfoLayout title="Sitemap" lead="Alle Seiten auf einen Blick.">
            {groups.map((group) => (
                <InfoSection key={group.id} id={group.id} title={group.label}>
                    <ul>
                        {group.links.map(([href, label]) => (
                            <li key={href}>
                                <a href={href}>{label}</a>
                            </li>
                        ))}
                    </ul>
                </InfoSection>
            ))}
            <InfoSection id="ohne-menuepunkt" title="Ohne Menüpunkt">
                <ul>
                    {HIDDEN_PAGES.filter(
                        (page) => user !== null || !page.needsAccount,
                    ).map((page) => (
                        <li key={page.path}>
                            {page.label}{' '}
                            <span className="text-muted-foreground">
                                (unter «{page.parent}», Weg: {page.way})
                            </span>
                        </li>
                    ))}
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
