import InfoLayout, { InfoSection } from '@/layouts/info-layout';

/** KI-Hinweise (W4): Was darf in einen KI-Dienst, was nicht. */
export default function AiPage() {
    return (
        <InfoLayout
            title="KI-Hinweise"
            lead="EduKSX-Shop selbst arbeitet ohne künstliche Intelligenz und sendet nichts an KI-Dienste."
        >
            <InfoSection id="nicht" title="Nicht in einen KI-Dienst geben">
                <ul>
                    <li>Namen und E-Mail-Adressen</li>
                    <li>
                        Einrichtungslinks, Wiederherstellungscodes und
                        Passwörter
                    </li>
                    <li>Bildschirmfotos mit echten Angaben</li>
                </ul>
                <p>
                    Ein öffentlicher KI-Dienst kann solche Angaben speichern und
                    weiterverwenden.
                </p>
            </InfoSection>
            <InfoSection id="ja" title="Das geht gut">
                <ul>
                    <li>allgemeine Fragen, z. B. «Was ist ein Passkey?»</li>
                    <li>Texte dieser Hilfe erklären oder übersetzen lassen</li>
                    <li>
                        die <a href="/api/docs">API-Beschreibung</a> einem
                        Werkzeug geben, das eine Anbindung schreibt
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="entwicklung" title="KI in der Entwicklung">
                <p>
                    Teile des Programms entstehen mit Hilfe von KI-Werkzeugen
                    und nur mit erfundenen Testdaten. Jede Änderung braucht die
                    Freigabe eines Menschen.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
