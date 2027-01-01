# Übergabe an einen neuen Chat – EduKSX-Shop

Stand: **2026-12-24 (22:00)** – Blueprint 0.16.0 angewendet, Grundgerüst Schritte 1 bis 6 umgesetzt, noch kein Release; Meilenstein «0.1.0 – Grundgerüst».
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-24, 22:00)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende `KONZEPT-*.md`.

**Stand Code und CI**

- `main`: Blueprint 0.16.0 und Laravel-Grundgerüst Schritte 1 bis 6 (#8), Konzept shop (#7), Katalog mit Import (#21), Budgets (#23), Warenkorb (#24), Freigabe (#25).
- Noch kein Release; das nächste nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check`; in der CI der Workflow `ci` (Pflichtprüfung im Ruleset).
- Neue Versionen von `eduksx/core` schlägt Dependabot als eigenen Pull Request ohne Wartezeit vor (#45). Vor dem Merge Brüche und
  Migrationen in den Versionshinweisen prüfen. Status: Im Test.
- `eduksx/core` 0.19.0: «Meine Daten» liest das Protokoll mit Zweck und Nummer (`PersonalExport::selfAccess()`). Status: Im Test.

**Offene Punkte und ihr Status**

| Punkt                                                                                                            | Status    |
| ---------------------------------------------------------------------------------------------------------------- | --------- |
| #1 Abgleich mit EduKSX-Architektur 0.4.0: Grundgerüst nach Modulvorlage planen                                   | Offen     |
| Steckbrief `docs/PROJEKTSTART.md` mit Grundgerüst bestätigt (24.12.2026)                                         | Erledigt  |
| #7 Konzept shop `docs/KONZEPT-SHOP.md`: SH1–SH5 entschieden, drei Punkte in EduKSX-Architektur offen (Kapitel 9) | In Arbeit |
| #21 Katalog mit Import: gemergt (#29), Testliste offen                                                           | Im Test   |
| #23 Budgets, Schulhäuser, Zuständigkeiten: gemergt (#31), Testliste offen | Im Test |
| #24 Warenkorb und Klassenbestellung: gemergt (#33), Testliste offen | Im Test |
| #25 Freigabe mit Budgetstand: gemergt (#34), Testliste offen | Im Test |
| #26 Einkauf, Lieferung, Rechnungsbetrag, Bestellbeleg: gemergt (#35), Testliste offen | Im Test |
| #22, #27 Umsetzung des Konzepts shop, je Schritt ein Issue mit `triage`                                      | Offen     |
| #32 API für eigene Bestellungen: gemergt (#38), Testliste offen | Im Test |
| #37 API: Katalog und Auswahllisten: umgesetzt, Pull Request | Im Test |
| #36 API: Auskunft über die eigenen Daten, mit `triage` | Offen |
| #50 Auskunft der Administration mit Zweck und Geschäftsnummer, mit `triage` | Offen |
| #8 Laravel-Grundgerüst, Plan in `docs/plan/PLAN-8-GRUNDGERUEST.md`; Abnahme offen                                | In Arbeit |
| Ruleset: Pflichtprüfung «pruefungen» durch «ci» ersetzt, alten Workflow gelöscht (24.12.2026)                    | Erledigt  |
| Repository-Einstellungen über «Einstellungen anwenden» und Punkte «von Hand» (24.12.2026)                        | Erledigt  |
| Datenschutz-Auflagen 21 (CSP) und 27 (Protokoll-Ausfall): in `eduksx/core` klären | Offen |
| #4 Datenschutz: DSFA bzw. Vorabkontrolle klären                                                                  | Offen     |
| Umgebungen: Werte für `APP_URL` und `DEPLOY_…`, Secrets und Deploy-Key (erst mit dem ersten Server)              | Offen     |
| Gemeinsame Skills aus Registry: kommen mit dem nächsten Update-PR des Blueprints                                 | Offen     |

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version** (aus Chats; je ein Issue mit `triage` im Meilenstein der nächsten Version)

- #36 API: Auskunft über die eigenen Daten

**Abgelegte Dateien aus Chats:** `docs/plan/PLAN-8-GRUNDGERUEST.md`

**Hinweise für die Arbeit**

- Ändert ein Recht, `php artisan eduksx:rollen-rechte` ausführen. Neue Tabellen mit `organization_id` erhalten `BelongsToOrganization` und einen Eintrag in `App\Data\ShopTables`.
- Neue Tabelle: Zweck in `App\Data\Purposes`, Felder in `App\Data\PersonalExport`, dann `php artisan shop:datenschutz-verzeichnis`; sonst scheitert `PrivacyTest`. Was die Administration nicht sehen darf, gehört in `SELF_ONLY`.
- Neue Seite: Eintrag in `resources/js/lib/nav.tsx` (Menü, `INFO_PAGES` oder `HIDDEN_PAGES`), sonst scheitert `SitemapTest`. Ändert eine Funktion die Bearbeitung von Personendaten, im selben Pull Request `pages/info/datenschutz.tsx` anpassen; bei jedem Release `lib/release-notes.ts` ergänzen.
- Rolle `finance`: Konto vorerst mit `shop:konto-anlegen … --rolle=finance`; `approver` wird nie vergeben. Rechte, die `reader` nicht hat, brauchen `scope_action` `admin` (Konformitätstest, RO1).
- Bestellungen ändern nur über `App\Orders\Ordering`. Positionen einer Bestellung gibt es im Einkauf ohne Name, Klasse und Begründung.
- Freigaben nur über `App\Orders\Approvals`: Wer an der Reihe ist, sagt `nextApprovers`; Freigaben zählen nur in der Runde (`orders.round`) der Bestellung. Zuerst das Budget sperren, dann die Bestellung. 
- Einkauf nur über `App\Orders\Purchasing`: Der Zustand folgt aus den Positionen (`refreshStatus`), nie von Hand setzen. Jede Position wird höchstens einmal bestellt; Storno gilt für alles noch nicht Gelieferte. Reserviert ist der Preis des Lieferanten, verbraucht der Rechnungsbetrag.
- API: Beschreibung zuerst in `openapi/shop-v1.json`, dann `routes/api.php`; Felder nur über einen Presenter in `App\Api`, was etwas anlegt läuft über `App\Api\Idempotency`. Listen laufen über `ApiController::page` und `filters`. Rahmen und Schutz vor fremden Seiten: `PrepareApiRequest`. Auswahl und Regeln teilen Oberfläche und API in `App\Orders\OrderRules`.
- PDF: `App\Support\PdfDocument` (Text und Tabellen, ohne Bibliothek), Inhalte in `App\Orders\PurchasingPdf`; nie Namen im PDF für den Lieferanten.
- Formulare: `components/form-dialog.tsx` schickt `lock_version` mit; Meldungen der Regeln stehen in `lang/de/validation.php` (neue Regel: Text ergänzen).
- Image bauen und starten: `docs/DEPLOY.md`. Die Container führen kein Zugriffsprotokoll, weil Einrichtungslinks in der Adresse stehen.
- Bilder der Hilfe: `scripts/hilfe-bilder.mjs`, nur mit erfundenen Konten.
- Passkeys gelten nur für die Adresse aus `APP_URL`; lokal `http://localhost:8000`, nicht `127.0.0.1`.
- Vorgaben: EduKSX-Architektur (`KONZEPT-MODULVORLAGE.md`, `KONZEPT-STACK.md`, `KONZEPT-ROLLEN.md`).
- Der frühere Prototyp liegt im Repository `edu-shop`; nichts daraus ist übernommen.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-24 (21:42–) – Konzept shop

- Entwurf `docs/KONZEPT-SHOP.md` (#7): Ablauf, Freigaben, Budget, Rollen, Datenmodell, Fristen, Schritte der Umsetzung.
- SH1 bis SH5 entschieden, Issues #21 bis #27 angelegt.
- #21 und #23 freigegeben (Kachel, 24.12.2026); #21 Katalog mit Import und #23 Budgets umgesetzt.
- #24 Warenkorb, #25 Freigabe und #26 Einkauf umgesetzt (25.12.2026).
- Offen: Entscheide in EduKSX-Architektur zu Lehrmitteln (#22) und Historie (#27).

### Sitzung 2026-12-24 (13:52–) – Blueprint anwenden

- Blueprint 0.16.0 mit dem Steckbrief angewendet, direkt auf `main`.
- Grundgerüst Schritt 1 (#8): Laravel und CI.
- Grundgerüst Schritt 2 (#8): Steckbrief, `/health`, API-Gerüst, Konformitätstest.
- Grundgerüst Schritt 3 (#8): Konten, Anmeldung mit Passkey, Rollen, Trennung der Organisationen.
- Grundgerüst Schritt 4 (#8): Seitenleiste, Pflichtseiten, Sitemap, Administration, Prüfung der Barrierefreiheit.
- Grundgerüst Schritt 5 (#8): Image, Compose-Dateien, Anleitung für den Betrieb.

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-24 (Kachel): Blueprint 0.16.0 mit dem Steckbrief ohne Pull Request als erster Commit auf `main`.
- Entscheid 2026-12-24 (Kachel): Plan für das Grundgerüst gutgeheissen, #8 zur Umsetzung freigegeben.
- Entscheid 2026-12-24 (Kachel): Steckbrief samt Abschnitt «Grundgerüst» bestätigt.
- Entscheid 2026-12-24 (Kachel): Shop-Konzept übernommen, mit Lehrmitteln von Anfang an (SH1–SH5 in `docs/KONZEPT-SHOP.md`).
- Entscheid 2026-12-24 (Kachel): Schutzbedarf überall «vertraulich» statt «intern», wegen der Passwort-Hashes und Codes.
