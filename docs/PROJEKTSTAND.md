# EduKSX-Shop – Projektstand

> Stand 2026-12-24: Der Blueprint 0.16.0 ist angewendet. Vom Laravel-Grundgerüst (#8) stehen alle sechs Schritte: die
> Anwendung baut, zeigt eine Startseite, liefert Steckbrief und Betriebsstand und wird auf PostgreSQL geprüft; angemeldet wird mit Passkey. Seitenleiste, Pflichtseiten und Administration sind da, und es gibt ein Image für den Betrieb. Der Katalog mit Pflege und Import ist im Test (#21). Budgets (#23), Bestellungen (#24), Freigabe (#25) und Einkauf (#26) ebenso; Lehrmittel (#22) und Löschläufe (#27) fehlen noch.

## Umgesetzt

| Bereich                                                                          | Status   | Seit Version |
| -------------------------------------------------------------------------------- | -------- | ------------ |
| Blueprint 0.16.0 (Abläufe, Vorlagen)                                             | Erledigt | –            |
| Grundgerüst Schritt 1: Laravel und CI (#8)                                       | Erledigt | –            |
| Grundgerüst Schritt 2: Steckbrief, `/health`, API-Gerüst (#8)                    | Erledigt | –            |
| Grundgerüst Schritt 3: Konten, Passkey, Rollen, Trennung der Organisationen (#8) | Erledigt | –            |
| Grundgerüst Schritt 4: Seitenleiste, Pflichtseiten, Sitemap, Administration (#8) | Erledigt | –            |
| Grundgerüst Schritt 5: Image, Compose, `docs/DEPLOY.md` (#8)                     | Erledigt | –            |
| Grundgerüst Schritt 6: Verzeichnis, Auskunft, ISMS-Nachweis (#8)                 | Erledigt | –            |
| Katalog: Artikel, Kategorien, Lieferanten, MWST-Sätze, Import (#21)              | Im Test  | –            |
| Budgets, Schulhäuser, Fachschaften, Klassen, Zuständigkeiten (#23)               | Im Test  | –            |
| Warenkorb, Klassenbestellung, freie Wünsche, «Meine Bestellungen» (#24)          | Im Test  | –            |
| Freigabe in ein oder zwei Stufen, Budgetstand, Freitext entfernen (#25)          | Im Test  | –            |
| Einkauf: Sammelbestellung, Lieferung, Storno, Rechnungsbetrag, Bestellbeleg (#26) | Im Test  | –            |
| API für eigene Bestellungen: lesen, erfassen, `Idempotency-Key` (#32)            | Im Test  | –            |
| API: Katalog, Kategorien, Schulhäuser, Klassen und Budgets lesen (#37)          | Im Test  | –            |
| API: Auskunft über die eigenen Daten (#36)                                       | Im Test  | –            |

## Offen bzw. geplant

- Meilenstein «0.1.0 – Grundgerüst»: Konzept shop und Laravel-Grundgerüst. Status: Offen
- Sammlungen Fehler / Verbesserungen / Funktionen: nur nach Freigabe

## Technik

- PHP 8.5, Laravel 13, Inertia 3, React 19, TypeScript 7, Tailwind 4, `eduksx/core` und `@eduksx/ui`; PostgreSQL 18 überall.
- Anmeldung: `App\Auth\AccountSetups` (Einrichtungslink) und `Auth\Passkeys` aus Core; Trennung der Organisationen über `BelongsToOrganization`, Rechte in `config/access/roles.php`.
- Oberfläche: `resources/js/lib/nav.tsx` ist die einzige Quelle für Seitenleiste, Suche und Sitemap; die Fusszeile kommt aus `App\Support\Footer`.
- Barrierefreiheit: `scripts/barrierefreiheit.mjs` prüft alle Seiten mit axe-core, in der CI als Job «barrierefreiheit».
- Katalog: `App\Catalog\ProductFields` (Regeln für Formular und Import), `App\Catalog\ProductImport` (Vorschau und Übernahme ohne gespeicherte Datei, ein Prüfwert erkennt Änderungen dazwischen); Beträge in Rappen über `App\Support\Decimal`.
- Bestellungen: `App\Orders\Ordering` enthält alle Regeln; jede Änderung sperrt die Zeile und prüft den Zustand. Der Entwurf ist der Warenkorb, höchstens einer je Person.
- Freigabe: `App\Orders\Approvals` (wer was sieht und entscheidet), `App\Orders\BudgetState` (Stand, immer berechnet). Die Zeile des Budgets ist bei jedem Entscheid gesperrt.
- Einkauf: `App\Orders\Purchasing` (Regeln, Zustand aus den Positionen), `App\Orders\PurchasingPdf` mit `App\Support\PdfDocument` (PDF ohne Bibliothek, beim Abruf erzeugt, nie gespeichert).
- API: `routes/api.php` mit der Sitzung der Oberfläche, `App\Api\Idempotency` (Schlüssel, Bestellung und Antwort in einer Transaktion, 24 Stunden), `App\Api\OrderPresenter` (Positivliste der Felder).
- Budgets: `Budget::involves` sperrt Zuständige vom eigenen Budget aus; `User::roleNames` ergänzt `approver` aus `BudgetApprover::current`. Alle Schreibwege verlangen eine frische Bestätigung.
- Betrieb: ein Image, die Rolle steht in `ROLLE` (`docker/entrypoint.sh`); Geheimnisse kommen als Dateien über `…_FILE`.
- Datenschutz: `App\Data\Purposes` (Zweck je Tabelle), `App\Data\PersonalExport` (Auskunft); `PrivacyTest` scheitert bei einer Tabelle ohne Zweck oder ohne Platz in der Auskunft.
- Tests melden sich mit einem Passkey in Software an (`tests/Support/SoftPasskey.php`), ohne Attrappe der Prüfung.
- Prüfen: `composer ci:check` (Formatierung, Typen, OpenAPI mit Spectral, PHPStan Stufe 8, Tests auf PostgreSQL samt Konformitätstest)
