import InfoLayout, { InfoSection } from '@/layouts/info-layout';

/** Nutzungsbedingungen und Lizenzen (W7, W10). */
export default function LegalPage() {
    return (
        <InfoLayout
            title="Rechtliches"
            lead="Nutzung, Lizenz der Software und Lizenz der Daten."
        >
            <InfoSection id="nutzung" title="Nutzung">
                <ul>
                    <li>
                        EduKSX-Shop ist für die Mitarbeitenden der Schule. Das
                        Konto gilt nur für Sie selbst.
                    </li>
                    <li>
                        Richten Sie Passkeys nur auf Geräten ein, die nur Sie
                        entsperren können. Entfernen Sie den Passkey eines
                        verlorenen Geräts sofort unter{' '}
                        <a href="/konto">Mein Konto</a>.
                    </li>
                    <li>Die Software gibt es ohne Gewähr.</li>
                </ul>
            </InfoSection>
            <InfoSection id="software" title="Software">
                <p>
                    EduKSX-Shop ist freie Software unter der GNU Affero General
                    Public License, Version 3 oder neuer (AGPL-3.0). Der
                    Quellcode ist in der Fusszeile verlinkt. Bausteine anderer
                    und ihre Lizenzen stehen im{' '}
                    <a
                        href="https://github.com/MarkusKeller8200/EduKSX-Shop/blob/main/docs/LIZENZEN.md"
                        target="_blank"
                        rel="noreferrer"
                    >
                        Lizenzverzeichnis
                    </a>
                    .
                </p>
            </InfoSection>
            <InfoSection id="daten" title="Daten">
                <p>
                    Die Daten in EduKSX-Shop sind Personendaten. Sie sind nicht
                    zur Weiternutzung freigegeben, auch nicht in Teilen oder
                    ohne Namen.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
