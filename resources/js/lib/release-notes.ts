/** «Das ist neu» in Einfacher Sprache (KONZEPT-MODULVORLAGE W1), neueste Version zuerst. Ergänzen bei jedem Release. */
export type ReleaseNote = { version: string; title: string; points: string[] };

export const RELEASE_NOTES: ReleaseNote[] = [
    {
        version: '0.1.0',
        title: 'Der Shop entsteht',
        points: [
            'Diese Version ist noch in Arbeit. Bestellungen kann noch niemand freigeben.',
            'Im Katalog suchen Sie Hard- und Software mit Preisen.',
            'Sie legen Artikel in den Warenkorb und reichen eine Bestellung ein, auch für eine ganze Klasse.',
            'Fehlt ein Artikel, schreiben Sie einen freien Wunsch.',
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
