# Verzeichnis der Bearbeitungen – Modul `shop`

Arbeitshilfe nach der Vorlage der EduKSX-Architektur (DB-Standard B7–B9), keine Rechtsberatung. Noch nicht durch eine
Fachperson geprüft; «ZU PRÜFEN» klärt die Schule bzw. die Fachperson.

Stand: 2026-12-24 · noch kein Release · Verantwortlich (Modul): Projektverantwortliche:r

## 1. Angaben zum Modul

| Feld | Inhalt | Status |
| --- | --- | --- |
| Modul | `shop`, EduKSX-Shop | Erledigt |
| Betriebsart | isoliert, eine Instanz je Schule | Erledigt |
| Verantwortliche Stelle | die Schule bzw. Gemeinde als öffentliches Organ | Offen |
| Vertrag für das Bearbeiten im Auftrag | erst mit dem ersten Server | Offen |
| Anwendbares Recht | IDG (Kanton Zürich) | Erledigt |
| Höchste Stufe | vertraulich, wegen der Prüfwerte von Passwort und Codes; keine besonders schützenswerten Personendaten | Erledigt |
| Folgenabschätzung | Einschätzung in [DATENSCHUTZ.md](DATENSCHUTZ.md), Entscheid in #4 | Offen |
| Datenort | noch kein Server | Offen |

## 2. Bearbeitungen

Erzeugt aus `app/Data/Purposes.php` und `app/Data/ShopTables.php`, nicht von Hand ändern.

<!-- erzeugt: php artisan shop:datenschutz-verzeichnis -->

### Konten führen und nur berechtigte Personen anmelden (`access`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Aufgabe der Schule: Informationen und Zugänge schützen (Informationssicherheit nach IDG); genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Organisation |
| Betroffene | Mitarbeitende mit einem Konto |
| Empfänger | eigene Person; Administration der Schule ohne Angaben zu den Passkeys (nur ob einer besteht) und ohne Zeitpunkte der Anmeldung |
| Löschfrist | Konto und Passkeys bis zum Löschen des Kontos, Frist nach einem Austritt ZU PRÜFEN; Einrichtungslink 72 Stunden; Sitzung 720 Minuten nach der letzten Aktivität |
| Vorgänge | anmelden, bestätigen, sperren, freigeben, Auskunft erstellen |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `organizations` | Schule | personenbezogen | intern |
| `users` | Konto | geheim | vertraulich |
| `account_setups` | Einrichtungslink | geheim | vertraulich |
| `auth_passkeys` | Passkey eines Kontos zur Anmeldung und als zweiter Faktor | personenbezogen | intern |
| `sessions` | Sitzung mit IP-Adresse und Browser | personenbezogen | intern |

### Änderungen an Konten, an der Schule, an Budgets, Bestellungen und am Katalog nachvollziehen (`history`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Aufgabe der Schule: Informationen und Zugänge schützen (Informationssicherheit nach IDG); genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Organisation |
| Betroffene | Mitarbeitende mit einem Konto |
| Empfänger | eigene Person über die Auskunft; Administration nur in einer Auskunft auf Gesuch |
| Löschfrist | solange das Objekt besteht (DB-E15); zu Bestellungen erst ab dem Einreichen |
| Vorgänge | schreiben, Auskunft erstellen |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `data_changes` | Änderung an einem Objekt (Historie) | personenbezogen | intern |

### Missbrauch erkennen und Vorfälle klären, nicht Verhalten beurteilen (`security_log`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Aufgabe der Schule: Informationen und Zugänge schützen (Informationssicherheit nach IDG); genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Organisation bzw. Instanz |
| Betroffene | Mitarbeitende mit einem Konto |
| Empfänger | eigene Person über die Auskunft; Administration nur in einer Auskunft auf Gesuch, ohne Anmeldungen und eigene Handlungen; Betrieb bei einem Vorfall |
| Löschfrist | 365 Tage; Änderungen an Konten und Zuständigkeiten sowie Auskünfte 5 Jahre (DB-E15, ZU PRÜFEN) |
| Vorgänge | schreiben, Auskunft erstellen, nach Frist leeren |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `security_events` | Eintrag im Sicherheitsprotokoll | personenbezogen | intern |
| `security_holds` | Halt im Sicherheitsprotokoll | personenbezogen | intern |
| `security_hold_entries` | Eintrag unter einem Halt | intern | intern |
| `security_hold_requests` | Antrag auf einen Halt im Sicherheitsprotokoll | personenbezogen | intern |
| `security_target_ends` | Ende eines Ziels im Sicherheitsprotokoll | intern | intern |
| `security_closed_organizations` | Weisung der Schule zu ihrem Protokoll und Zeitpunkt der Schliessung | intern | intern |
| `command_requests` | Antrag für einen heiklen Befehl auf dem Server | personenbezogen | intern |

