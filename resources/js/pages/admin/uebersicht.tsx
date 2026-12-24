import { Link } from '@inertiajs/react';
import { Alert } from '@eduksx/ui';
import AppLayout from '@/layouts/app-layout';

const LABELS = {
    active: 'Aktive Konten',
    without_passkey: 'Davon ohne Passkey',
    locked: 'Gesperrte Konten',
};

/** Übersicht der Administration: nur Zahlen, keine Namen (MV2). */
export default function AdminOverviewPage({
    counts,
    hasImprint,
}: {
    counts: Record<keyof typeof LABELS, number>;
    hasImprint: boolean;
}) {
    return (
        <AppLayout
            title="Übersicht"
            lead="Der Stand Ihrer Schule in Zahlen, ohne Namen."
        >
            {hasImprint ? null : (
                <Alert variant="warning" title="Das Impressum fehlt noch">
                    Tragen Sie die Angaben der Schule unter{' '}
                    <Link
                        href="/admin/system"
                        className="underline underline-offset-4"
                    >
                        System
                    </Link>{' '}
                    ein.
                </Alert>
            )}
            <dl className="grid gap-4 sm:grid-cols-3">
                {(Object.keys(LABELS) as (keyof typeof LABELS)[]).map((key) => (
                    <div
                        key={key}
                        className="flex flex-col-reverse justify-end rounded-lg border border-border bg-card p-4"
                    >
                        <dt className="text-sm text-muted-foreground">
                            {LABELS[key]}
                        </dt>
                        <dd className="text-3xl font-semibold tabular-nums">
                            {counts[key]}
                        </dd>
                    </div>
                ))}
            </dl>
        </AppLayout>
    );
}
