# Datenschutz – EduKSX-Shop

Arbeitsgrundlage für den Datenschutz in diesem Projekt (aus der Start-Checkliste des GitHub-Blueprints). Sie hält
fest, was zu klären ist – sie ist **keine Aussage, dass das Projekt datenschutzkonform ist**. Jeder Punkt startet mit
Status **OFFEN** und wird erst nach Klärung durch Projektverantwortliche:r auf **BESCHLOSSEN** gesetzt (mit Datum und
Quelle bzw. Entscheid).

| Grundlage         | Wert                |
| ----------------- | ------------------- |
| Daten             | Personendaten       |
| Schutzbedarf      | vertraulich         |
| Anwendbares Recht | IDG (Kanton Zürich) |

Werte ändern: `[datenschutz]` in `.github/blueprint.toml`.

> **DSFA bzw. Vorabkontrolle:** Wegen der Bearbeitung durch ein öffentliches Organ ist zu klären, ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist – dazu gibt es das Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären».

## 1. Datenfluss

**Status: OFFEN** (Hosting fehlt)

Heute gibt es Konten, die Anmeldung, den Katalog, die Budgets und Bestellungen von der Freigabe bis zum Rechnungsbetrag. Zwecke, Grundlagen, Tabellen und Fristen stehen im
[Verzeichnis der Bearbeitungen](DATENSCHUTZ-VERZEICHNIS.md); der Teil «Bearbeitungen» entsteht aus dem Code.

| Quelle             | Daten                                                                      | Ablage                | Empfänger                                                              | Status  |
| ------------------ | -------------------------------------------------------------------------- | --------------------- | ---------------------------------------------------------------------- | ------- |
| Betrieb der Schule | Name, E-Mail, Rolle                                                        | Datenbank der Schule  | eigene Person, Administration der Schule                               | Im Test |
| Person             | öffentlicher Schlüssel und Bezeichnung des Passkeys, Passwort als Prüfwert | Datenbank der Schule  | eigene Person; Administration sieht nur, ob ein Passkey besteht        | Im Test |
| Browser            | IP-Adresse und Angaben zum Browser                                         | Sitzung               | eigene Person über die Auskunft                                        | Im Test |
| Anwendung          | Sicherheitsprotokoll, Historie                                             | Datenbank der Schule  | eigene Person über die Auskunft, Betrieb bei einem Vorfall             | Im Test |
| Einkauf            | Artikel, Kategorien, MWST-Sätze und Lieferanten, von Hand oder aus einer Datei; keine Personen vorgesehen. Die Datei wird nicht gespeichert | Datenbank der Schule  | alle mit einem Konto; Kundennummer und E-Mail des Lieferanten nur der Einkauf | Im Test |
| Finanzen           | Budgets der Schulhäuser und Fachschaften, Namen der Klassen, wer für ein Budget zuständig ist (Stufe, Beginn, Ende) | Datenbank der Schule  | Finanzen; Zuständige nur ihre Budgets ohne andere Namen; wer bestellt, sieht die Namen der Freigebenden; eigene Person über die Auskunft | Im Test |
| Bestellungen       | wer bestellt, Artikel, Budget, Lieferort, Klasse und Anzahl, Begründung, Entscheide mit Grund (Freitext mit Hinweis) | Datenbank der Schule  | eigene Person; Zuständige des Budgets ab dem Einreichen; Finanzen Summen und ab dem Abschluss den Bestellbeleg mit den Namen der Freigebenden; Einkauf ohne Klasse und Begründung, den Namen nur zur Übergabe bis zum Rechnungsbetrag; Namen der Freigebenden für alle, die bestellen | Im Test |
| Einkauf beim Lieferanten | Nummer, Datum, Mengen, Preise, Rechnungsbetrag; wer bestellt und wer eine Lieferung bestätigt hat, Grund eines Stornos | Datenbank der Schule | Einkauf; bestellende Person ohne Namen des Einkaufs; Lieferant nur Schule, Adresse, Lieferort, Nummer und Artikel, übermittelt durch den Einkauf | Im Test |
| API für eigene Bestellungen | dieselben Angaben wie unter «Meine Bestellungen», ohne Namen; dazu ein Schlüssel und die Antwort gegen doppelte Bestellungen | Datenbank der Schule | nur die eigene Person, mit der Sitzung aus der Oberfläche | Im Test |
| API: Katalog und Auswahl | Artikel, Kategorien, Schulhäuser, Klassen und laufende Budgets, ohne Kredit, Stand und Namen; nur lesen | Datenbank der Schule | alle mit einem Konto, wie in der Oberfläche | Im Test |
| Hosting | alles oben                                                                 | noch kein Server      | Betreiber des Servers, mit Vertrag                                     | Offen   |

