# EduKSX-Shop – Projektstand

> Stand 2026-12-24: Der Blueprint 0.16.0 ist angewendet. Vom Laravel-Grundgerüst (#8) stehen die Schritte 1 und 2 von 6: die
> Anwendung baut, zeigt eine Startseite, liefert Steckbrief und Betriebsstand und wird auf PostgreSQL geprüft. Anmeldung und Bestellungen gibt es noch nicht.

## Umgesetzt

| Bereich                                                       | Status   | Seit Version |
| ------------------------------------------------------------- | -------- | ------------ |
| Blueprint 0.16.0 (Abläufe, Vorlagen)                          | Erledigt | –            |
| Grundgerüst Schritt 1: Laravel und CI (#8)                    | Erledigt | –            |
| Grundgerüst Schritt 2: Steckbrief, `/health`, API-Gerüst (#8) | Im Test  | –            |

## Offen bzw. geplant

- Meilenstein «0.1.0 – Grundgerüst»: Konzept shop und Laravel-Grundgerüst. Status: Offen
- Sammlungen Fehler / Verbesserungen / Funktionen: nur nach Freigabe

## Technik

- PHP 8.5, Laravel 13, Inertia 3, React 19, TypeScript 7, Tailwind 4, `eduksx/core` und `@eduksx/ui`; PostgreSQL 18 überall.
- Noch ausgeschaltet in `config/eduksx.php`: Zeitplan von Core (Schritt 3).
- Prüfen: `composer ci:check` (Formatierung, Typen, OpenAPI mit Spectral, PHPStan Stufe 8, Tests auf PostgreSQL samt Konformitätstest)
