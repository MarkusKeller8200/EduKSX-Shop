# Projektstart – EduKSX-Shop

Stand: 2026-12-24 · Status: **BESTÄTIGT** am 24.12.2026 durch Projektverantwortliche:r (Kachel)

Steckbrief aus der Start-Checkliste (`start.py --ziel …` im GitHub-Blueprint). Er ist die Grundlage für das Grundgerüst
und für die Konfiguration in `.github/blueprint.toml`. Änderungen hier festhalten und `start.py` erneut ausführen.

## Ziel

Fachmodul shop der EduKSX-Plattform: Mitarbeitende und Lehrpersonen von Schulen im Kanton Zürich bestellen Hard- und Software, besonders Klassenbestellungen, mit Freigaben und Budget.

**Nichtziele:**

- keine Zuweisung der gekauften Lizenzen (Modul licence)
- keine Geräteverwaltung (MDM bleibt extern, angebunden über connect)
- keine eigene Führung der Personen- und Klassenstammdaten (Modul connect)
- keine Anmeldung und Konten (Modul ident)

## Datenschutz

- Zielgruppe: öffentliche Organe
- Anwendbares Recht: IDG (Kanton Zürich)
- Daten: Personendaten · Schutzbedarf: **vertraulich**

Die Zuordnung ist eine Arbeitshilfe, keine Rechtsberatung; bei öffentlichen Organen die zuständige
Datenschutzstelle einbeziehen (z. B. Vorabkontrolle bzw. Datenschutz-Folgenabschätzung).

## Antworten

| Frage                                                                     | Antwort                                                                                                                                                                                                                                         |
| ------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Wie heisst das Projekt (voller Name)?                                     | EduKSX-Shop                                                                                                                                                                                                                                     |
| Was soll das Projekt leisten, und für wen? (ein bis zwei Sätze)           | Fachmodul shop der EduKSX-Plattform: Mitarbeitende und Lehrpersonen von Schulen im Kanton Zürich bestellen Hard- und Software, besonders Klassenbestellungen, mit Freigaben und Budget.                                                         |
| Was gehört ausdrücklich nicht dazu (Nichtziele)?                          | keine Zuweisung der gekauften Lizenzen (Modul licence), keine Geräteverwaltung (MDM bleibt extern, angebunden über connect), keine eigene Führung der Personen- und Klassenstammdaten (Modul connect), keine Anmeldung und Konten (Modul ident) |
| Welcher Kurzname soll in den Release-Titeln stehen?                       | Shop                                                                                                                                                                                                                                            |
| Ist es eine Web-Anwendung, eine Desktop-Anwendung oder beides?            | web                                                                                                                                                                                                                                             |
| Wer nutzt die Anwendung?                                                  | öffentliche Organe                                                                                                                                                                                                                              |
| Welche öffentlichen Organe?                                               | Kanton Zürich                                                                                                                                                                                                                                   |
| Ist das Repository neu oder gibt es es schon?                             | neu                                                                                                                                                                                                                                             |
| Wer gibt Issues und Releases frei (Rolle genügt)?                         | Projektverantwortliche:r                                                                                                                                                                                                                        |
| Arbeitest du allein oder im Team?                                         | allein                                                                                                                                                                                                                                          |
| Ist das Repository öffentlich oder privat?                                | öffentlich                                                                                                                                                                                                                                      |
| Unter welcher Lizenz steht der Code?                                      | AGPL-3.0-or-later                                                                                                                                                                                                                               |
| Auf wen lautet die Lizenz?                                                | Markus Keller                                                                                                                                                                                                                                   |
| Über welches Konto kann man das Projekt mit GitHub Sponsors unterstützen? | MarkusKeller8200                                                                                                                                                                                                                                |
| Und über welchen Namen bei Ko-fi?                                         | markussxch                                                                                                                                                                                                                                      |
| In welchen Programmiersprachen wird entwickelt?                           | PHP, JavaScript / TypeScript                                                                                                                                                                                                                    |
| Welcher Grundsatz gilt für Abhängigkeiten?                                | geprüfte Pakete                                                                                                                                                                                                                                 |
| Wo läuft die Web-Anwendung?                                               | eigener Server / VPS                                                                                                                                                                                                                            |
| Wie kommt die Anwendung zu den Nutzer:innen?                              | Server                                                                                                                                                                                                                                          |
| Welches Framework bzw. welche Grundlage?                                  | Laravel 13 mit Inertia, React, TypeScript, Tailwind und @eduksx/ui                                                                                                                                                                              |
| Braucht es getrennte Umgebungen für Entwicklung, Test und Produktion?     | entwicklung, test, produktion                                                                                                                                                                                                                   |
| Welche Daten verarbeitet die Anwendung?                                   | Personendaten                                                                                                                                                                                                                                   |
| Welcher Schutzbedarf gilt für die Daten (Klassifizierung)?                | vertraulich                                                                                                                                                                                                                                     |
| Welche Anmeldungen und Zugänge braucht es?                                | externe Dienste (API)                                                                                                                                                                                                                           |
| Welche Topics (Schlagwörter) kommen zu «About»? Mindestens drei.          | eduksx, schule, schul-it, laravel, php, shop                                                                                                                                                                                                    |
| Welche Website steht bei «About»?                                         | auto                                                                                                                                                                                                                                            |
| In welchen Sprachen wird die Oberfläche ausgeliefert?                     | de-CH                                                                                                                                                                                                                                           |
| Gibt es Plugins oder Module mit eigener Version?                          | nein                                                                                                                                                                                                                                            |
| Mit welchem Befehl laufen alle Prüfungen?                                 | composer ci:check                                                                                                                                                                                                                               |
| In welcher Datei steht die Versionsnummer?                                | VERSION                                                                                                                                                                                                                                         |
| Mit welcher Version startet das Projekt?                                  | 0.1.0                                                                                                                                                                                                                                           |
| Mit welchen KI-Agenten wird gearbeitet?                                   | Claude                                                                                                                                                                                                                                          |
| Wie heisst der erste Meilenstein?                                         | 0.1.0 – Grundgerüst                                                                                                                                                                                                                             |
| Übergabe und Projektstand auch als Kopie im Claude-Projekt führen?        | nein                                                                                                                                                                                                                                            |
| Welche ersten Funktionen gehören in diesen Meilenstein?                   | Konzept shop: Bestellablauf, Freigaben, Budget, Datenmodell, Rollen, Datenklassen und Löschfristen, Laravel-Grundgerüst nach Modulvorlage (Stack nach KONZEPT-STACK)                                                                            |

