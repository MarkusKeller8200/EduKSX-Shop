import { Head, router, usePage } from '@inertiajs/react';
import {
    Alert,
    BrandWordmark,
    Breadcrumbs,
    cn,
    EduksxIcon,
    SidebarLayout,
    SideNav,
    SideNavHeader,
    SideNavUser,
    SideNavVersion,
    useSidebar,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import AppTools from '@/components/app-tools';
import InertiaLinks from '@/components/inertia-links';
import ShopFooter, { STAGES } from '@/components/shop-footer';
import { currentEntry, navGroups, withoutCount } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

const FOCUS_RING =
    'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

/**
 * Rahmen aller angemeldeten Seiten: Seitenleiste nach Recht, Pfad, Werkzeuge, Seitenkopf und Fusszeile aus @eduksx/ui.
 */
export default function AppLayout({
    title,
    lead,
    children,
}: {
    title: string;
    lead?: ReactNode;
    children?: ReactNode;
}) {
    const page = usePage<SharedProps>();
    const { user, status, footer, counts } = page.props;
    const groups = navGroups(user?.can ?? {}, counts);
    const current = currentEntry(groups, page.url.split('?')[0]);
    const [view, setView] = useViewWidth();
    const [align] = useViewAlign();
    const trail = current
        ? [
              { label: current.group.label },
              {
                  label: withoutCount(current.item.label),
                  href: current.item.href,
              },
          ]
        : [{ label: title }];
    const alignClass = viewAlignClass(align, true);

    return (
        <>
            <Head title={title} />
            {/* vor der Seitenleiste, damit die Tastatur das Menü überspringen kann (WCAG 2.4.1) */}
            <a
                href="#inhalt"
                className={cn(
                    'sr-only bg-background text-sm focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-(--layer-dialog) focus:px-3 focus:py-2 focus:shadow-md',
                    FOCUS_RING,
                )}
            >
                Zum Inhalt springen
            </a>
            <SidebarLayout
                sheetTitle="Menü"
                header={
                    <InertiaLinks>
                        <SideNavHeader
                            brand={
                                <BrandWordmark
                                    brand="education"
                                    suffix="Shop"
                                />
                            }
                            mark={<EduksxIcon name="shop" size={28} />}
                            organization={user?.organization || undefined}
                            homeHref="/"
                        />
                    </InertiaLinks>
                }
                nav={
                    <InertiaLinks>
                        <SideNav
                            groups={groups}
                            current={current?.item.id}
                            variant="flaeche"
                            storageKey="shop"
                        />
                    </InertiaLinks>
                }
                footer={
                    <>
                        <SideNavVersion
                            version={footer.version}
                            build={footer.build ?? undefined}
                            stage={STAGES[footer.stage ?? 'dev']}
                            href="/versionen"
                        />
                        {user ? (
                            <SideNavUser
                                name={user.name}
                                detail={user.role}
                                items={[
                                    {
                                        id: 'konto',
                                        label: 'Mein Konto',
                                        onSelect: () => router.visit('/konto'),
                                    },
                                    {
                                        id: 'hilfe',
                                        label: 'Hilfe',
                                        onSelect: () => router.visit('/hilfe'),
                                    },
                                    {
                                        id: 'sitemap',
                                        label: 'Sitemap',
                                        onSelect: () =>
                                            router.visit('/sitemap'),
                                    },
                                    {
                                        id: 'abmelden',
                                        label: 'Abmelden',
                                        separatorBefore: true,
                                        onSelect: () =>
                                            router.post('/abmelden'),
                                    },
                                ]}
                            />
                        ) : null}
                    </>
                }
                topbar={
                    <div className="flex min-h-9 items-center justify-between gap-2">
                        <InertiaLinks className="min-w-0">
                            <Trail items={trail} />
                        </InertiaLinks>
                        <div className="flex shrink-0 items-center gap-2">
                            <AppTools
                                groups={groups}
                                view={view}
                                onViewChange={setView}
                            />
                        </div>
                    </div>
                }
            >
                <div className="flex min-h-[calc(100dvh-3.25rem)] flex-col">
                    <main
                        id="inhalt"
                        tabIndex={-1}
                        className={cn(
                            'flex w-full flex-1 flex-col gap-6 p-4 outline-none sm:p-6',
                            alignClass,
                            viewWidthClass(view),
                        )}
                    >
                        <header className="flex flex-col gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            {lead ? (
                                <p className="max-w-prose text-muted-foreground">
                                    {lead}
                                </p>
                            ) : null}
                        </header>
                        {status ? (
                            <Alert variant="info" announce>
                                {status}
                            </Alert>
                        ) : null}
                        {children}
                    </main>
                    <ShopFooter view={view} align={alignClass} />
                </div>
            </SidebarLayout>
        </>
    );
}

/** Pfad; der erste Eintrag öffnet auf dem Handy das Menü (EduKSX-UI §2.17). */
function Trail({ items }: { items: { label: string; href?: string }[] }) {
    const sidebar = useSidebar();

    return (
        <div className="min-w-0 overflow-hidden">
            <Breadcrumbs
                items={
                    // auf dem Handy nur die Seite selbst, der Weg steht im Menü
                    sidebar?.mobile ? items.slice(-1) : items
                }
                onMenu={() => {
                    if (sidebar?.sheet) {
                        sidebar.setOpenSheet(true);
                    } else if (sidebar?.collapsed) {
                        sidebar.setCollapsed(false);
                    } else {
                        document
                            .querySelector<HTMLElement>(
                                '[data-slot="sidebar-nav"] [aria-current="page"], [data-slot="sidebar-nav"] a',
                            )
                            ?.focus();
                    }
                }}
            />
        </div>
    );
}
