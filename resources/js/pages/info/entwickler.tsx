import InfoLayout, { InfoSection } from '@/layouts/info-layout';

const REPOSITORY = 'https://github.com/MarkusKeller8200/EduKSX-Shop';

/** Entwicklerhinweise (W3), öffentlich: Aufbau, Einstieg, Schnittstelle. */
export default function DevelopersPage() {
    return (
        <InfoLayout
            title="Für Entwickler"
            lead="Aufbau, Einstieg und Schnittstelle von EduKSX-Shop."
        >
            <InfoSection id="aufbau" title="Aufbau">
                <ul>
                    <li>
                        Laravel mit <code>eduksx/core</code>, React über Inertia
                        mit <code>@eduksx/ui</code>, PostgreSQL
                    </li>
                    <li>
                        Rechte stehen in <code>config/access/roles.php</code>.
                        Geprüft wird immer das Recht, nie die Rolle.
                    </li>
                    <li>
                        Jede Abfrage ist auf die eigene Schule begrenzt (
                        <code>BelongsToOrganization</code>).
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="api" title="Schnittstelle">
                <p>
                    Eigene Bestellungen lesen und erfassen Sie unter{' '}
                    <code>/api/v1/me/orders</code>. Bis EduKSX-Ident steht, gilt
                    dafür die Sitzung aus der Oberfläche; andere Programme haben
                    noch keinen Zugang.
                </p>
                <ul>
                    <li>
                        <a href="/api/docs">Interaktive Beschreibung</a>
                    </li>
                    <li>
                        <a href="/openapi/shop-v1.json" target="_blank">
                            OpenAPI 3.1 als Datei
                        </a>
                    </li>
                </ul>
                <p>
                    Die Kennungen dafür liefern{' '}
                    <code>/api/v1/org/products</code>,{' '}
                    <code>/api/v1/org/units</code> und{' '}
                    <code>/api/v1/me/budgets</code>.
                </p>
                <p>
                    Ihre Daten laden Sie unter{' '}
                    <code>/api/v1/me/data-export</code> herunter, sofern Sie
                    sich in den letzten 10 Minuten mit dem Passkey bestätigt
                    haben. Sonst kommt <code>423</code>.
                </p>
                <p>
                    Eine neue Bestellung verlangt die Kopfzeile{' '}
                    <code>Idempotency-Key</code>: Kommt dieselbe Anfrage
                    innerhalb von 24 Stunden zweimal, entsteht nur eine
                    Bestellung.
                </p>
                <p>
                    Fehler kommen als <code>application/problem+json</code> nach
                    RFC 9457.
                </p>
            </InfoSection>
            <InfoSection id="einstieg" title="Einstieg">
                <ul>
                    <li>
                        <a href={REPOSITORY} target="_blank" rel="noreferrer">
                            Quellcode und Anleitung
                        </a>
                    </li>
                    <li>
                        Sicherheitslücken bitte{' '}
                        <a
                            href={`${REPOSITORY}/security`}
                            target="_blank"
                            rel="noreferrer"
                        >
                            vertraulich melden
                        </a>
                        , nie als öffentliches Issue.
                    </li>
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