## Grundgerüst

Vorschlag für Aufbau, Ordner und erste Dateien – wird vor dem Anlegen mit Projektverantwortliche:r
abgestimmt (Status je Punkt: BESCHLOSSEN, EMPFOHLEN, OFFEN, ZU PRÜFEN):

| Punkt        | Vorschlag                                                                                         | Status                 |
| ------------ | ------------------------------------------------------------------------------------------------- | ---------------------- |
| Technik      | PHP, JavaScript / TypeScript · Laravel 13 mit Inertia, React, TypeScript, Tailwind und @eduksx/ui | BESCHLOSSEN 24.12.2026 |
| Ordner       | Quellcode, `tests/`, `docs/`                                                                      | BESCHLOSSEN 24.12.2026 |
| Prüfungen    | `composer ci:check` (Workflow «pruefungen»)                                                       | BESCHLOSSEN 24.12.2026 |
| Version      | `VERSION` mit 0.1.0                                                                               | BESCHLOSSEN 24.12.2026 |
| Auslieferung | Server                                                                                            | BESCHLOSSEN 24.12.2026 |

## Erster Meilenstein: 0.1.0 – Grundgerüst

- [ ] Konzept shop: Bestellablauf, Freigaben, Budget, Datenmodell, Rollen, Datenklassen und Löschfristen
- [ ] Laravel-Grundgerüst nach Modulvorlage (Stack nach KONZEPT-STACK)

Diese Punkte werden nach Bestätigung als Issues mit Testliste angelegt (vom Blueprint aus:
`python3 .github/blueprint/apply.py --ziel ../projekt --funktionen-anlegen`; bereits vorhandene Titel werden übersprungen).
