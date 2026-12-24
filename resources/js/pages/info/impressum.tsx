import { Alert } from '@eduksx/ui';
import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { Imprint } from '@/types/shared';

/** Impressum (W8): Angaben aus der Administration, nie fest im Code. */
export default function ImprintPage({
    imprint,
    labels,
}: {
    imprint: Imprint;
    labels: Imprint;
}) {
    const fields = (Object.keys(labels) as (keyof Imprint)[]).filter(
        (field) => imprint[field] !== '',
    );

    return (
        <InfoLayout title="Impressum" lead="Wer diese Anwendung betreibt.">
            {fields.length === 0 ? (
                <Alert variant="warning">
                    Die Angaben zur Betreiberin fehlen noch. Die Administration
                    trägt sie unter «System» ein.
                </Alert>
            ) : (
                <dl className="flex max-w-prose flex-col gap-3">
                    {fields.map((field) => (
                        <div key={field}>
                            <dt className="text-sm text-muted-foreground">
                                {labels[field]}
                            </dt>
                            <dd className="whitespace-pre-line">
                                {imprint[field]}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}
            <InfoSection id="entwicklung" title="Entwicklung">
                <p>
                    EduKSX-Shop gehört zu EduKSX, freier Software für Schulen.
                    Fehler und Wünsche melden Sie bitte über «Fehler melden» in
                    der Fusszeile, ohne Namen und ohne Personendaten.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
