# Nachweis ISMS – Modul `shop`

Für das ISMS der Schule (Leitfaden Informationssicherheit in Volksschulen), nach
[KONZEPT-DATENSCHUTZ-ZH](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DATENSCHUTZ-ZH.md) §6
(DZ5). Arbeitshilfe, keine Rechtsberatung; noch nicht durch eine Fachperson geprüft.

Stand: 2026-12-24 · noch kein Release · Höchste Stufe Kanton Zürich: vertraulich · Verantwortlich: Projektverantwortliche:r

Der Status gilt für den Teil des Moduls. «Erledigt» heisst umgesetzt und automatisch geprüft, nicht von aussen bestätigt.

| Anforderung | Erfüllt durch das Modul | Erfüllt durch den Betrieb | Aufgabe der Schule | Status |
| --- | --- | --- | --- | --- |
| Anmeldung | nur mit Passkey, für alle Rollen; frische Bestätigung vor heiklen Schritten | HTTPS, Server gehärtet | Einrichtungslinks persönlich übergeben | Erledigt |
| Zugriffsschutz | Rechte je Rolle ([ROLLEN-RECHTE.md](ROLLEN-RECHTE.md)), geprüft bei jedem Aufruf; Trennung der Organisationen | Zugriff auf Server und Datenbank beschränken | Rollen zuweisen, Austritte melden, Konten sperren | Erledigt |
| Protokollierung | Sicherheitsprotokoll mit verketteten Prüfwerten, Historie; Personendaten im Anwendungsprotokoll maskiert | Aufbewahrung, Auswertung bei einem Vorfall | Regeln für die Einsicht festlegen | Erledigt |
| Einsicht in das Protokoll | noch nicht gebaut | – | regelmässig prüfen | Offen |
| Auskunft | «Meine Daten» und Auskunft auf Gesuch | – | Gesuche entscheiden, vor der Herausgabe prüfen | Im Test |
| Datensicherung | Anleitung in [DEPLOY.md](DEPLOY.md) | sichern, verschlüsseln, Wiederherstellung proben | – | Offen |
| Löschung | Protokoll und Einrichtungslinks nach Frist | Sicherungen höchstens 30 Tage | Frist nach einem Austritt festlegen | In Arbeit |
| Archiv | keine archivwürdigen Unterlagen, solange es keine Bestellungen gibt | – | mit dem Konzept shop klären (#7) | Offen |
| Schwachstellen | tägliche bzw. wöchentliche Prüfung der Abhängigkeiten, CodeQL, Sicherheitsmeldungen auf GitHub | Aktualisierungen einspielen | – | Erledigt |
| Sicherer Betrieb | Image ohne root, Code nur lesbar, Geheimnisse als Dateien | Geheimnisse verwahren, Netz trennen | – | Erledigt |
| Unterauftragnehmer | keine, keine fremden Dienste | Server in der Schweiz, Vertrag | Vertrag nach den AGB des Kantons abschliessen | Offen |
| Notfall | – | Störungen nach [DEPLOY.md](DEPLOY.md) | Meldeweg und zwei Notfallkonten festlegen | Offen |