## 2. Aufbewahrung und Löschung

**Status: OFFEN** (Fristen bestätigen, Konten löschen)

| Datenart                                       | Frist                                                        | Status  |
| ---------------------------------------------- | ------------------------------------------------------------ | ------- |
| Einrichtungslink                               | 72 Stunden, danach stündlich gelöscht                        | Im Test |
| Sitzung                                        | 12 Stunden nach der letzten Aktivität                        | Im Test |
| Sicherheitsprotokoll                           | 1 Jahr; Änderungen an Konten, Zuständigkeiten und Auskünfte 5 Jahre (DB-E15)  | Im Test |
| Historie zum Konto                             | so lange wie das Konto                                       | Offen   |
| Katalog und dessen Historie (wer geändert hat) | solange in Gebrauch, dann inaktiv; Löschen folgt mit #27     | Offen   |
| Warenkorb (ohne Historie) und Bestellung mit Rückfrage | 90 Tage ohne Änderung; Löschen folgt mit #27 | Offen   |
| Zurückgezogene oder abgelehnte Bestellung | 1 Jahr nach dem letzten Schritt; Löschen folgt mit #27 | Offen   |
| Eingereichte Bestellung ohne Entscheid | 1 Jahr, gilt dann als zurückgezogen; folgt mit #27 | Offen   |
| Abgeschlossene Bestellung, Personenbezug | 2 Jahre nach Abschluss (SH5); Entfernen folgt mit #27 | Offen   |
| Abgeschlossene Bestellung ohne Namen | 10 Jahre ab Abschluss des Rechnungsjahres; Löschen folgt mit #27 | Offen   |
| Einkauf, Lieferung, Rechnungsbetrag, wer sie erfasst hat | wie die letzte Bestellung, die darin steht (Konzept Kapitel 6, OFFEN); Löschen folgt mit #27 | Offen |
| Stornierte Bestellung | 1 Jahr nach dem letzten Schritt (Konzept Kapitel 6); Löschen folgt mit #27 | Offen |
| Schlüssel der API mit der gespeicherten Antwort | 24 Stunden, danach stündlich gelöscht; die Antwort sofort, wenn jemand einen Text der Bestellung entfernt | Im Test |
| Zuständigkeit für ein Budget | 2 Jahre nach ihrem Ende; Löschen folgt mit #27 | Offen   |
| Budget ohne Personenbezug | 10 Jahre nach dem Rechnungsjahr; Löschen folgt mit #27 | Offen   |
| Budget: wer es angelegt oder geändert hat | 2 Jahre nach Ende der Periode; Löschen folgt mit #27 | Offen   |
| Schulhäuser, Fachschaften, Klassen und deren Historie | solange in Gebrauch (Vorschlag); Löschen folgt mit #27 | Offen   |
| Konto nach einem Austritt                      | Frist legt die Schule fest, Löschen ist noch nicht gebaut    | Offen   |
| Löschregister für das Zurückspielen            | mit dem Löschen von Konten                                   | Offen   |
| Sicherungen                                    | höchstens 30 Tage ([DEPLOY.md](DEPLOY.md)), durch den Betrieb | Offen   |

## 3. Zugriffskonzept

**Status: OFFEN** (Notfallzugriff)

| Punkt                      | Umsetzung                                                                                                  | Status  |
| -------------------------- | ---------------------------------------------------------------------------------------------------------- | ------- |
| Rollen und Rechte          | [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md), bei jedem Aufruf auf dem Server geprüft                              | Im Test |
| Anmeldung                  | nur mit Passkey; frische Bestätigung vor heiklen Schritten und vor jeder Auskunft                          | Im Test |
| Zugriff der Administration | von den Passkeys nur, ob einer besteht; keine Zeitpunkte der Anmeldung, auch nicht in einer Auskunft | Im Test |
| Notfallzugriff             | zwei Notfallkonten festlegen (NK1–NK6)                                                                     | Offen   |

