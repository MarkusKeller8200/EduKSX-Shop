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
    ['katalog', 'Katalog'],
    ['bestellen', 'Bestellen'],
    ['freigeben', 'Freigeben'],
    ['einkauf', 'Einkauf'],
    ['budgets', 'Budgets'],
    ['verloren', 'Gerät verloren'],
    ['administration', 'Administration'],
    ['probleme', 'Wenn etwas nicht klappt'],
] as const;

/** Hilfe in Einfacher Sprache, nach Aufgabe und Rolle gegliedert (W5). */
export default function HelpPage() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="So arbeiten Sie mit EduKSX-Shop. Die Bilder zeigen erfundene Personen."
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
            <InfoSection id="katalog" title="Katalog">
                <p>
                    Im <a href="/katalog">Katalog</a> sehen Sie, was Ihre Schule
                    beschafft. Alle Preise sind inkl. MWST.
                </p>
                <ol>
                    <li>Schreiben Sie ein Wort ins Feld «Suche».</li>
                    <li>Klicken Sie auf «Suchen».</li>
                    <li>
                        Wählen Sie bei Bedarf eine Kategorie, eine Art oder
                        einen Lieferanten.
                    </li>
                </ol>
            </InfoSection>
            <InfoSection id="bestellen" title="Bestellen">
                <ol>
                    <li>
                        Klicken Sie im <a href="/katalog">Katalog</a> auf «In
                        den Warenkorb».
                    </li>
                    <li>
                        Öffnen Sie den <a href="/warenkorb">Warenkorb</a>. Fehlt
                        ein Artikel, klicken Sie auf «Freier Wunsch».
                    </li>
                    <li>
                        Für eine Klasse: Wählen Sie die Klasse und die Anzahl
                        Kinder. Klicken Sie auf «Mengen rechnen». Wählen Sie
                        dann beim Artikel «Ändern» und «Je Kind rechnen».
                    </li>
                    <li>
                        Wählen Sie Budget und Lieferort. Schreiben Sie, wofür
                        Sie es brauchen.
                    </li>
                    <li>Klicken Sie auf «Einreichen».</li>
                </ol>
                <p>
                    Schreiben Sie keine Namen von Kindern und nichts über ihre
                    Gesundheit oder ihren Förderbedarf.
                </p>
                <p>
                    Unter <a href="/bestellungen">Meine Bestellungen</a> sehen
                    Sie den Stand. «Rückfrage» heisst: Passen Sie die Bestellung
                    an und reichen Sie sie nochmals ein. Sie können eine
                    Bestellung auch zurückziehen oder nochmals bestellen.
                    Freigegebene Bestellungen lassen sich nicht mehr
                    zurückziehen.{' '}
                </p>{' '}
                <p>
                    {' '}
                    Ist die Ware da? Öffnen Sie die Bestellung und klicken Sie
                    auf «Lieferung bestätigen». Fehlt noch etwas, tragen Sie nur
                    ein, was da ist.{' '}
                </p>
            </InfoSection>
            <InfoSection id="freigeben" title="Freigeben">
                <p>
                    Dieser Teil ist für Personen, die für ein Budget zuständig
                    sind.
                </p>
                <ol>
                    <li>
                        Öffnen Sie <a href="/freigaben">Freigaben</a>. «Wartet
                        auf Sie» heisst: Sie sind an der Reihe.
                    </li>
                    <li>
                        Öffnen Sie eine Bestellung. Sie sehen Artikel,
                        Begründung und wie viel im Budget noch verfügbar ist.
                    </li>
                    <li>
                        Klicken Sie auf «Freigeben», «Rückfrage stellen» oder
                        «Ablehnen». Ihren Grund liest auch, wer bestellt hat.
                    </li>
                </ol>
                <p>
                    Ab einem Betrag, den die Schule festlegt, entscheiden zwei
                    Personen. Das gilt auch, wenn das Budget nicht reicht. Dann
                    braucht jede Freigabe einen Grund. Ihre eigene Bestellung
                    gibt immer jemand anderes frei.
                </p>
                <p>
                    Manchmal müssen Sie nochmals mit dem Passkey bestätigen.
                    Danach geben Sie Ihren Entscheid nochmals ein.
                </p>
                <p>
                    Steht in einem Text etwas über ein Kind oder über die
                    Gesundheit? Klicken Sie unter «Freigaben» auf «Text
                    entfernen» und geben Sie die Bestellnummer ein.
                </p>
            </InfoSection>
            <InfoSection id="einkauf" title="Einkauf">
                <p>
                    Dieser Teil ist für Personen, die beim Lieferanten bestellen
                    und den Katalog pflegen. Das sind die Rollen Bearbeiten und
                    Administration.{' '}
                </p>
                <p> So bestellen Sie beim Lieferanten: </p>
                <ol>
                    <li>
                        {' '}
                        Öffnen Sie <a href="/einkauf/bestellungen">Bestellen</a>
                        . Wählen Sie einen Lieferanten und klicken Sie auf
                        «Positionen wählen».{' '}
                    </li>
                    <li>
                        {' '}
                        Prüfen Sie die Preise. Wird eine Bestellung viel teurer
                        als freigegeben, geben Sie sie mit dem neuen Preis
                        nochmals zur Freigabe.{' '}
                    </li>
                    <li>
                        {' '}
                        Klicken Sie auf «Bestellung erfassen». Bestellen Sie im
                        Webshop des Lieferanten oder schicken Sie ihm das PDF.
                        Der Shop verschickt nichts selbst.{' '}
                    </li>
                    <li>
                        {' '}
                        Ist die Ware da, klicken Sie auf «Lieferung erfassen».
                        Kommt ein Teil nicht mehr, klicken Sie auf
                        «Stornieren».{' '}
                    </li>
                    <li>
                        {' '}
                        Tragen Sie zuletzt den Rechnungsbetrag ein. Damit ist
                        die Bestellung abgeschlossen.{' '}
                    </li>
                </ol>
                <p>
                    {' '}
                    Den Rechnungsbetrag erfasst nie, wer die Bestellung
                    eingereicht oder freigegeben hat. Haben Sie beim Lieferanten
                    bestellt, erfassen Sie höchstens eines: Lieferung oder
                    Rechnungsbetrag. Das andere macht eine andere Person.{' '}
                </p>
                <p> So pflegen Sie den Katalog: </p>
                <ul>
                    <li>
                        <a href="/einkauf/wuensche">Freie Wünsche</a>: Artikel
                        und Preis ergänzen, dann zur Freigabe weitergeben. Ist
                        etwas unklar, stellen Sie eine Rückfrage.
                    </li>
                    <li>
                        <a href="/einkauf/artikel">Artikel</a>: anlegen und
                        ändern. Entfernen Sie den Haken bei «Aktiv», dann
                        verschwindet der Artikel aus dem Katalog.
                    </li>
                    <li>
                        <a href="/einkauf/kategorien">Kategorien</a> und{' '}
                        <a href="/einkauf/lieferanten">Lieferanten</a>: Jeder
                        Artikel braucht beides.
                    </li>
                    <li>
                        <a href="/einkauf/mwst">MWST-Sätze</a>: Ändert der Bund
                        einen Satz, legen Sie einen neuen mit Datum an.
                    </li>
                    <li>
                        <a href="/einkauf/import">Import</a>: viele Artikel aus
                        einer CSV- oder Excel-Datei übernehmen. Sie sehen
                        zuerst, was neu, geändert oder fehlerhaft ist. Erst mit
                        «übernehmen» wird gespeichert.
                    </li>
                </ul>
                <p>
                    Schreiben Sie keine Namen von Personen in den Katalog. Bei
                    der E-Mail eines Lieferanten gehört die allgemeine Adresse
                    der Firma hinein.
                </p>
            </InfoSection>
            <InfoSection id="budgets" title="Budgets">
                <p>
                    Dieser Teil ist für Personen mit der Rolle Finanzen. Sind
                    Sie für ein Budget zuständig, sehen Sie unter{' '}
                    <a href="/budgets">Budgets</a> nur Ihre eigenen.
                </p>
                <ol>
                    <li>
                        Legen Sie unter «Schulhäuser und Klassen» die
                        Schulhäuser und Fachschaften an.
                    </li>
                    <li>
                        Klicken Sie unter «Budgets» auf «Budget anlegen». Wählen
                        Sie Schulhaus oder Fachschaft, Kredit und Periode.
                    </li>
                    <li>
                        Ordnen Sie mindestens zwei Personen zu. Sonst warnt der
                        Shop, weil niemand die eigene Bestellung freigibt.
                    </li>
                </ol>
                <p>
                    «Beantragt» wartet noch auf eine Freigabe. «Reserviert» ist
                    freigegeben. «Verbraucht» sind die Beträge der Rechnungen.
                    «Verfügbar» ist der Rest.{' '}
                </p>{' '}
                <p>
                    {' '}
                    Ist eine Bestellung abgeschlossen, finden Sie unter{' '}
                    <a href="/budgets/belege">Bestellbelege</a> ein PDF. Legen
                    Sie es zur Rechnung und klicken Sie auf «Ist abgelegt».
                    Danach ändert niemand mehr den Rechnungsbetrag.{' '}
                </p>
                <p>
                    Sich selbst können Sie nicht zuordnen. Sind Sie für ein
                    Budget zuständig, ändert jemand anderes dessen Kredit.
                </p>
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
                        <a href="/admin/system">System</a>: Version ansehen, das
                        Impressum ausfüllen und die Grenzen für Freigabe und
                        Einkauf festlegen.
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
