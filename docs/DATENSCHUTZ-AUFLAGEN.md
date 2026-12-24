# Register der Datenschutz-Auflagen – EduKSX-Shop

Hier stehen die Auflagen aus den Datenschutzprüfungen (anwendbares Recht: IDG (Kanton Zürich)). Das Register gilt ab
Personendaten. Berührt eine Arbeit Personendaten, Anmeldung, Rechte, Protokolle, Exporte, Schnittstellen oder externe Dienste, prüft sie der
Subagent `privacy-reviewer`: zuerst den Plan, dann die Umsetzung. Eine solche Arbeit gilt erst als fertig, wenn ihre
Auflagen hier erfüllt sind. Das Register ist keine Rechtsauskunft und keine Aussage, dass das Projekt
datenschutzkonform ist. Es enthält keine Personendaten.

**Status je Auflage:** Offen, In Arbeit, Im Test, 🟢 Erledigt. Eine Auflage setzt erst die Nachprüfung bzw.
Projektverantwortliche:r auf «Erledigt». Offene Auflagen werden nachgeführt, nie stillschweigend gestrichen.

## Prüfungen

Geprüft hat jeweils der `privacy-reviewer` in eigenem Kontext, nicht die Stelle, die geplant oder umgesetzt hat.

| Prüfung | Datum | Gegenstand (Plan, Issue, PR) | Urteil | Auflagen |
| ------- | ----- | ---------------------------- | ------ | -------- |
| P1 | 2026-12-24 | Plan zu #8 Schritt 6 (Verzeichnis, Auskunft) | unbedenklich mit Auflagen | 1–6 |
| P2 | 2026-12-24 | Umsetzung zu #8 Schritt 6 | nicht freigeben | 7–10 |
| P3 | 2026-12-24 | Nachprüfung der Korrekturen zu P2 | unbedenklich | – |
| P4 | 2026-12-24 | Umsetzung zu #21 (Katalog, Import) | unbedenklich mit Auflagen | 11–13 |
| P5 | 2026-12-24 | Nachprüfung der Korrekturen zu P4 | unbedenklich | – |

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Hosting, Verträge, Sicherungen, Rechtsgrundlagen und Fristen der Schule. Die Schritte 1 bis 5 (Anmeldung,
Konten, Protokolle, Image) hat der `privacy-reviewer` nicht als Ganzes geprüft; das ist nachzuholen. Status: Offen

## Auflagen

| Nr. | Prüfung | Schwere | Kurztext | Fundstelle bzw. Umsetzung | Status |
| --- | ------- | ------- | -------- | ------------------------- | ------ |
| 1 | P1 | blockierend | Auskunft an die Person enthält auch Anmeldungen, die ohne Organisation im Protokoll stehen | `PersonalExport`, `PrivacyTest` | 🟢 Erledigt |
| 2 | P1 | blockierend | Auskunft der Administration ohne Zeitpunkte von Anmeldung und Passkey-Nutzung (PK4) | `PersonalExport::SELF_ONLY` | 🟢 Erledigt |
| 3 | P1 | vor dem Echtbetrieb | Feste Feldliste je Tabelle, Test über alle Tabellen | `PersonalExport::COLUMNS`, `PrivacyTest` | 🟢 Erledigt |
| 4 | P1 | vor dem Echtbetrieb | Entscheid über die Herausgabe gehört ins Protokoll (AS4); Ablauf festlegen | [DATENSCHUTZ.md](DATENSCHUTZ.md) §6 | Offen |
| 5 | P1 | vor dem Echtbetrieb | Weg für Gesuche von Personen, die sich nicht anmelden können | [DATENSCHUTZ.md](DATENSCHUTZ.md) §6 | Offen |
| 6 | P1 | vor dem Echtbetrieb | Rechtsgrundlage je Zweck durch die Schule bestätigen | `App\Data\Purposes` («ZU PRÜFEN») | Offen |
| 7 | P2 | blockierend | Verlauf gab Kennungen der handelnden Person aus | `PersonalExport::CHANGES`, `PrivacyTest` | 🟢 Erledigt |
| 8 | P2 | blockierend | Auskunft der Administration zeigte Schritte der Person beim Einrichten | `PersonalExport::OWN_ACTIONS`, `PrivacyTest` | 🟢 Erledigt |
| 9 | P2 | vor dem Echtbetrieb | Datenschutzerklärung nennt den Inhalt der Auskunft | `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 10 | P2 | vor dem Echtbetrieb | Zu weit gehende Aussagen in ISMS-Nachweis und «Meine Daten» | `docs/NACHWEIS-ISMS.md`, `pages/konto.tsx` | 🟢 Erledigt |
| 11 | P4 | vor dem Echtbetrieb | Historie nannte in den Werten, wer geändert hat; dort liesse sich der Personenbezug nicht entfernen | `ShopTables::AUTHORS`, `CatalogTest` | 🟢 Erledigt |
| 12 | P4 | vor dem Echtbetrieb | Katalog, Import und dessen Historie fehlten im Datenfluss und bei den Fristen | [DATENSCHUTZ.md](DATENSCHUTZ.md) §1, §2 | 🟢 Erledigt |
| 13 | P4 | Hinweis | Suchwörter stehen in der Adresse; ein Reverse Proxy darf sie nicht protokollieren | [DEPLOY.md](DEPLOY.md) | 🟢 Erledigt |

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
