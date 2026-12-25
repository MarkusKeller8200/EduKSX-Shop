/** «Das ist neu» in Einfacher Sprache (KONZEPT-MODULVORLAGE W1), neueste Version zuerst. Ergänzen bei jedem Release. */
export type ReleaseNote = { version: string; title: string; points: string[] };

export const RELEASE_NOTES: ReleaseNote[] = [
    {
        version: '0.1.0',
        title: 'Der Shop entsteht',
        points: [
            'Diese Version ist noch in Arbeit.',
            'Im Katalog suchen Sie Hard- und Software mit Preisen.',
            'Sie legen Artikel in den Warenkorb und reichen eine Bestellung ein, auch für eine ganze Klasse.',
            'Fehlt ein Artikel, schreiben Sie einen freien Wunsch.',
            'Wer für ein Budget zuständig ist, gibt Bestellungen frei, fragt zurück oder lehnt ab. Ab einem Betrag entscheiden zwei Personen.',
            'Bei jedem Budget sehen Finanzen und Zuständige, wie viel noch verfügbar ist.',
            'Der Einkauf bestellt freigegebene Artikel gesammelt beim Lieferanten, auch mit einem PDF. Wird etwas viel teurer, braucht es eine neue Freigabe.',
            'Wer bestellt hat, bestätigt die Lieferung, auch in Teilen.',
            'Nach dem Rechnungsbetrag ist eine Bestellung abgeschlossen. Die Finanzen laden dann den Bestellbeleg.',
            'Der Einkauf pflegt Artikel, Kategorien und Lieferanten, auch aus einer CSV- oder Excel-Datei.',
            'Die Finanzen führen Budgets und legen fest, wer Bestellungen freigibt.',
            'Sie melden sich mit einem Passkey an. Das geht mit Fingerabdruck, Gesicht oder PIN.',
            'Unter «Mein Konto» verwalten Sie Ihre Passkeys, Ihre Codes und Ihr Passwort.',
            'Die Administration sperrt Konten und gibt sie wieder frei.',
            'Links steht das Menü. Unten finden Sie Hilfe, Datenschutz und Impressum.',
            'Oben rechts wählen Sie, ob die Seite hell oder dunkel ist.',
        ],
    },
];