### Kredite der Schulhäuser und Fachschaften führen und festhalten, wer Ausgaben freigibt (`budgets`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Finanzhaushalt der Schule; genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Organisation |
| Betroffene | Mitarbeitende, die für ein Budget zuständig sind oder etwas angelegt oder geändert haben; von Klassen nur Name und Schuljahr |
| Empfänger | Finanzen: alle Budgets mit den Namen der Zuständigen, zum Zuordnen die Namen der aktiven Konten; Zuständige: eigene Budgets ohne andere Namen; alle, die bestellen: wer für ein laufendes Budget freigibt; eigene Person und Administration über die Auskunft |
| Löschfrist | Zuständigkeiten 2 Jahre nach ihrem Ende; Budgets 10 Jahre nach dem Rechnungsjahr, wer sie angelegt oder geändert hat 2 Jahre nach Ende der Periode; Schulhäuser, Fachschaften und Klassen solange in Gebrauch (alles ZU PRÜFEN); Löschen folgt mit #27 |
| Vorgänge | anzeigen, anlegen, ändern, Person zuordnen, Zuständigkeit beenden, Auskunft erstellen |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `organization_units` | Einheit | personenbezogen | intern |
| `budgets` | Budget | personenbezogen | intern |
| `budget_approvers` | Zuständigkeit | personenbezogen | intern |

### Hard- und Software für die Schule bestellen und nachweisen, wer was entschieden hat (`orders`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Aufgabe der Schule: Material beschaffen und Ausgaben nachweisen; genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Organisation |
| Betroffene | Mitarbeitende, die bestellen, entscheiden, einkaufen oder eine Lieferung bestätigen; von Lernenden nur Klasse und Anzahl |
| Empfänger | eigene Person: eigene Bestellungen ohne Namen der Entscheidenden; Zuständige: eingereichte, zurückgegebene und freigegebene Bestellungen ihrer Budgets mit Namen, abgelehnte und zurückgezogene nur, wer entschieden hat; Finanzen: Summen je Budget und ab dem Abschluss den Bestellbeleg mit den Namen der Freigebenden, jeder Abruf protokolliert; Einkauf: Bestellungen mit einem freien Wunsch, bis er ergänzt ist, und freigegebene Positionen, ohne Begründung und Klasse; wer bestellt hat, nur zur Übergabe bis zum Rechnungsbetrag; Lieferant: Name und Adresse der Schule, Lieferort, Nummer und Positionen, keine Namen; Administration wie der Einkauf, alles Weitere nur in einer Auskunft auf Gesuch, ohne Entwürfe und Freitexte |
| Löschfrist | Entwürfe und Rückfragen 90 Tage ohne Änderung; zurückgezogene, abgelehnte und stornierte Bestellungen 1 Jahr; ohne Entscheid 1 Jahr, dann gelten sie als zurückgezogen; abgeschlossene mit Personenbezug 2 Jahre, danach ohne Namen bis 10 Jahre nach dem Rechnungsjahr (SH5, ZU PRÜFEN); Löschen folgt mit #27; Schlüssel der API mit der Antwort 24 Stunden |
| Vorgänge | anzeigen, in den Warenkorb legen, einreichen, über die API lesen und einreichen, zurückziehen, nochmals bestellen, freien Wunsch ergänzen, freigeben, ablehnen, Rückfrage stellen, Text entfernen, beim Lieferanten bestellen, neue Freigabe verlangen, stornieren, Lieferung bestätigen, Rechnungsbetrag erfassen, Bestellbeleg abrufen, Warenkorb leeren, Auskunft erstellen |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `orders` | Bestellung | personenbezogen | intern |
| `order_items` | Position | personenbezogen | intern |
| `order_decisions` | Entscheid | personenbezogen | intern |
| `purchase_orders` | Sammelbestellung | personenbezogen | intern |
| `purchase_order_items` | Bestellte Position | personenbezogen | intern |
| `goods_receipts` | Lieferung | personenbezogen | intern |
| `supplier_invoices` | Rechnungsbetrag | personenbezogen | intern |
| `idempotency_keys` | Schlüssel der API | geheim | vertraulich |