## 4. Drittanbieter und KI-Dienste

**Status: OFFEN** (Vertrag mit dem Betreiber des Servers)

Die Anwendung sendet nichts an Dritte, lädt nichts von fremden Servern und nutzt keine KI-Dienste. KI kommt nur beim
Programmieren zum Einsatz, mit erfundenen Daten.

Synchronisierte Passkeys können samt E-Mail beim Anbieter des Geräts oder des Passwortmanagers liegen, auch im Ausland. Die
Schule entscheidet, ob sie das zulässt oder Sicherheitsschlüssel abgibt (PK3, PP12). Status: Offen

## 5. Backups und Wiederherstellung

**Status: OFFEN**

Ablauf in [DEPLOY.md](DEPLOY.md), dort ist auch die Wiederherstellung beschrieben und einmal mit erfundenen Daten geprobt.
Die Sicherung ist mit einer Passphrase verschlüsselt. Ort und regelmässige Probe legt der Betrieb fest.

## 6. Rechte der betroffenen Personen

**Status: OFFEN** (Ablauf der Schule)

| Punkt                                                                                                                              | Status  |
| ---------------------------------------------------------------------------------------------------------------------------------- | ------- |
| Auskunft an die Person: «Meine Daten» unter «Mein Konto» oder über die API (#36), als JSON; ohne Schlüssel, Prüfwerte, Anfrage-IDs und Sicherungen                                                   | Im Test |
| Auskunft auf Gesuch per Brief: «Auskunft» unter Administration › Benutzer, ohne Anmeldungen und eigene Handlungen der Person         | Im Test |
| Entscheid über die Herausgabe: wer prüft und entscheidet, und wie der Entscheid ins Protokoll kommt (AS4)                           | Offen   |
| Gesuch einer Person, die sich nicht mehr anmelden kann: wer liefert die zurückgehaltenen Angaben                                    | Offen   |
| Halt auf Einträgen des Protokolls: Die Auskunft nennt ihn nicht, die zuständige Stelle entscheidet                                  | Offen   |
| Berichtigung, Löschung und Einschränkung der Bearbeitung in der Oberfläche                                                          | Offen   |
| Information: Seite «Datenschutz» in der Anwendung                                                                                   | Im Test |

## 7. Folgenabschätzung und Vorabkontrolle (#4)

**Status: OFFEN** (Entscheid der Projektverantwortung)

Einschätzung nach DB-Standard B10 und Datenschutz-Konzept DZ8, keine Rechtsauskunft:

| Auslöser                                              | Heute                                                                                         | Status |
| ----------------------------------------------------- | --------------------------------------------------------------------------------------------- | ------ |
| Felder der Klasse «besonders schützenswert»           | keine; die Stufe «vertraulich» kommt von technischen Geheimnissen (Prüfwerte für Passwort, Codes und Links, Einstellungen)          | Offen  |
| Personendaten online für viele Personen zugänglich    | nein; Konten sieht nur die Administration der eigenen Schule, alle anderen nur sich selbst    | Offen  |

Nach den Regeln der Plattform ist für den heutigen Umfang keine Folgenabschätzung nötig. Neu beurteilen, sobald das Konzept
shop (#7) steht: Bestellungen mit Name, Kostenstelle und Freigaben erweitern den Kreis der Einsicht. Unabhängig davon
beurteilt die Schule ihre Pflichten nach § 10 IDG vor dem Echtbetrieb selbst (ZU PRÜFEN).

## Entscheide

| Datum      | Punkt        | Entscheid                                                                                   | Quelle         |
| ---------- | ------------ | ------------------------------------------------------------------------------------------- | -------------- |
| 2026-12-24 | Schutzbedarf | «vertraulich», weil das Modul Passwort-Hashes und Codes speichert (Datenschutz-Konzept DZ1) | Kachel im Chat |
