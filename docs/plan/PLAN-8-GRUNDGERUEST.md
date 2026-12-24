# Plan: Laravel-Grundgerüst (#8)

Stand: 2026-12-24 · Status: **In Arbeit** – #8 ist am 24.12.2026 freigegeben

Grundlagen in EduKSX-Architektur: [KONZEPT-MODULVORLAGE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-MODULVORLAGE.md)
(§4), [KONZEPT-STACK](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-STACK.md),
[KONZEPT-ANMELDUNG](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md) und
[KONZEPT-ROLLEN](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ROLLEN.md). Vorbild für den Aufbau ist
[EduKSX-Time](https://github.com/MarkusKeller8200/EduKSX-Time), das jüngste Modul mit demselben Stack.

## Ziel

Ein Modul, das baut, sich anmelden lässt und alle Prüfungen besteht, aber noch keine Bestellungen kennt. Der Bestellablauf
folgt nach dem Konzept shop (#7).

**Nichtziele:** kein Katalog, keine Bestellungen, keine Freigaben, kein Budget, keine Übernahme von Code oder Daten aus `edu-shop`.

## Entscheide

| Nr. | Frage                 | Vorgabe bzw. Vorschlag                                                                                                 | Verbindlichkeit           | Status    |
| --- | --------------------- | ---------------------------------------------------------------------------------------------------------------------- | ------------------------- | --------- |
| G1  | Versionen             | PHP 8.5, Laravel 13, Node 26, PostgreSQL 18, aktuelle Major von React, Inertia, TypeScript und Tailwind                | BESCHLOSSEN (Stack ST2)   | In Arbeit |
| G2  | Datenbank             | PostgreSQL in Entwicklung, Test, CI und Betrieb, weil der Shop Personendaten bearbeitet                                | BESCHLOSSEN (Stack ST6/7) | In Arbeit |
| G3  | Anmeldung             | lokales Login mit Passkey-Pflicht für Erwachsene; Entra ID der Schule vor dem Echtbetrieb, Ident als weiterer Anbieter | BESCHLOSSEN (AN1, 12, 13) | In Arbeit |
| G4  | Ausgangsbasis         | Aufbau von EduKSX-Time übernehmen, ohne dessen Fachcode; das spart Arbeit und hält die Module gleich                   | EMPFOHLEN                 | In Arbeit |
| G5  | Rollen im Grundgerüst | nur `reader`, `editor`, `admin`; Fachrollen wie Freigabe oder Einkauf legt das Konzept shop fest                       | EMPFOHLEN                 | Erledigt  |
| G6  | Betriebsart           | `isolated` (eine Instanz je Schule), wie Time                                                                          | EMPFOHLEN                 | In Arbeit |

## Schritte

Je Schritt ein eigener Pull Request.

| Nr. | Inhalt                                                                                                                                                      | Status   |
| --- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- |
| 1   | Laravel mit `eduksx/core`, Inertia, React und `@eduksx/ui`; `composer ci:check`; CI mit PostgreSQL; in `.github/blueprint.toml` auf die eigene CI umstellen | Erledigt |
| 2   | Steckbrief (`config/eduksx.php`, `/.well-known/eduksx-module.json`), `/up`, `/health`, OpenAPI-Gerüst `openapi/shop-v1.json`, Spectral, Konformitätstest    | Erledigt |
| 3   | Organisation, Konten, Anmeldung mit Passkey, Rollen und Rechte, `docs/ROLLEN-RECHTE.md` aus dem Code, Mandantentest mit zwei Organisationen                 | Erledigt |
| 4   | Oberfläche: Seitenleiste, `/sitemap`, Pflichtseiten in der Fusszeile (MV8), Administration unter `/admin`, Tests der Barrierefreiheit                       | Erledigt |
| 5   | Dockerfile, Compose-Datei zum lokalen Testen, `docs/DEPLOY.md`                                                                                              | Erledigt |
| 6   | Datenschutz: Verzeichnis der Bearbeitungen, `app/Data/Purposes.php`, Export «alle Daten einer Person», `docs/NACHWEIS-ISMS.md`; Vorabkontrolle klären (#4)  | Im Test  |

### Schritt 3: bewusst noch nicht enthalten

| Punkt                                                                                                                            | Status |
| -------------------------------------------------------------------------------------------------------------------------------- | ------ |
| E-Mail-Versand: Links gibt vorerst der Befehl auf dem Server aus, die Administration übergibt sie (Konzept: Mail an die Adresse) | Offen  |
| Konten anlegen, Rolle ändern und Zurücksetzen in der Oberfläche, mit zweiter Person bei privilegierten Konten (PP6)              | Offen  |
| Befristete Ausnahmen von der Passkey-Pflicht (PP7)                                                                               | Offen  |
| Entra ID der Schule und Ident als Anbieter, dazu zwei Notfallkonten (NK1–NK6)                                                    | Offen  |

### Schritt 4: bewusst noch nicht enthalten

| Punkt                                                                                                  | Status |
| ------------------------------------------------------------------------------------------------------ | ------ |
| Sicherungen als Liste (MV4) und Mail-Protokoll: erst mit dem Betrieb bzw. dem Mail-Versand             | Offen  |
| Datenlizenz «nicht freigegeben» (W10): vorläufig, der Entscheid gehört ins Konzept shop (#7)           | Offen  |
| Frist für Konten nach einem Austritt: steht in der Datenschutzerklärung als noch nicht festgelegt (#4) | Offen  |

### Schritt 5: bewusst noch nicht enthalten

| Punkt                                                                                                                         | Status |
| ----------------------------------------------------------------------------------------------------------------------------- | ------ |
| Signiertes Image in einer Registry (`[container]` im Blueprint): veröffentlicht das Image, braucht darum eine eigene Freigabe | Offen  |
| Verschlüsselte Sicherung aus Core; vorerst `pg_dump` nach `docs/DEPLOY.md`                                                    | Offen  |
| Ausrollen auf einen Server: erst wenn es einen gibt                                                                           | Offen  |

### Schritt 6: bewusst noch nicht enthalten

| Punkt                                                                                                        | Status |
| ------------------------------------------------------------------------------------------------------------ | ------ |
| Auskunft über die API (`GET /api/v1/me/data-export`, API-Standard C9): mit der ersten API des Moduls         | Offen  |
| Konto löschen mit Frist, Löschregister und Einschränkung der Bearbeitung (DB B3, B13)                        | Offen  |
| Entscheid über die Herausgabe einer Auskunft im Protokoll (AS4): Ablauf zuerst mit der Schule festlegen      | Offen  |
| Folgenabschätzung bzw. Vorabkontrolle: Einschätzung in `docs/DATENSCHUTZ.md` §7, Entscheid in #4             | Offen  |

## Abnahme

- [ ] `composer ci:check` und CI sind grün, auch der Konformitätstest aus Core
- [ ] Anmeldung mit Passkey funktioniert lokal im Docker mit erfundenen Konten
- [ ] Ein Konto der einen Organisation sieht nichts von der anderen
- [ ] `/health`, Steckbrief und Pflichtseiten sind erreichbar

## Für das Konzept shop (#7) offen

| Frage                                                                              | Status |
| ---------------------------------------------------------------------------------- | ------ |
| Wer gibt Bestellungen frei, und ab welchem Betrag braucht es eine zweite Freigabe? | Offen  |
| Budget je Schulhaus, Fachschaft, Klasse oder Person?                               | Offen  |
| Woher kommt der Katalog: von Hand, Import, oder aus dem Prototyp `edu-shop`?       | Offen  |
| Wie lange bleiben Bestellungen mit Personenbezug gespeichert?                      | Offen  |
