# Übergabe an einen neuen Chat – EduKSX-Shop

Stand: **2026-12-24 (14:00)** – Blueprint 0.16.0 angewendet, Grundgerüst Schritt 1 von 6, noch kein Release; Meilenstein «0.1.0 – Grundgerüst».
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-24, 14:00)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende `KONZEPT-*.md`.

**Stand Code und CI**

- `main`: Blueprint 0.16.0 und Laravel-Grundgerüst Schritt 1 (#8); weiter mit Schritt 2 im Plan.
- Noch kein Release; das nächste nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check`; in der CI der Workflow `ci`. `pruefungen.yml` bleibt nur, bis die Pflichtprüfung «pruefungen»
  im Ruleset entfernt ist («Einstellungen anwenden» fügt nur hinzu); danach die Datei löschen.

**Offene Punkte und ihr Status**

| Punkt                                                                                                   | Status    |
| ------------------------------------------------------------------------------------------------------- | --------- |
| #1 Abgleich mit EduKSX-Architektur 0.4.0: Grundgerüst nach Modulvorlage planen                          | Offen     |
| Steckbrief `docs/PROJEKTSTART.md` mit Grundgerüst bestätigt (24.12.2026)                                | Erledigt  |
| #7 Konzept shop                                                                                         | Offen     |
| #8 Laravel-Grundgerüst, Plan in `docs/plan/PLAN-8-GRUNDGERUEST.md`; Schritt 1 im Test                   | In Arbeit |
| Ruleset: Pflichtprüfung «pruefungen» entfernen, dann `pruefungen.yml` und `test_annotations.py` löschen | Offen     |
| Repository-Einstellungen über «Einstellungen anwenden» und Punkte «von Hand» (24.12.2026)               | Erledigt  |
| #4 Datenschutz: DSFA bzw. Vorabkontrolle klären                                                         | Offen     |
| Umgebungen: Werte für `APP_URL` und `DEPLOY_…`, Secrets und Deploy-Key (erst mit dem ersten Server)     | Offen     |
| Gemeinsame Skills aus Registry: kommen mit dem nächsten Update-PR des Blueprints                        | Offen     |

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version** (aus Chats; je ein Issue mit `triage` im Meilenstein der nächsten Version)

- keine

**Abgelegte Dateien aus Chats:** `docs/plan/PLAN-8-GRUNDGERUEST.md`

**Hinweise für die Arbeit**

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

### Sitzung 2026-12-24 (13:52–) – Blueprint anwenden

- Blueprint 0.16.0 mit dem Steckbrief angewendet, direkt auf `main`.
- Grundgerüst Schritt 1 (#8): Laravel und CI.

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-24 (Kachel): Blueprint 0.16.0 mit dem Steckbrief ohne Pull Request als erster Commit auf `main`.
- Entscheid 2026-12-24 (Kachel): Plan für das Grundgerüst gutgeheissen, #8 zur Umsetzung freigegeben.
- Entscheid 2026-12-24 (Kachel): Steckbrief samt Abschnitt «Grundgerüst» bestätigt.
