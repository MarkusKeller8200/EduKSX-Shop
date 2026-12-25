import InfoLayout, { InfoSection } from '@/layouts/info-layout';
import type { Imprint } from '@/types/shared';

/** Datenschutzerklärung der Instanz (W6). Ändert mit jeder Funktion, die Personendaten anders bearbeitet. */
export default function PrivacyPage({
    imprint,
    activationHours,
    securityLogDays,
    accountLogYears,
}: {
    imprint: Imprint;
    activationHours: number;
    securityLogDays: number;
    accountLogYears: number;
}) {
    return (
        <InfoLayout
            title="Datenschutz"
            lead="Was EduKSX-Shop über Sie speichert, wozu, wie lange und wer es sieht."
        >
            <InfoSection id="stelle" title="Wer ist verantwortlich?">
                <p>
                    {imprint.operator
                        ? `Verantwortlich ist: ${imprint.operator}.`
                        : 'Verantwortlich ist die Schule, die EduKSX-Shop betreibt. Ihre Angaben fehlen noch im Impressum.'}{' '}
                    {imprint.privacy_contact
                        ? `Fragen zum Datenschutz: ${imprint.privacy_contact}`
                        : 'Fragen richten Sie bitte an die Schulverwaltung.'}
                </p>
            </InfoSection>
            <InfoSection id="zweck" title="Wozu?">
                <p>
                    Über EduKSX-Shop bestellen Mitarbeitende Hard- und Software.
                    Im Moment gibt es Konten, die Anmeldung, den Katalog, die
                    Budgets und Bestellungen von der Freigabe bis zum
                    Rechnungsbetrag. Die Daten dienen dazu, dass nur berechtigte
                    Personen hineinkommen, und nicht dazu, Verhalten zu
                    überwachen.
                </p>
            </InfoSection>
            <InfoSection id="daten" title="Welche Daten?">
                <ul>
                    <li>
                        Konto: Name, E-Mail, Rolle, Datum der letzten Anmeldung
                        und ob das Konto gesperrt ist.
                    </li>
                    <li>
                        Passkeys: der öffentliche Schlüssel, Ihre Bezeichnung,
                        das Datum der Einrichtung und der letzten Nutzung.
                        Fingerabdruck, Gesicht und PIN bleiben auf Ihrem Gerät.
                        Zum Passkey speichert Ihr Gerät Ihre E-Mail, damit Sie
                        ihn wiedererkennen.
                    </li>
                    <li>
                        Passwort und Wiederherstellungscodes: nur als Prüfwert,
                        aus dem sich das Original nicht ablesen lässt.
                    </li>
                    <li>
                        Sitzung: IP-Adresse und Angaben zum Browser, solange die
                        Sitzung besteht.
                    </li>
                    <li>
                        Protokolle: Anmeldungen, auch gescheiterte, Abmeldungen,
                        abgelaufene Sitzungen, Bestätigungen, Einrichtungslinks
                        und Änderungen an Passkeys, Codes und Passwort; dazu,
                        wer ein Konto angelegt, gesperrt oder freigegeben hat,
                        wer eine Auskunft erstellt hat, wer eine Bestellung
                        freigegeben, abgelehnt oder zurückgegeben hat, wer einen
                        Text daraus entfernt hat, wer beim Einkauf eine Position
                        storniert, eine neue Freigabe verlangt oder einen
                        Rechnungsbetrag erfasst hat, wer einen Bestellbeleg
                        abgerufen hat, wer eine Grenze für Freigabe oder Einkauf
                        geändert hat, wer ein Budget angelegt oder geändert hat
                        und wer Personen zugeordnet oder eine Zuständigkeit
                        beendet hat.
                    </li>
                    <li>
                        Bestellungen: was Sie bestellen, für welches Budget,
                        wohin und warum. Dazu, wer wann freigegeben, abgelehnt
                        oder zurückgefragt hat und mit welchem Grund, wer beim
                        Lieferanten bestellt hat und wer eine Lieferung
                        bestätigt hat. Von Kindern nur die Klasse und die
                        Anzahl. Der Shop wertet nicht aus, wer wie viel
                        bestellt.
                    </li>
                    <li>
                        Bestellungen über die Schnittstelle: zusätzlich ein
                        Schlüssel und die Antwort darauf, damit bei einer
                        Wiederholung nichts doppelt bestellt wird.
                    </li>
                    <li>
                        Budgets: ob und wie lange Sie für ein Budget zuständig
                        sind, in welcher Stufe, und wer das festgelegt hat.
                        Dazu, wer Budgets, Schulhäuser, Fachschaften und Klassen
                        angelegt oder geändert hat.
                    </li>
                    <li>
                        Katalog: wer Artikel, Kategorien, Lieferanten oder
                        MWST-Sätze angelegt oder geändert hat. Was Sie im
                        Katalog suchen, wertet niemand aus.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="einsicht" title="Wer sieht was?">
                <ul>
                    <li>
                        Ihr eigenes Konto sehen Sie unter{' '}
                        <a href="/konto">Mein Konto</a>.
                    </li>
                    <li>
                        Die Administration Ihrer Schule sieht Name, E-Mail,
                        Rolle und ob ein Passkey besteht. Bezeichnung und
                        Nutzung Ihrer Passkeys sieht sie nicht.
                    </li>
                    <li>
                        Den Warenkorb sehen nur Sie. Eine eingereichte
                        Bestellung sehen auch die Personen, die für das Budget
                        zuständig sind: Ihren Namen, die Artikel, die Klasse und
                        die Begründung. Fragt der Einkauf zurück, sehen sie sie
                        erst wieder nach dem Einreichen. Ziehen Sie sie zurück
                        oder wird sie abgelehnt, sieht sie nur noch, wer etwas
                        dazu entschieden hat.
                    </li>
                    <li>
                        Wer freigibt, sieht auch, wer sonst dazu entschieden
                        hat. Sie selbst sehen den Entscheid und den Grund, nicht
                        den Namen. Die Finanzen sehen Beträge je Budget. Ist
                        eine Bestellung abgeschlossen, rufen sie dazu einen
                        Beleg ab. Er nennt die Artikel und wer freigegeben hat,
                        nicht aber Ihren Namen, die Klasse oder die Begründung.
                        Bestellt für ein Budget nur eine Person, lässt sich
                        daraus auf sie schliessen.
                    </li>
                    <li>
                        Enthält eine Bestellung einen freien Wunsch, sieht der
                        Einkauf die Artikel, die Mengen und den Lieferort, bis
                        er den Wunsch ergänzt hat. Ihren Namen, die Klasse und
                        die Begründung sieht er dabei nicht.{' '}
                    </li>{' '}
                    <li>
                        {' '}
                        Nach der Freigabe sieht der Einkauf Artikel, Mengen,
                        Preise und Lieferort. Ihren Namen sieht er, sobald er
                        bestellt hat, damit er Ihnen die Ware übergeben kann,
                        und nur bis der Rechnungsbetrag erfasst ist. Klasse und
                        Begründung sieht er nie. Die Administration kann auch
                        den Einkauf übernehmen und sieht dann dasselbe.{' '}
                    </li>
                    <li>
                        Beim Bestellen sehen alle mit einem Konto, wer für ein
                        Budget freigibt.
                    </li>
                    <li>
                        Die Finanzen sehen, wer für welches Budget zuständig
                        ist. Zum Zuordnen sehen sie die Namen aller aktiven
                        Konten; die E-Mail nur, wenn zwei Personen gleich
                        heissen.
                    </li>
                    <li>
                        Verlangen Sie bei der Schule Auskunft, kann die
                        Administration dafür eine Datei erstellen. Sie enthält
                        Ihr Konto, Ihre Zuständigkeiten für Budgets, Ihre
                        eingereichten Bestellungen ohne Ihre Texte, Ihre
                        Bestellungen beim Lieferanten, die von Ihnen bestätigten
                        Lieferungen, offene Einrichtungslinks und Einträge aus
                        Verlauf und Protokoll, wenn andere etwas an Ihrem Konto
                        getan haben. Angaben zu Ihren Passkeys und Anmeldungen
                        stehen nicht darin.
                    </li>
                    <li>
                        Wer den Server betreibt, hat technisch Zugang zur
                        Datenbank.
                    </li>
                </ul>
                <p>
                    Der Lieferant erhält vom Einkauf den Namen und die Adresse
                    der Schule, den Lieferort, eine Nummer und die Artikel, aber
                    keine Namen von Personen. EduKSX-Shop verschickt selbst
                    nichts und nutzt keine fremden Dienste.
                </p>
                <p>
                    Manche Geräte und Passwortmanager gleichen Passkeys über das
                    Internet ab, zum Beispiel bei Apple, Google oder Microsoft.
                    Dann liegen Passkey und E-Mail auch in Ihrem Konto bei
                    diesem Anbieter. Möchten Sie das nicht, verwenden Sie einen
                    Sicherheitsschlüssel.
                </p>
            </InfoSection>
            <InfoSection id="dauer" title="Wie lange?">
                <ul>
                    <li>
                        Konto und Passkeys: bis die Schule das Konto löscht. Die
                        Frist nach einem Austritt legt die Schule noch fest.
                    </li>
                    <li>
                        Einrichtungslink: höchstens {activationHours} Stunden.
                    </li>
                    <li>
                        Sitzung: bis Sie sich abmelden, sonst höchstens 13
                        Stunden nach der letzten Nutzung.
                    </li>
                    <li>
                        Protokoll der An- und Abmeldungen, Bestätigungen und
                        Änderungen an Passkeys, Codes, Passwort und Budgets, der
                        Entscheide zu Bestellungen, der Schritte im Einkauf, der
                        abgerufenen Belege, der entfernten Texte und der Grenzen
                        für Freigabe und Einkauf: {securityLogDays} Tage.
                        Einträge zu Änderungen an Konten, zu Einrichtungslinks,
                        zu Zuständigkeiten und zu Auskünften: {accountLogYears}{' '}
                        Jahre.
                    </li>
                    <li>
                        Verlauf der Änderungen an Ihrem Konto: so lange wie das
                        Konto.
                    </li>
                    <li>
                        Bestellungen: Warenkorb und Rückfragen 90 Tage ohne
                        Änderung, zurückgezogene, abgelehnte und stornierte 1
                        Jahr. Ohne Entscheid gelten sie nach 1 Jahr als
                        zurückgezogen. Bei abgeschlossenen fallen alle Namen
                        nach 2 Jahren weg, auch bei Einkauf und Lieferung, der
                        Rest nach 10 Jahren. Das automatische Löschen folgt vor
                        dem Echtbetrieb. Den Warenkorb leeren Sie jederzeit
                        selbst.
                    </li>
                    <li>
                        Schlüssel und Antwort der Schnittstelle: 24 Stunden,
                        gelöscht wird stündlich.
                    </li>
                    <li>
                        Zuständigkeit für ein Budget: 2 Jahre nach ihrem Ende.
                        Das automatische Löschen folgt vor dem Echtbetrieb.
                    </li>
                    <li>
                        Wer ein Budget angelegt oder geändert hat: 2 Jahre nach
                        Ende der Periode. Auch dieses Löschen folgt noch. Bei
                        Schulhäusern, Fachschaften und Klassen: so lange wie der
                        Eintrag.
                    </li>
                    <li>
                        Verlauf des Katalogs: so lange wie der Artikel oder
                        Lieferant.
                    </li>
                    <li>
                        Verschlüsselte Sicherungen: höchstens 30 Tage.
                        Zugriffsprotokolle des Servers: höchstens 14 Tage.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="geraet" title="Was liegt auf meinem Gerät?">
                <p>
                    Ihr Passkey, zwei technisch nötige Cookies für Sitzung und
                    Schutz der Formulare sowie Ihre Wahl zur Darstellung, zum
                    Beispiel hell oder dunkel. EduKSX-Shop misst keine Besuche
                    und lädt nichts von fremden Servern.
                </p>
            </InfoSection>
            <InfoSection id="rechte" title="Ihre Rechte">
                <p>
                    Es gilt das Gesetz über die Information und den Datenschutz
                    des Kantons Zürich (IDG). Ihre Daten laden Sie unter{' '}
                    <a href="/konto">Mein Konto</a> selbst herunter. Auskunft,
                    Berichtigung und Löschung verlangen Sie bei der Schule.
                    Aufsicht hat die Datenschutzbeauftragte des Kantons Zürich.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
