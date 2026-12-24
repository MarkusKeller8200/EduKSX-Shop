# Changelog – EduKSX-Shop

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- Laravel-Grundgerüst, Schritt 1 (#8): Laravel 13 mit `eduksx/core`, Inertia, React und `@eduksx/ui`, eine Startseite, Fehlerseiten und PostgreSQL 18 in allen Umgebungen.
- Steckbrief unter `/.well-known/eduksx-module.json`, Betriebsstand unter `/health` und Messwerte unter `/metrics` (nur mit Token) (#8, Schritt 2).
- API-Beschreibung `openapi/shop-v1.json` als Gerüst, noch ohne Endpunkte.

### Betrieb

- Eigener Workflow `ci` mit PHP 8.5, Node 26 und PostgreSQL 18 anstelle von «pruefungen»; Prüfbefehl ist `composer ci:check`, neu auch mit dem Linter für die API-Beschreibung und dem Konformitätstest der EduKSX-Plattform.
- Dependabot verfolgt neu auch die Pakete von Composer und npm.
