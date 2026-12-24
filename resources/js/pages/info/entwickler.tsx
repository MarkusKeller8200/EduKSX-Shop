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
                    Es gibt noch keine Endpunkte. Das Gerüst der Beschreibung
                    steht schon:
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