### Katalog führen, aus dem Mitarbeitende Hard- und Software für die Schule wählen (`catalog`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Aufgabe der Schule: Material beschaffen; genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Organisation |
| Betroffene | keine vorgesehen; Mitarbeitende des Einkaufs nur als Person, die angelegt oder geändert hat |
| Empfänger | alle mit einem Konto der Schule: aktive Artikel mit Lieferant und Preis; Einkauf auch Kundennummer und E-Mail der Lieferanten |
| Löschfrist | solange in Gebrauch, danach inaktiv; Löschen folgt mit #27 |
| Vorgänge | anzeigen, suchen, anlegen, ändern, aus einer Datei übernehmen |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `suppliers` | Lieferant | personenbezogen | intern |
| `product_categories` | Kategorie | personenbezogen | intern |
| `vat_rates` | MWST-Satz | personenbezogen | intern |
| `products` | Artikel | personenbezogen | intern |

### Angaben der Instanz, zum Beispiel das Impressum (`settings`)

| Angabe | Inhalt |
| --- | --- |
| Grundlage | Pflicht, die verantwortliche Stelle zu nennen; genaue Bestimmung ZU PRÜFEN |
| Geltungsbereich | Instanz |
| Betroffene | im Impressum genannte Kontaktstellen; Person, die zuletzt geändert hat |
| Empfänger | Öffentlichkeit (nur das Impressum); wer zuletzt geändert hat, nur die eigene Person über die Auskunft |
| Löschfrist | bis zur nächsten Änderung |
| Vorgänge | anzeigen, ändern |

| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |
| --- | --- | --- | --- |
| `settings` | Einstellung des Moduls | geheim | vertraulich |

<!-- /erzeugt -->

Nicht aufgeführt sind die Hilfstabellen des Frameworks (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`,
`migrations`). Der Zwischenspeicher hält kurzzeitig Zähler je Konto und Adresse gegen zu viele Anmeldeversuche.

## 3. Bekanntgaben und Unterauftragnehmer

Keine. Der Shop sendet nichts an Dritte. Wer den Server betreibt, wird mit dem ersten Server eingetragen. Status: Offen

## 4. Massnahmen

| Massnahme | Status |
| --- | --- |
| Trennung der Organisationen, Datenklasse je Feld | Erledigt |
| Anmeldung nur mit Passkey, frische Bestätigung vor heiklen Schritten | Erledigt |
| Rechte je Rolle, siehe [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md) | Erledigt |
| Historie ohne Inhalte personenbezogener Felder, Sicherheitsprotokoll mit Frist | Erledigt |
| Löschregister, damit Gelöschtes nach dem Zurückspielen einer Sicherung nicht wiederkommt | Offen |
| Verschlüsselte Sicherung und regelmässige Probe der Wiederherstellung | Offen |

## 5. Rechte der betroffenen Personen

| Recht | Umsetzung | Status |
| --- | --- | --- |
| Auskunft | «Meine Daten» unter «Mein Konto»; auf Gesuch per Brief «Auskunft» unter Administration › Benutzer | Im Test |
| Auskunft über die API (`GET /api/v1/me/data-export`, API-Standard C9) | folgt mit #36, nötig vor dem ersten produktiven Release | Offen |
| Berichtigung | Name und E-Mail ändert vorerst die Person, die den Server betreut | Offen |
| Löschung | Konto löschen mit Frist nach dem Austritt | Offen |
| Einschränkung (`is_processing_restricted`, DB B13) | – | Offen |

## 6. Verlauf

- 2026-12-24: angelegt (#8, Schritt 6).
