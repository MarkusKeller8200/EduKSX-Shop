import { Head } from '@inertiajs/react';
import { AppHeader, ColorSchemeToggle, useColorScheme } from '@eduksx/ui';
import type { ReactNode } from 'react';

/** Rahmen der Seiten ohne Anmeldung; Seitenleiste und Fusszeile mit den Pflichtlinks folgen mit Schritt 4 (#8). */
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

    return (
        <div className="flex min-h-dvh flex-col">
            <Head title={title} />
            <AppHeader product="Shop" homeUrl="/">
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
                {children}
            </main>
        </div>
    );
}
