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
| P4 | 2026-12-24 | Umsetzung der Schritte 1 bis 5 zu #8, nachgeholt | unbedenklich mit Auflagen | 11–21 |
| P5 | 2026-12-24 | Nachprüfung der Korrekturen zu P4 | unbedenklich mit Auflagen | 22–27 |
| P6 | 2026-12-24 | Nachprüfung zu P5 | unbedenklich mit Auflagen | 28 |
| P7 | 2026-12-24 | Umsetzung zu #21 (Katalog, Import) | unbedenklich mit Auflagen | 29–31 |
| P8 | 2026-12-24 | Nachprüfung der Korrekturen zu P7 | unbedenklich | – |
| P9 | 2026-12-24 | Nachprüfung der Auflagen 22, 23, 24 und 28 | unbedenklich mit Auflagen | 32 |
| P10 | 2026-12-24 | Nachprüfung der Auflagen 22 und 32, Hinweise danach umgesetzt | unbedenklich mit Auflagen | – |
| P11 | 2026-12-24 | Umsetzung zu #23 (Budgets, Zuständigkeiten) | nicht freigeben | 33–37 |
| P12 | 2026-12-24 | Nachprüfung der Korrekturen zu P11 | unbedenklich mit Auflagen | 38 |
| P13 | 2026-12-24 | Umsetzung zu #24 (Warenkorb, Klassenbestellung, freie Wünsche) | unbedenklich mit Auflagen | 39–42 |
| P14 | 2026-12-24 | Umsetzung zu #25 (Freigabe, Budgetstand, Text entfernen); Nachprüfung der Auflagen 38, 39, 40 und 42 | unbedenklich mit Auflagen | 43–48 |
| P15 | 2026-12-25 | Umsetzung zu #26 (Einkauf, Lieferung, Rechnungsbetrag, Bestellbeleg); Nachprüfung der Auflagen 43, 44, 45, 47 und 48 | unbedenklich mit Auflagen | 49–55 |
| P16 | 2026-12-25 | Umsetzung zu #32 (API für eigene Bestellungen); Nachprüfung der Auflagen 49 bis 53 | unbedenklich mit Auflagen | 56–63 |
| P17 | 2026-12-25 | Umsetzung zu #37 (Katalog und Auswahl über die API); Nachprüfung der Auflagen 56 und 58 bis 61 | unbedenklich mit Auflagen | 64–65 |
| P18 | 2026-12-25 | Umsetzung zu #36 (Auskunft über die API); Nachprüfung der Auflagen 64 und 65 | unbedenklich mit Auflagen | 66–67 |

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Hosting, Verträge, Sicherungen, Rechtsgrundlagen und Fristen der Schule. Die Prüfungen lesen den
Code; den Netzverkehr der API-Beschreibung (Scalar) hat keine geprüft.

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
| 11 | P4 | vor dem Echtbetrieb | Sicherung der Datenbank konnte beim Aktualisieren in das Image gelangen | `.dockerignore`, `docs/DEPLOY.md` (Sicherung verschlüsselt, ausserhalb des Quellcodes) | 🟢 Erledigt |
| 12 | P4 | vor dem Echtbetrieb | Passkey entfernen liess Sitzungen auf dem verlorenen Gerät offen | `AccountController::destroy`, `AccountTest` | 🟢 Erledigt |
| 13 | P4 | vor dem Echtbetrieb | `shop:konto-anlegen` umging nach dem Zurücksetzen den zweiten Nachweis (PP6) | `CreateAccount`, `SetupTest` | 🟢 Erledigt |
| 14 | P4 | vor dem Echtbetrieb | Hinweis fehlte, dass E-Mail und synchronisierte Passkeys beim Anbieter des Geräts liegen können (PK3, PP12) | `pages/info/{datenschutz,hilfe}.tsx` | 🟢 Erledigt |
| 15 | P4 | vor dem Echtbetrieb | Abgelaufene Sitzungen und Zähler mit IP-Bezug blieben liegen | `App\Support\ExpiredRows`, stündlich, `PrivacyTest` | 🟢 Erledigt |
| 16 | P4 | Hinweis | Sitzungsdauer im Image 120 statt 720 Minuten | `config/session.php` | 🟢 Erledigt |
| 17 | P4 | Hinweis | Offener Einrichtungslink galt nach Sperren und Freigeben wieder | `AccountsController::lock`, `SetupTest` | 🟢 Erledigt |
| 18 | P4 | Hinweis | Reverse Proxy muss `X-Forwarded-For` selbst setzen | `docs/DEPLOY.md` | 🟢 Erledigt |
| 19 | P4 | Hinweis | Datenschutzerklärung nannte nicht alle protokollierten Ereignisse und deren Frist | `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 20 | P4 | Hinweis | Nicht alle Protokollkanäle maskierten Personendaten | `config/logging.php`, `ConformanceTest` | 🟢 Erledigt |
| 21 | P4 | Hinweis | CSP erzwingt nicht, dass nichts von fremden Servern geladen wird (`default-src`, `script-src`, `connect-src`) | Kopfzeilen setzt `eduksx/core`; dort zu klären | Offen |
| 22 | P5 | vor dem Echtbetrieb | Sichern und Zurückspielen ohne Fehlerprüfung, Löschbefehl und Probe vor dem Ersetzen | `docs/DEPLOY.md` | 🟢 Erledigt |
| 23 | P5 | Hinweis | Aktivierungslink erlaubte nach gesetztem Passwort, dieses ohne zweiten Nachweis zu ersetzen | `AccountSetups::current`, `SetupTest` | 🟢 Erledigt |
| 24 | P5 | Hinweis | Aufzeichnungen der Entwicklungswerkzeuge konnten beim Bau aus einem Entwicklungsordner in das Image gelangen | `.dockerignore` | 🟢 Erledigt |
| 25 | P5 | Hinweis | Host und Port aus Proxy-Kopfzeilen nicht übernehmen, Zähler der Anmeldung pseudonym | `bootstrap/app.php`, `AppServiceProvider` | 🟢 Erledigt |
| 26 | P5 | Hinweis | Texte: Sicherungen, Protokolle des Servers, Sitzungen und Passwortmanager nennen | `pages/info/{datenschutz,hilfe}.tsx` | 🟢 Erledigt |
| 27 | P5 | Hinweis | Fällt ein Protokollkanal aus, schreibt Laravel ohne Maskierung nach `laravel.log` | `emergency` in `config/logging.php` kennt keinen `tap`; mit `eduksx/core` zu klären | Offen |
| 28 | P6 | Hinweis | Protokolle der Container wuchsen unbegrenzt | `docker/compose.yaml` (`logging`) | 🟢 Erledigt |
| 29 | P7 | vor dem Echtbetrieb | Historie nannte in den Werten, wer geändert hat; dort liesse sich der Personenbezug nicht entfernen | `ShopTables::AUTHORS`, `CatalogTest` | 🟢 Erledigt |
| 30 | P7 | vor dem Echtbetrieb | Katalog, Import und dessen Historie fehlten im Datenfluss und bei den Fristen | [DATENSCHUTZ.md](DATENSCHUTZ.md) §1, §2 | 🟢 Erledigt |
| 31 | P7 | Hinweis | Suchwörter stehen in der Adresse; ein Reverse Proxy darf sie nicht protokollieren | [DEPLOY.md](DEPLOY.md) | 🟢 Erledigt |
| 32 | P9 | vor dem Echtbetrieb | Zurückspielen belebt alte Sitzungen, Einrichtungslinks und entfernte Passkeys wieder | `docs/DEPLOY.md` (leeren, Konten vor dem Tausch vergleichen, Passkeys und Codes entziehen) | 🟢 Erledigt |
| 33 | P11 | blockierend | Mit gross geschriebener Kennung konnte sich jemand selbst einem Budget zuordnen | `BudgetApproversController::store`, `BudgetTest` | 🟢 Erledigt |
| 34 | P11 | vor dem Echtbetrieb | Datenschutzerklärung nannte die Ereignisse zu Budgets und deren Urheber nicht | `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 35 | P11 | vor dem Echtbetrieb | Zuständigkeiten, Budgets und wer sie geändert hat nach Frist löschen; Frist für Schulhäuser und Klassen bestätigen | folgt mit #27, Fristen in [DATENSCHUTZ.md](DATENSCHUTZ.md) §2 | Offen |
| 36 | P11 | Hinweis | Zuständigkeit gibt ein Recht, stand aber nur 1 Jahr im Protokoll | `config/eduksx.php`, Kategorie `roles` (5 Jahre), `BudgetTest` | 🟢 Erledigt |
| 37 | P11 | Hinweis | Zuständigkeit ohne Ende war möglich, SH7 verlangt eines | Ende ist Pflicht, auch in der Datenbank | 🟢 Erledigt |
| 38 | P12 | Hinweis | Fristen für Budgets und deren Protokolleinträge fehlten in Text und Tabelle; Liste statt Kennung führte zu einem Fehler 500 | [DATENSCHUTZ.md](DATENSCHUTZ.md) §2, `pages/info/datenschutz.tsx`, `BudgetTest` | 🟢 Erledigt |
| 39 | P13 | vor dem Echtbetrieb | Historie zeigte auch nach dem Leeren, wer was in den Warenkorb gelegt hatte | `RecordsSubmittedChanges`, `OrderTest` | 🟢 Erledigt |
| 40 | P13 | vor dem Echtbetrieb | Freitext einer Bestellung lässt sich noch nicht leeren (`order_texts.erase`) | `Ordering::eraseText`, `ApprovalTest` | 🟢 Erledigt |
| 41 | P13 | vor dem Echtbetrieb | Fristen für Bestellungen unvollständig; Löschen und Entfernen des Personenbezugs bauen, auch `actor_id` der Historie | Fristen in [DATENSCHUTZ.md](DATENSCHUTZ.md) §2 ergänzt; Löschen folgt mit #27 | Offen |
| 42 | P13 | Hinweis | Texte: Empfänger der Namen der Freigebenden, Hinweis am Feld «Artikel», Zeitpunkt des Löschens | `Purposes`, `einkauf/wunsch.tsx`, `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 43 | P14 | vor dem Echtbetrieb | Zuständige sahen Bestellungen, zu denen erst der Einkauf zurückgefragt hatte oder deren Budget eben gewechselt wurde | `Approvals::visibleTo`, `ApprovalTest` | 🟢 Erledigt |
| 44 | P14 | Hinweis | «Text entfernen» erreicht Kopien aus «Nochmals bestellen» nicht | Hinweis im Dialog `freigaben/liste.tsx` | 🟢 Erledigt |
| 45 | P14 | Hinweis | Zuständige konnten Gründe zur eigenen Bestellung entfernen | `Ordering::eraseText`, `ApprovalTest` | 🟢 Erledigt |
| 46 | P14 | Hinweis | Verfügbarer Betrag eines Budgets lässt sich beim Bestellen herausfinden | Restrisiko im [Konzept](KONZEPT-SHOP.md) Kapitel 4 | Offen |
| 47 | P14 | Hinweis | Liste statt Betrag bei der Grenze führte zu einem Fehler 500 | `SystemController`, `ApprovalTest` | 🟢 Erledigt |
| 48 | P14 | Hinweis | Auskunft ohne Runde und Wartezeit; Fristen für entfernte Texte und Grenze fehlten im Text | `PersonalExport`, `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 49 | P15 | vor dem Echtbetrieb | Einkauf sah den Namen der bestellenden Person nach dem Rechnungsbetrag weiter unter «Lieferungen» und bei ganz stornierten Positionen | `PurchaseOrdersController::show`, `PurchasingTest` | 🟢 Erledigt |
| 50 | P15 | vor dem Echtbetrieb | Frist für stornierte Bestellungen wich vom Konzept ab oder fehlte | `Purposes`, [DATENSCHUTZ.md](DATENSCHUTZ.md) §2, `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 51 | P15 | Hinweis | Texte: Inhalt der Auskunft, Administration mit Rechten des Einkaufs | `Purposes`, `pages/info/datenschutz.tsx` | 🟢 Erledigt |
| 52 | P15 | Hinweis | Dialoge nannten nicht, wer den Grund eines Stornos liest und dass er sich entfernen lässt | `cancel-dialog.tsx`, `freigaben/liste.tsx` | 🟢 Erledigt |
| 53 | P15 | Hinweis | Gross geschriebene oder unbekannte Kennungen führten im Einkauf zu einem Fehler 500 | `Purchasing`, `PurchasingTest` | 🟢 Erledigt |
| 54 | P15 | Hinweis | Wer beim Lieferanten bestellt und eine Rechnung berichtigt hat, darf nach der nächsten Berichtigung durch jemand anderen wieder eine Lieferung erfassen | Restrisiko, `Purchasing::receive` | Offen |
| 55 | P15 | Hinweis | Nach einem Wechsel des Budgets sehen dessen Zuständige eine zurückgegebene Bestellung vor dem Einreichen, wenn die rückfragende Person auch diesem Budget zugeordnet ist oder war (Restfall zu 43) | Restrisiko, `Approvals::visibleTo` | Offen |
| 56 | P16 | vor dem Echtbetrieb | API nannte den Zeitpunkt eines Entscheids auf die Sekunde, die Oberfläche nur den Tag | `OrderPresenter` (`decided_on`), `OrderApiTest` | 🟢 Erledigt |
| 57 | P16 | vor dem Echtbetrieb | API nutzt die Sitzung der Oberfläche; der API-Standard sieht Cookies für die API nicht vor | befristet, bis EduKSX-Ident steht; Entscheid in EduKSX-Architektur, [Konzept](KONZEPT-SHOP.md) Kapitel 9 | Offen |
| 58 | P16 | Hinweis | Fehler 404 der API nannte einen internen Klassennamen | `MyOrdersController::show`, `OrderApiTest` | 🟢 Erledigt |
| 59 | P16 | Hinweis | Selbst gebauter Cursor führte zu einem Fehler 500, Kennungen gelangten ins Protokoll | `MyOrdersController::index`, `OrderApiTest`; Ursache in `eduksx/core` | 🟢 Erledigt |
| 60 | P16 | Hinweis | Am Prüfwert der Anfrage liess sich ein vermuteter Text nach dem Entfernen bestätigen | `Idempotency::fingerprint` mit Schlüssel | 🟢 Erledigt |
| 61 | P16 | Hinweis | Texte: Frist beim `Idempotency-Key`, Kommentar zu CORS | `pages/info/entwickler.tsx`, `PrepareApiRequest` | 🟢 Erledigt |
| 62 | P16 | Hinweis | Abmeldung über EduKSX-Ident muss auch Sitzungen der API beenden | mit der Anbindung an Ident (`bootstrap/app.php`) | Offen |
| 63 | P16 | Hinweis | Auskunft über die API vor dem ersten produktiven Release | `Api\DataExportController`, `PrivacyTest` (#36) | Im Test |
| 64 | P17 | Hinweis | Fehler 4xx der API gelangten mit Eingaben aus der Adresse ins Anwendungsprotokoll | `bootstrap/app.php` (`dontReportWhen`), `CatalogApiTest`; Ursache in `eduksx/core` | 🟢 Erledigt |
| 65 | P17 | Hinweis | Suche mit ungültigem UTF-8 lieferte die ganze Liste statt eines Fehlers | `Api\CatalogController`, `CatalogApiTest` | 🟢 Erledigt |
| 66 | P18 | Hinweis | Ein Link auf einer fremden Seite löste nach einer frischen Bestätigung eine Auskunft samt Eintrag im Protokoll aus | `PrepareApiRequest` (`Sec-Fetch-Site`), `PrivacyTest` | Im Test |
| 67 | P18 | Hinweis | Die Antwort ohne frische Bestätigung verlangte einen Code statt des Passkeys | `lang/vendor/eduksx/de/auth.php`, `PrivacyTest` | Im Test |

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
