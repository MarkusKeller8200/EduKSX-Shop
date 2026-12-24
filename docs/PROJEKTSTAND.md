# EduKSX-Shop – Projektstand

> Stand 2026-12-24: Der Blueprint 0.16.0 ist angewendet. Vom Laravel-Grundgerüst (#8) steht Schritt 1 von 6: die Anwendung
> baut, zeigt eine Startseite und wird auf PostgreSQL geprüft. Anmeldung und Bestellungen gibt es noch nicht.

## Umgesetzt

| Bereich                                    | Status   | Seit Version |
| ------------------------------------------ | -------- | ------------ |
| Blueprint 0.16.0 (Abläufe, Vorlagen)       | Erledigt | –            |
| Grundgerüst Schritt 1: Laravel und CI (#8) | Im Test  | –            |

## Offen bzw. geplant

- Meilenstein «0.1.0 – Grundgerüst»: Konzept shop und Laravel-Grundgerüst. Status: Offen
- Sammlungen Fehler / Verbesserungen / Funktionen: nur nach Freigabe

## Technik

- PHP 8.5, Laravel 13, Inertia 3, React 19, TypeScript 7, Tailwind 4, `eduksx/core` und `@eduksx/ui`; PostgreSQL 18 überall.
- Noch ausgeschaltet in `config/eduksx.php`: Steckbrief, `/health` und `/metrics` (Schritt 2), Zeitplan von Core (Schritt 3).
- Prüfen: `composer ci:check` (Formatierung, Typen, PHPStan Stufe 8, Tests auf PostgreSQL)
