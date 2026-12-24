import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    AppHeader,
    Button,
    ColorSchemeToggle,
    buttonClasses,
    useColorScheme,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import type { SharedProps } from '@/types/shared';

const LINK = buttonClasses({ variant: 'ghost', size: 'sm' });

/** Rahmen aller Seiten; Seitenleiste und Fusszeile mit den Pflichtlinks folgen mit Schritt 4 (#8). */
export default function InfoLayout({
    title,
    lead,
    children,
}: {
    title: string;
    lead: ReactNode;
    children?: ReactNode;
}) {
    const [scheme, setScheme] = useColorScheme();
    const { user, status } = usePage<SharedProps>().props;

    return (
        <div className="flex min-h-dvh flex-col">
            <Head title={title} />
            <AppHeader product="Shop" homeUrl="/">
                <nav aria-label="Konto" className="flex flex-wrap items-center">
                    {user ? (
                        <>
                            {user.can.accounts ? (
                                <Link href="/admin/benutzer" className={LINK}>
                                    Benutzer
                                </Link>
                            ) : null}
                            <Link href="/konto" className={LINK}>
                                Mein Konto
                            </Link>
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => router.post('/abmelden')}
                            >
                                Abmelden
                            </Button>
                        </>
                    ) : (
                        <Link href="/anmelden" className={LINK}>
                            Anmelden
                        </Link>
                    )}
                </nav>
                <ColorSchemeToggle value={scheme} onChange={setScheme} />
            </AppHeader>
            <main
                id="inhalt"
                className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-6"
            >
                <header className="flex max-w-prose flex-col gap-2">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="text-muted-foreground">{lead}</p>
                </header>
                {status ? (
                    <Alert variant="info" announce>
                        {status}
                    </Alert>
                ) : null}
                {children}
            </main>
        </div>
    );
}
