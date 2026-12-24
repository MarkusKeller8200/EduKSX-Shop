import InfoLayout, { InfoSection } from '@/layouts/info-layout';

/** Bildschirmfotos mit erfundenen Personen: scripts/hilfe-bilder.mjs */
function Shot({ name, alt }: { name: string; alt: string }) {
    return (
        <img
            src={`/bilder/hilfe/${name}.webp`}
            alt={alt}
            width={1200}
            height={750}
            loading="lazy"
            className="h-auto w-full rounded-lg border border-border"
        />
    );
}

const SECTIONS = [
    ['einrichten', 'Zugang einrichten'],
    ['anmelden', 'Anmelden'],
    ['konto', 'Mein Konto'],
    ['verloren', 'Gerät verloren'],
    ['administration', 'Administration'],
    ['probleme', 'Wenn etwas nicht klappt'],
] as const;

/** Hilfe in Einfacher Sprache, nach Aufgabe und Rolle gegliedert (W5). */
export default function HelpPage() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="So arbeiten Sie mit EduKSX-Shop. Bestellen geht noch nicht. Die Bilder zeigen erfundene Personen."
        >
            <nav aria-label="Inhalt dieser Seite">
                <ul className="flex flex-wrap gap-x-5 gap-y-2 underline underline-offset-4">
                    {SECTIONS.map(([id, label]) => (
                        <li key={id}>
                            <a href={`#${id}`}>{label}</a>
                        </li>
                    ))}
                </ul>
            </nav>
            <InfoSection id="einrichten" title="Zugang einrichten">
                <ol>
                    <li>
                        Sie erhalten von der Administration einen Link. Öffnen
                        Sie ihn.
                    </li>
                    <li>
                        Wählen Sie ein Passwort. Sie brauchen es nur, wenn Sie
                        Ihr Gerät verlieren.
                    </li>
                    <li>
                        Richten Sie den Passkey ein. Ihr Gerät fragt nach
                        Fingerabdruck, Gesicht oder PIN.
                    </li>
                    <li>
                        Sie sehen acht Codes. Drucken oder speichern Sie die
                        Codes. Bewahren Sie sie an einem sicheren Ort auf.
                    </li>
                </ol>
                <p>
                    Ein Passkey ist ein Schlüssel auf Ihrem Gerät. Er ersetzt
                    das Passwort beim Anmelden.
                </p>
                <p>
                    Manche Geräte und Passwortmanager speichern den Passkey auch
                    im Internet, zum Beispiel bei Apple, Google oder Microsoft.
                    Möchten Sie das nicht, fragen Sie die Schule nach einem
                    Sicherheitsschlüssel.
                </p>
            </InfoSection>
            <InfoSection id="anmelden" title="Anmelden">
                <ol>
                    <li>
                        Öffnen Sie <a href="/anmelden">Anmelden</a>.
                    </li>
                    <li>Klicken Sie auf «Mit Passkey anmelden».</li>
                    <li>Bestätigen Sie auf Ihrem Gerät.</li>
                </ol>
                <Shot
                    name="anmelden"
                    alt="Seite Anmelden mit der Taste «Mit Passkey anmelden»"
                />
                <p>
                    Zum Abmelden klicken Sie links unten auf Ihren Namen und
                    dann auf «Abmelden».
                </p>
            </InfoSection>
            <InfoSection id="konto" title="Mein Konto">
                <p>
                    Unter <a href="/konto">Mein Konto</a> können Sie:
                </p>
                <ul>
                    <li>einen zweiten Passkey einrichten</li>
                    <li>einen Passkey entfernen</li>
                    <li>neue Codes erstellen</li>
                    <li>Ihr Passwort ändern</li>
                    <li>Ihre Daten herunterladen</li>
                </ul>
                <p>
                    Manchmal müssen Sie dafür nochmals mit dem Passkey
                    bestätigen. Das schützt Ihr Konto.
                </p>
                <Shot
                    name="konto"
                    alt="Seite Mein Konto mit einem eingerichteten Passkey"
                />
            </InfoSection>
            <InfoSection id="verloren" title="Gerät verloren">
                <ol>
                    <li>
                        Haben Sie einen zweiten Passkey? Melden Sie sich damit
                        an. Entfernen Sie den Passkey des verlorenen Geräts
                        unter <a href="/konto">Mein Konto</a>. Das verlorene
                        Gerät wird dabei abgemeldet.
                    </li>
                    <li>
                        Haben Sie keinen zweiten Passkey? Melden Sie sich bei
                        der Administration. Sie erhalten einen neuen Link. Dort
                        brauchen Sie Ihr Passwort oder einen Ihrer Codes.
                    </li>
                </ol>
            </InfoSection>
            <InfoSection id="administration" title="Administration">
                <p>
                    Dieser Teil ist für Personen mit der Rolle Administration.
                </p>
                <ul>
                    <li>
                        <a href="/admin">Übersicht</a>: Zahlen zu den Konten.
                    </li>
                    <li>
                        <a href="/admin/benutzer">Benutzer</a>: Konten sperren
                        und wieder freigeben. Ein gesperrtes Konto wird sofort
                        abgemeldet. Mit «Auskunft» erstellen Sie eine Datei,
                        wenn jemand die eigenen Daten sehen will.
                    </li>
                    <li>
                        <a href="/admin/system">System</a>: Version ansehen und
                        das Impressum ausfüllen.
                    </li>
                </ul>
                <p>
                    Neue Konten und neue Links erstellt vorerst die Person, die
                    den Server betreut.
                </p>
                <Shot
                    name="benutzer"
                    alt="Seite Benutzer mit zwei erfundenen Konten und der Taste «Sperren»"
                />
            </InfoSection>
            <InfoSection id="probleme" title="Wenn etwas nicht klappt">
                <ul>
                    <li>
                        Beim Öffnen des Links steht «Kein Zugriff»: Der Link ist
                        abgelaufen oder schon gebraucht. Verlangen Sie einen
                        neuen Link bei der Administration.
                    </li>
                    <li>
                        Der Passkey geht nicht: Benutzen Sie das Gerät, auf dem
                        Sie ihn eingerichtet haben.
                    </li>
                    <li>
                        Eine Seite fehlt im Menü: Dafür fehlt Ihnen das Recht.
                        Fragen Sie die Administration.
                    </li>
                    <li>
                        Etwas anderes ist falsch: Klicken Sie unten auf «Fehler
                        melden». Schreiben Sie keine Namen hinein.
                    </li>
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
