# Konzept: EduKSX-Shop – Bestellungen, Freigaben, Budget (#7)

Stand: 2026-12-24 (vor 0.1.0) · Modulschlüssel `shop` · Status: **IN ARBEIT** · Verantwortlich: Markus Keller

Verbindlichkeit nach [KONZEPT-VORLAGE](KONZEPT-VORLAGE.md): **BESCHLOSSEN**, **EMPFOHLEN**, **OFFEN**, **ZU PRÜFEN**. Der Status
nennt den Stand der Arbeit: Offen, In Arbeit, Im Test, Erledigt. Dieses Konzept ist keine Freigabe: Umgesetzt wird erst, was als
Issue mit `_1 bereit` freigegeben ist. Rechtliche Angaben sind eine Arbeitshilfe, keine Rechtsberatung.

## 1. Ziel

Mitarbeitende und Lehrpersonen bestellen Hard- und Software und Lehrmittel der Schule an einem Ort, vor allem für ganze Klassen. Die
zuständige Person gibt frei und sieht dabei, was das Budget noch hergibt. Der Einkauf bestellt gesammelt beim Lieferanten.

**Nichtziele**

- keine Zuweisung gekaufter Lizenzen (→ `licence`), keine Geräteverwaltung (MDM), keine Personen- und Klassenstammdaten
  (→ `connect`), keine Konten (→ `ident`)
- keine Buchhaltung: kein Zahlungslauf, keine Kreditorenbuchhaltung, kein Ersatz für das Finanzsystem der Gemeinde
- keine Namen von Schülerinnen und Schülern, auch nicht bei Klassenbestellungen
- keine Auswertung des Bestellverhaltens einzelner Mitarbeitender
- keine automatische Bestellung beim Lieferanten in der ersten Ausbaustufe
- kein Ersatz für ein Vergabeverfahren

## 2. Ablauf

1. **Auswählen:** Die Lehrperson sucht im Katalog und legt Artikel in den Warenkorb. Fehlt ein Artikel, beschreibt sie ihn als
   freien Wunsch mit geschätztem Preis. Diesen Wunsch ergänzt der Einkauf, bevor jemand freigibt.
2. **Klassenbestellung:** Sie wählt «für eine Klasse», die Klasse und die Anzahl. Die Menge rechnet der Shop je Artikel aus
   (Stück je Kind mal Anzahl, dazu Reserve). Erfasst wird nur die Anzahl.
3. **Einreichen:** Sie wählt das Budget und den Lieferort und begründet kurz. Der Shop zeigt, wer freigibt.
4. **Freigeben:** Die budgetverantwortliche Person sieht Positionen, Betrag und verfügbares Budget. Sie gibt frei, gibt mit einer
   Rückfrage zurück oder lehnt mit Begründung ab. Über der Grenze folgt die zweite Freigabe.
5. **Bestellen:** Der Einkauf fasst freigegebene Positionen je Lieferant zusammen und bestellt mit PDF oder im Webshop des
   Lieferanten. Der Shop hält Datum und Bestellnummer fest.
6. **Empfangen:** Die bestellende Person oder der Einkauf hakt die gelieferten Mengen ab. Teillieferungen sind möglich.
7. **Abschliessen:** Der Einkauf trägt den Rechnungsbetrag ein. Aus dem reservierten wird der verbrauchte Betrag.

### Zustände einer Bestellung

| Zustand (`status`)   | Anzeige             | Nächster Schritt                                                                                                          | Budget     |
| -------------------- | ------------------- | ------------------------------------------------------------------------------------------------------------------------- | ---------- |
| `draft`              | Entwurf             | einreichen oder löschen                                                                                                   | –          |
| `completing`         | Beim Einkauf        | nur mit freiem Wunsch: Einkauf ergänzt Artikel und Preis, danach `submitted`; oder gibt mit Rückfrage zurück (`returned`) | –          |
| `submitted`          | Wartet auf Freigabe | freigeben, zurückgeben, ablehnen; die bestellende Person kann zurückziehen                                                | beantragt  |
| `returned`           | Rückfrage           | anpassen und neu einreichen; frühere Freigaben verfallen                                                                  | –          |
| `withdrawn`          | Zurückgezogen       | Ende                                                                                                                      | –          |
| `rejected`           | Abgelehnt           | Ende                                                                                                                      | –          |
| `approved`           | Freigegeben         | Einkauf bestellt oder storniert mit Grund; bei höherem Preis (SH12) zurück zu `submitted`                                 | reserviert |
| `ordered`            | Bestellt            | Lieferung erfassen                                                                                                        | reserviert |
| `partially_received` | Teilweise geliefert | Rest erfassen; oder Rest stornieren, danach `received` mit den gelieferten Mengen                                         | reserviert |
| `received`           | Geliefert           | Rechnungsbetrag erfassen                                                                                                  | reserviert |
| `closed`             | Abgeschlossen       | Ende                                                                                                                      | verbraucht |
| `cancelled`          | Storniert           | Ende; nur möglich, solange nichts geliefert ist                                                                           | –          |

Umsetzung mit #26 (Status: Im Test): Der Zustand folgt aus den Positionen. Eine Bestellung bleibt `approved`, bis jede Position beim
Lieferanten bestellt ist; ein schon gelieferter Teil macht sie `partially_received`. `closed` ist sie, wenn für jede Position der
Rechnungsbetrag ihres Budgets da ist. Eine Sammelbestellung hat je Budget einen Rechnungsbetrag. Ist bei einem höheren Preis (SH12)
schon ein Teil bestellt, geht die Bestellung nicht zurück: Die Position wird storniert und neu bestellt. Der Einkauf sieht den Namen der
bestellenden Person ab der Bestellung beim Lieferanten bis zum Rechnungsbetrag, damit er die Ware übergeben kann.

Ab `submitted` ändert niemand mehr Positionen; die Ergänzung durch den Einkauf liegt davor. Wer etwas ändern will, gibt zurück oder zieht zurück. So gilt eine Freigabe
immer genau für das, was die freigebende Person gesehen hat.

### Bildschirme

| Bildschirm         | Für wen               | Inhalt                                                                  | Status |
| ------------------ | --------------------- | ----------------------------------------------------------------------- | ------ |
| Katalog            | alle                  | Suche, Kategorien, Artikel mit Preis inkl. MWST                         | Offen  |
| Warenkorb          | alle                  | Positionen, Klasse und Anzahl, Budget, Lieferort, Begründung            | Im Test |
| Meine Bestellungen | alle                  | eigene Bestellungen mit Zustand; «Nochmals bestellen» für das neue Jahr | Im Test |
| Freigaben          | Freigebende           | offene Bestellungen der eigenen Budgets                                 | Im Test |
| Einkauf            | Einkauf               | freigegebene Positionen je Lieferant, Sammelbestellung, Lieferung       | Im Test |
| Budgets            | Finanzen, Freigebende | Kredit, beantragt, reserviert, verbraucht, verfügbar                    | Im Test |
| Katalog pflegen    | Einkauf               | Artikel, Kategorien, Lieferanten, Import                                | Offen  |

## 3. Entscheide

### 3a. Entscheide von Projektverantwortliche:r

| Nr. | Frage                          | Optionen                                                                                                                                     | Vorschlag                                                                                                                                                              | Verbindlichkeit                 | Status      |
| --- | ------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------- | ----------- |
| SH1 | Sortiment                      | A nur Hard- und Software / B zusätzlich Lehrmittel von Anfang an / C Hard- und Software zuerst, Lehrmittel als spätere Stufe                 | **B.** Hard- und Software und Lehrmittel. Lehrmittel erweitern den Zweck des Moduls; ihr Teil wird erst nach dem Entscheid in EduKSX-Architektur umgesetzt (Kapitel 9) | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| SH2 | Freigabe                       | A budgetverantwortliche Person, ab einer Grenze eine zweite / B immer eine Person / C immer zwei Personen                                    | **A**, Grenze ab Werk CHF 1'000 inkl. MWST je Bestellung, jede Schule stellt sie ein                                                                                   | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| SH3 | Budget                         | A je Schulhaus und Fachschaft / B zusätzlich je Klasse / C nur je Schulhaus                                                                  | **A.** Eine Klassenbestellung belastet das Budget des Schulhauses oder der Fachschaft. Nie ein Budget je Person                                                        | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| SH4 | Herkunft des Katalogs          | A von Hand und Import aus CSV / B nur von Hand / C zusätzlich automatisches Einlesen von Webshops                                            | **A.** Automatisches Einlesen braucht die Zustimmung jedes Anbieters und viel Pflege                                                                                   | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| SH5 | Aufbewahrung mit Personenbezug | A Personenbezug 2 Jahre nach Abschluss entfernen, Bestellung ohne Namen 10 Jahre / B alles 10 Jahre / C alles 2 Jahre nach Abschluss löschen | **A**, sofern der Bestellbeleg mit den Freigaben bei der Rechnung im Finanzsystem liegt (Kapitel 6)                                                                    | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |

### 3b. Fachliche Regeln

| Nr.  | Thema                          | Regel                                                                                                                                                                                                                                                                                                                                                      | Verbindlichkeit                                   | Status |
| ---- | ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------- | ------ |
| SH6  | Eigene Bestellung              | Niemand gibt die eigene Bestellung frei, auch nicht über eine Stellvertretung. Erste und zweite Freigabe geben zwei verschiedene Personen (Rollenkonzept Core, «Funktionstrennung»)                                                                                                                                                                        | BESCHLOSSEN (Core)                                | Im Test |
| SH7  | Zuständigkeit                  | Wer freigibt, folgt aus der Zuordnung zum Budget, nicht aus einer Rolle für die ganze Schule. Jede Zuordnung hat Beginn und Ende. Mindestens zwei Personen je Budget, sonst warnt der Shop. Ist die bestellende Person die einzige Zuständige, entscheidet die zweite Stufe; fehlt auch sie, bleibt die Bestellung offen und «Finanzen» ordnet jemanden zu | EMPFOHLEN                                         | Im Test |
| SH8  | Stellvertretung                | befristete Zuordnung zum Budget. Bleibt eine Bestellung 5 Arbeitstage liegen, erscheint sie bei allen Zuständigen als überfällig; freigegeben wird nie von selbst. Die Anzeige dient der Erinnerung, nicht der Leistungskontrolle                                                                                                                          | EMPFOHLEN                                         | Im Test |
| SH9  | Budget reicht nicht            | Einreichen geht, mit Hinweis. Die Freigabe über das verfügbare Budget hinaus verlangt immer die zweite Freigabe und eine Begründung                                                                                                                                                                                                                        | EMPFOHLEN                                         | Im Test |
| SH10 | Budgetperiode                  | frei wählbarer Zeitraum, Vorgabe Kalenderjahr; am Ende wird nichts still übertragen. Dass das Rechnungsjahr der Gemeinde dem Kalenderjahr entspricht: ZU PRÜFEN mit den Finanzen                                                                                                                                                                           | EMPFOHLEN                                         | Offen  |
| SH11 | Bestellung über das Jahresende | belastet die Periode, in der sie eingereicht wird; umbuchen kann nur, wer `budgets.write` hat, anhand der Bestellnummer und mit Begründung                                                                                                                                                                                                                 | EMPFOHLEN                                         | Offen  |
| SH12 | Abweichender Preis             | Liegt der Betrag beim Bestellen mehr als 10 % und mehr als CHF 50 über der Freigabe, braucht es eine neue Freigabe. Beide Werte stellt die Schule ein                                                                                                                                                                                                      | EMPFOHLEN                                         | Im Test |
| SH13 | Preise                         | in Rappen, inkl. MWST, mit dem Satz je Artikel. Sätze stehen als Tabelle mit Gültigkeit, nicht im Code (heute 8,1 % und 2,6 %)                                                                                                                                                                                                                             | EMPFOHLEN                                         | Offen  |
| SH14 | Freier Wunsch                  | erlaubt, mit geschätztem Preis; der Einkauf ergänzt Artikel und Preis im Zustand `completing`. Die freigebende Person sieht nur die Endfassung                                                                                                                                                                                                             | EMPFOHLEN                                         | Im Test |
| SH15 | Vergaberecht                   | Hinweis an den Einkauf, wenn die Bestellungen bei einem Lieferanten im Jahr eine einstellbare Summe erreichen. Vorgabe CHF 100'000, weil die freihändige Vergabe von Lieferungen nur unter CHF 150'000 möglich ist                                                                                                                                         | EMPFOHLEN; Berechnung des Auftragswerts ZU PRÜFEN | Im Test |
| SH16 | Datenlizenz (W10)              | Katalog, Preise und Bestellungen sind schulintern und werden nicht zur Weiternutzung freigegeben; die Fusszeile sagt das wie heute                                                                                                                                                                                                                         | EMPFOHLEN                                         | Offen  |
| SH17 | Prototyp `edu-shop`            | Es werden weder Code noch Daten übernommen. Für Lehrmittel dienen seine Felder (ISBN, Fach, Stufe, Zürcher Lehrmittelstatus) als Vorlage                                                                                                                                                                                                                   | EMPFOHLEN                                         | Offen  |
| SH18 | Lehrmittel                     | mit ISBN, Fach, Stufe und Lehrmittelstatus. Der Status gilt je Schuljahr, weil der Bildungsrat das Verzeichnis je Schuljahr freigibt; der Einkauf pflegt ihn von Hand oder per CSV. Digitale Lehrmittel bestellt der Shop, zugewiesen werden sie in `licence`                                                                                              | EMPFOHLEN                                         | Offen  |

## 4. Rollen und Rechte

Übergangsweise gelten `reader`, `editor` und `admin` nach KONZEPT-ROLLEN RO1; dazu kommen Fachrollen. Geprüft wird immer das Recht.

| Rolle      | Wer                              | Darf                                                                                                                       | Status |
| ---------- | -------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | ------ |
| `reader`   | Mitarbeitende, Lehrpersonen      | Katalog lesen, eigene Bestellungen erfassen und verfolgen                                                                  | Offen  |
| `approver` | Schulleitung, Leitung Fachschaft | Bestellungen der **eigenen Budgets** lesen und entscheiden; folgt aus der Zuordnung (SH7), nicht vergebbar                 | Im Test |
| `editor`   | Einkauf (Schulverwaltung, ICT)   | Katalog und Lieferanten pflegen; Bestellungen **ab der Freigabe** lesen, bestellen, Lieferung und Rechnungsbetrag erfassen | Im Test |
| `finance`  | Fachbereich Finanzen             | Budgets und Zuständigkeiten pflegen, Budgetstand lesen, Bestellbelege abgeschlossener Bestellungen abrufen                 | Offen  |
| `admin`    | Konten und Betrieb               | wie `editor`, dazu Konten und Einstellungen                                                                                | Offen  |

| Recht                  | Bedeutung                                                                 | `reader` | `approver` | `editor` | `finance` | Schutzklasse |
| ---------------------- | ------------------------------------------------------------------------- | :------: | :--------: | :------: | :-------: | ------------ |
| `products.read`        | Katalog lesen                                                             |    ✓     |     ✓      |    ✓     |     ✓     | normal       |
| `products.write`       | Katalog, Kategorien und Lieferanten pflegen                               |          |            |    ✓     |           | normal       |
| `own_orders.read`      | eigene Bestellungen lesen                                                 |    ✓     |     ✓      |    ✓     |     ✓     | normal       |
| `own_orders.write`     | eigene Bestellungen erfassen, zurückziehen und deren Lieferung bestätigen |    ✓     |     ✓      |    ✓     |     ✓     | normal       |
| `budget_orders.read`   | Bestellungen und Stand der eigenen Budgets lesen                          |          |     ✓      |          |           | normal       |
| `budget_orders.decide` | Bestellungen der eigenen Budgets entscheiden                              |          |     ✓      |          |           | privileged   |
| `order_texts.erase`    | Freitext einer Bestellung der eigenen Budgets leeren                      |          |     ✓      |          |           | privileged   |
| `free_requests.write`  | freie Wünsche im Zustand `completing` lesen und ergänzen, ohne Begründung |          |            |    ✓     |           | normal       |
| `purchasing.read`      | freigegebene Bestellungen lesen, ohne Begründung                          |          |            |    ✓     |           | normal       |
| `purchasing.write`     | bestellen, Lieferung und Rechnungsbetrag erfassen                         |          |            |    ✓     |           | normal       |
| `budgets.read`         | Stand aller Budgets lesen, ohne Namen                                     |          |            |          |     ✓     | normal       |
| `budgets.write`        | Budgets und Zuständigkeiten pflegen                                       |          |            |          |     ✓     | privileged   |
| `budgets.export`       | Budgetstand als CSV ohne Namen; Bestellbeleg einzeln und erst ab `closed` |          |            |          |     ✓     | privileged   |

### Wer sieht eine Bestellung in welchem Zustand

| Zustand                   | Bestellende Person          | Freigebende des Budgets  | Einkauf                               | Finanzen                 | Status |
| ------------------------- | --------------------------- | ------------------------ | ------------------------------------- | ------------------------ | ------ |
| `draft`                   | lesen, ändern               | nie                      | nie                                   | nie                      | Im Test |
| `completing`              | lesen, zurückziehen         | nie                      | ergänzen, ohne `reason`               | nie                      | Im Test |
| `submitted`               | lesen, zurückziehen         | lesen, entscheiden       | nie                                   | nur Betrag im Budget     | Im Test |
| `returned`                | lesen, ändern, zurückziehen | lesen, wenn die Rückfrage von ihnen kam | nie                                   | nie                      | Im Test |
| `rejected`, `withdrawn`   | lesen                       | nur, wer entschieden hat | nie                                   | nie                      | Im Test |
| `approved` bis `received` | lesen, Lieferung bestätigen | lesen                    | bearbeiten, stornieren, ohne `reason` | nur Betrag im Budget     | Im Test |
| `closed`, `cancelled`     | lesen                       | lesen                    | lesen, ohne `reason`                  | Bestellbeleg ab `closed` | Im Test |

Endet eine Zuordnung zum Budget, endet auch der Zugriff auf dessen Bestellungen. Kommt die Rückfrage vom Einkauf, sehen die
Freigebenden die Bestellung nicht, weil sie nur die Endfassung erhalten (SH14).

Restrisiko zu SH9: Wer Preise im Warenkorb ändert und den Hinweis «Budget reicht nicht» beobachtet, kann den verfügbaren Betrag
eines Budgets herausfinden. Status: Offen

### Funktionstrennung

| Regel                                                                                                                                                                                                   | Verbindlichkeit    | Status |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------ | ------ |
| Wer eine Bestellung eingereicht oder freigegeben hat, erfasst nicht ihren Rechnungsbetrag                                                                                                               | EMPFOHLEN          | Im Test |
| Wer im Einkauf beim Lieferanten bestellt hat, erfasst höchstens eines von Lieferung und Rechnungsbetrag; das andere macht eine andere Person. Die Lieferung bestätigt in der Regel, wer die Ware wollte | EMPFOHLEN          | Im Test |
| Wer einem Budget zugeordnet ist, ändert weder dessen Kredit noch dessen Zuständigkeiten. Niemand ordnet sich selbst zu                                                                                  | EMPFOHLEN          | Offen  |
| Niemand gibt sich selbst eine Rolle (Core E36)                                                                                                                                                          | BESCHLOSSEN (Core) | Offen  |

In kleinen Schulen darf eine Person mehrere Rollen haben; geprüft wird je Bestellung bzw. je Budget.

- Heute hat ein Konto genau eine Rolle (`users.role`). Mehrere Rollen je Konto kommen über die Zuweisungen aus `eduksx/core`,
  nicht über einen eigenen Weg im Shop. **EMPFOHLEN**, Status: Offen

## 5. Datenmodell

Regeln: DB-Standard 1.6 (englische Namen, UUID v7, Beträge als ganze Zahl in Rappen, Enums mit CHECK, `organization_id` überall).
Pflichtspalten nach A3a sind nicht aufgeführt. Klassen: I = intern, P = personenbezogen.

| Tabelle                      | Eine Zeile ist                                        | Wichtige Felder                                                                                                                                                                                              | Klasse | Status |
| ---------------------------- | ----------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------ | ------ |
| `suppliers`                  | ein Lieferant                                         | `name`, `website_url`, `customer_number`, `order_email` (Funktionsadresse), `is_active`                                                                                                                      | I      | Im Test |
| `product_categories`         | eine Kategorie                                        | `name`, `parent_id`, `position`                                                                                                                                                                              | I      | Im Test |
| `vat_rates`                  | ein MWST-Satz mit Gültigkeit                          | `code`, `rate_basis_points`, `valid_from`, `valid_until`                                                                                                                                                     | I      | Im Test |
| `products`                   | ein Artikel des Katalogs                              | `supplier_id`, `category_id`, `article_number`, `name`, `description`, `product_type` (`hardware`, `software`, `accessory`, `teaching_material`), `price_cents`, `vat_code`, `price_checked_on`, `is_active` | I      | Im Test |
| `teaching_materials`         | Angaben zu einem Lehrmittel                           | `product_id`, `isbn`, `subject`, `grade_from`, `grade_until`                                                                                                                                                 | I      | Offen  |
| `teaching_material_statuses` | Zürcher Lehrmittelstatus je Schuljahr                 | `teaching_material_id`, `school_year`, `status` (`mandatory`, `alternative_mandatory`, `other`)                                                                                                              | I      | Offen  |
| `organization_units`         | Schulhaus, Fachschaft oder Klasse                     | `unit_type`, `name`, `school_year`, `platform_id`; befristet, bis `connect` sie liefert                                                                                                                      | I      | Im Test |
| `budgets`                    | ein Budget einer Periode                              | `unit_id`, `name`, `account_code`, `valid_from`, `valid_until`, `amount_cents`                                                                                                                               | I      | Im Test |
| `budget_approvers`           | eine Zuständigkeit                                    | `budget_id`, `user_id`, `level` (`first`, `second`), `valid_from`, `valid_until`                                                                                                                             | P      | Im Test |
| `orders`                     | eine Bestellung                                       | `number`, `requested_by_id`, `budget_id`, `class_unit_id`, `pupil_count`, `delivery_unit_id`, `reason`, `cancel_reason`, `status`, `submitted_at`, `closed_at`, `voucher_filed_at`                           | P      | Im Test |
| `order_items`                | eine Position; `name` ist beim freien Wunsch Freitext | `order_id`, `product_id`, `name`, `quantity`, `cancelled_quantity`, `unit_price_cents`, `vat_rate_basis_points`, `is_free_request`                                                                           | P      | Im Test |
| `order_decisions`            | ein Entscheid, unveränderlich                         | `order_id`, `level`, `decision` (`approved`, `returned`, `rejected`), `decided_by_id`, `reason`, `amount_cents`                                                                                              | P      | Im Test |
| `budget_transfers`           | eine Umbuchung (SH11)                                 | `order_id`, `from_budget_id`, `to_budget_id`, `amount_cents`, `reason`                                                                                                                                       | P      | Offen  |
| `purchase_orders`            | eine Bestellung beim Lieferanten                      | `supplier_id`, `number`, `supplier_reference`, `ordered_on`, `ordered_by_id`                                                                                                                                 | P      | Offen  |
| `purchase_order_items`       | Position darin mit Bezug zur Bestellung               | `purchase_order_id`, `order_item_id`, `quantity`, `unit_price_cents`                                                                                                                                         | I      | Offen  |
| `goods_receipts`             | eine Lieferung bzw. Teillieferung                     | `purchase_order_item_id`, `quantity`, `received_on`, `received_by_id`                                                                                                                                        | P      | Offen  |
| `supplier_invoices`          | ein Rechnungsbetrag                                   | `purchase_order_id`, `budget_id`, `invoice_number`, `invoiced_on`, `amount_cents`; ohne Datei                                                                                                                | I      | Offen  |

- Bei `organization_units` heissen die Arten `school_house`, `department` und `class`; nur Klassen haben ein `school_year`.
- `order_items` führt zusätzlich `per_pupil` und `spare_quantity`, damit sich die Mengen einer Klassenbestellung neu rechnen lassen.
 Ohne `vat_rate_basis_points` ist ein freier Wunsch noch nicht ergänzt. Eine Rückfrage des Einkaufs steht in `order_decisions`
 mit der Stufe `completing`.
- `product_type` kennt vorerst `hardware`, `software` und `accessory`; `teaching_material` kommt mit #22. Der Name von Lieferant und
  Kategorie ist je Schule eindeutig, damit der Import sie findet; Kategorien haben höchstens zwei Ebenen.
- **Budgetstand wird berechnet, nicht gespeichert** (A2 Regel 3): verfügbar = Kredit − reserviert − verbraucht. «Beantragt» steht
  daneben. Damit zwei gleichzeitige Freigaben nicht dasselbe Geld verplanen, sperrt die Freigabe die Zeile des Budgets.
- **Ausnahme zu A2 Regel 7:** `order_items` hält Name, Preis und MWST-Satz als Abbild vom Einreichen, damit eine spätere Änderung im
  Katalog bestehende Bestellungen nicht verändert.
- `organization_id` ist in jeder Beziehung Teil des Fremdschlüssels, damit nie ein Budget einer anderen Schule belastet wird.

## 6. Datenschutz

| Punkt                               | Festlegung                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 | Verbindlichkeit | Status |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------- | ------ |
| Aufgabe und Grundlage               | Beschaffung für den Schulbetrieb und Nachweis der Ausgaben im Finanzhaushalt der Schule. Die gesetzliche Grundlage je Bearbeitung nennt die Fachperson, bevor echte Daten in den Shop kommen                                                                                                                                                                                                                                                                                               | ZU PRÜFEN       | Offen  |
| Betroffene                          | Mitarbeitende: wer bestellt, freigibt, einkauft und annimmt. Von Lernenden nur Klasse und Anzahl. Eine kleine Anzahl zusammen mit einer Begründung kann ein Kind trotzdem bestimmbar machen, darum der Hinweis beim Freitext                                                                                                                                                                                                                                                               | EMPFOHLEN       | Offen  |
| Datenklasse                         | personenbezogen, keine besonderen Personendaten; Schutzbedarf «vertraulich»                                                                                                                                                                                                                                                                                                                                                                                                                | EMPFOHLEN       | Offen  |
| Freitext                            | Betrifft `reason` der Bestellung, Name des freien Wunschs und Gründe bei Entscheid, Storno und Umbuchung. Hinweis am Feld: keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf. Steht dort trotzdem etwas, leert es, wer für das Budget zuständig ist, mit dem Recht `order_texts.erase`: über die Bestellnummer, in jedem Zustand und ohne dabei mehr zu sehen als sonst; der alte Wert verschwindet auch aus der Historie, im Protokoll steht nur, dass geleert wurde | EMPFOHLEN       | Im Test |
| Zugriff                             | nach der Tabelle «Wer sieht eine Bestellung in welchem Zustand» (Kapitel 4); Finanzen sehen Namen nur auf dem Bestellbeleg und bei den Zuständigkeiten                                                                                                                                                                                                                                                                                                                                     | EMPFOHLEN       | Offen  |
| Auswertung                          | nach Budget, Kategorie, Lieferant. Keine Rangliste und kein Filter nach Person ausser «meine». Bei einem Budget mit nur einer bestellenden Person bleibt ein Rückschluss möglich; das steht in der Information an die Mitarbeitenden                                                                                                                                                                                                                                                       | EMPFOHLEN       | Offen  |
| Lieferant                           | erhält Name der Schule, Lieferadresse, Bestellnummer und Positionen; keine Klasse, keine Begründung, keine Namen von Mitarbeitenden                                                                                                                                                                                                                                                                                                                                                        | EMPFOHLEN       | Im Test |
| Protokoll                           | Entscheide, Exporte, Budgetänderungen, Zuständigkeiten, Rollen, «Text entfernen» und Löschläufe im Sicherheitsprotokoll, ohne Freitext; Änderungen in der Historie (Core)                                                                                                                                                                                                                                                                                                                  | EMPFOHLEN       | Offen  |
| Auskunft, Berichtigung, Information | eigene Bestellungen, Entscheide und Zuständigkeiten kommen in den Export «alle Daten einer Person» (#8, Schritt 6). Berichtigt wird vor der Freigabe über Rückfrage, danach mit einem Vermerk. Die Datenschutzerklärung nennt Zweck, Empfänger und Fristen                                                                                                                                                                                                                                 | EMPFOHLEN       | Offen  |
| Folgenabschätzung, Vorabkontrolle   | wird in #4 geklärt und mit diesem Konzept neu beurteilt ([DATENSCHUTZ](DATENSCHUTZ.md) Kapitel 7), spätestens vor dem Echtbetrieb                                                                                                                                                                                                                                                                                                                                                          | OFFEN           | Offen  |

### Fristen

| Daten                                                     | Frist                                                                                                                           | Danach                                                                  | Verbindlichkeit   | Status |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- | ----------------- | ------ |
| Entwürfe und zurückgegebene Bestellungen                  | 90 Tage ohne Änderung, mit Hinweis 14 Tage vorher                                                                               | gelöscht                                                                | EMPFOHLEN         | Offen  |
| Abgelehnte, zurückgezogene, stornierte Bestellungen       | 1 Jahr nach dem letzten Schritt                                                                                                 | gelöscht                                                                | EMPFOHLEN         | Offen  |
| Abgeschlossene Bestellungen, Personenbezug                | 2 Jahre nach Abschluss (SH5); ohne Bestätigung des Bestellbelegs spätestens nach 3 Jahren                                       | Personenbezug entfernt, siehe unten                                     | BESCHLOSSEN (SH5) | Offen  |
| Einkauf, Lieferungen, Entscheide, Umbuchungen             | wie die zugehörige Bestellung; bei einer Sammelbestellung nach der letzten, die darin steht                                     | wie die Bestellung                                                      | OFFEN             | Offen  |
| Eingereicht oder beim Einkauf, ohne Entscheid             | 1 Jahr nach dem letzten Schritt, mit Hinweis 30 Tage vorher                                                                     | gilt als zurückgezogen, danach Frist oben                               | EMPFOHLEN         | Offen  |
| Freigegeben, bestellt oder geliefert, nicht abgeschlossen | 1 Jahr nach dem letzten Schritt erscheint sie beim Einkauf und bei den Zuständigen des Budgets zum Abschliessen oder Stornieren | nach 2 Jahren schliesst «Finanzen» sie ab; dann gilt die passende Frist | EMPFOHLEN         | Offen  |
| Abgeschlossene Bestellungen ohne Namen                    | 10 Jahre ab Abschluss des Rechnungsjahres                                                                                       | gelöscht                                                                | BESCHLOSSEN (SH5) | Offen  |
| Budgets und Rechnungsbeträge                              | 10 Jahre ab Abschluss des Rechnungsjahres                                                                                       | gelöscht                                                                | EMPFOHLEN         | Offen  |
| Zuständigkeiten                                           | 2 Jahre nach ihrem Ende                                                                                                         | gelöscht                                                                | EMPFOHLEN         | Offen  |
| Katalog, Lieferanten                                      | solange in Gebrauch                                                                                                             | inaktiv, dann Papierkorb (B3)                                           | EMPFOHLEN         | Offen  |

**Was belegt ist und was nicht:** Das Staatsarchiv nennt für Buchungsbelege der Gemeinden 10 Jahre ab Abschlussdatum (§ 139
Gemeindegesetz) und empfiehlt, sie danach zu vernichten statt zu archivieren. Bestellungen und Offerten erwähnt es nicht. Ob eine
Bestellung im Shop als Buchungsbeleg gilt und ob ein Archivangebot nach DB-Standard B3 nötig ist, klärt die Fachperson zusammen mit
den Finanzen. **ZU PRÜFEN**, Status: Offen

### Personenbezug entfernen

Ein täglicher Lauf entfernt nach Ablauf der Frist, was auf eine Person zeigt. Das ist die einzige erlaubte Änderung an den sonst
unveränderlichen Entscheiden.

| Ort                                                                      | Was geschieht                                                                                      | Status |
| ------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------- | ------ |
| `orders`                                                                 | `requested_by_id`, `reason`, `cancel_reason`, `class_unit_id` und `pupil_count` leer               | Offen  |
| `order_items`                                                            | `name` eines freien Wunschs durch den festen Text «Freier Wunsch» ersetzt                          | Offen  |
| `order_decisions`                                                        | `decided_by_id` und `reason` leer; Stufe, Entscheid, Betrag und Zeitpunkt bleiben                  | Offen  |
| `purchase_orders`, `goods_receipts`                                      | `ordered_by_id` und `received_by_id` leer                                                          | Offen  |
| `budget_transfers`                                                       | `reason` leer                                                                                      | Offen  |
| alle diese Tabellen, dazu `purchase_order_items` und `supplier_invoices` | `created_by_id` und `updated_by_id` leer                                                           | Offen  |
| `budgets`                                                                | `created_by_id` und `updated_by_id` leer, 2 Jahre nach Ende der Periode                            | Offen  |
| Historie                                                                 | Einträge zu diesen Datensätzen gelöscht. Abweichung von DB-Standard A7 und DB-E15, siehe Kapitel 9 | Offen  |
| Sicherheitsprotokoll                                                     | eigene Fristen aus dem Core, unverändert                                                           | Offen  |
| Löschregister                                                            | Eintrag je Bestellung, damit eine zurückgespielte Sicherung die Namen nicht zurückbringt           | Offen  |

Es bleiben Budget, Stufe und Zeitpunkt. Wer damals ein Schulhaus leitete, lässt sich daraus mit anderem Wissen noch erschliessen; die
Daten gelten darum nicht als anonym und behalten ihren Schutz.

### Bestellbeleg

- Ein PDF mit Positionen, Betrag, Budget und Freigaben (Name, Funktion, Zeitpunkt), ohne Begründung. Ein freier Wunsch erscheint mit
  der Artikelbezeichnung, die der Einkauf in `completing` eingetragen hat.
- Der Shop erzeugt es beim Abruf durch «Finanzen» und speichert es nicht. Jeder Abruf steht im Protokoll.
- «Finanzen» legt es zur Rechnung und bestätigt das im Shop (`voucher_filed_at`). Nach dem Entfernen des Personenbezugs lässt es sich
  nur noch ohne Namen erzeugen.
- Fehlt die Bestätigung, erinnert der Shop ab dem ersten Jahr nach Abschluss. Spätestens 3 Jahre nach Abschluss entfernt er die Namen
  auch ohne sie, mit Ankündigung 30 Tage vorher. **ZU PRÜFEN**, Status: Offen

## 7. Schnittstellen

| Thema        | Festlegung                                                                                                                                          | Verbindlichkeit            | Status |
| ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------- | ------ |
| API          | eigene Bestellungen unter `/api/v1/me/orders`, Freigaben, Einkauf und Budgets unter `/api/v1/org/…`; `Idempotency-Key` ist für Bestellungen Pflicht | BESCHLOSSEN (API-Standard) | In Arbeit |
| API, Schritt 1 | eigene Bestellungen lesen und erfassen (#32); Anmeldung mit der Sitzung aus der Oberfläche, bis EduKSX-Ident steht | EMPFOHLEN | Im Test |
| API, Schritt 2 | Katalog, Schulhäuser und Klassen unter `/api/v1/org/…`, Budgets zum Bestellen unter `/api/v1/me/budgets` ohne Kredit und Stand (#37), nur lesen | EMPFOHLEN | Im Test |
| API, Schritt 3 | Auskunft über die eigenen Daten unter `/api/v1/me/data-export` (#36), sofort statt als Auftrag, nur mit frischer Bestätigung | EMPFOHLEN | Im Test |
| API, weiter | Freigaben, Einkauf und Budgetpflege unter `/api/v1/org/…` | EMPFOHLEN | Offen |
| Ereignisse   | `shop.order.approved`, `shop.order.closed`, `shop.order_item.received`; ohne Namen und Freitext                                                     | EMPFOHLEN                  | Offen  |
| `licence`    | erhält das Ereignis über gelieferte Software mit Artikel und Menge und weist danach selbst zu                                                       | EMPFOHLEN                  | Offen  |
| `connect`    | liefert später Schulhäuser, Klassen und Anzahl; bis dahin pflegt die Schule sie im Shop                                                             | EMPFOHLEN                  | Offen  |
| Finanzsystem | zuerst nur Export als CSV und PDF; Anbindung über EduKSX-Connectors, wenn eine Schule sie braucht                                                   | EMPFOHLEN                  | Offen  |
| E-Mail       | Benachrichtigungen erst, wenn der Versand aus dem Grundgerüst steht; bis dahin Zähler in der Seitenleiste                                           | EMPFOHLEN                  | Offen  |

## 8. Umsetzung in Schritten

Je Schritt ein Issue mit `triage`; umgesetzt wird erst nach Freigabe. Keine neuen Pflicht-Abhängigkeiten vorgesehen. Jede neue
Tabelle erhält einen Zweck in `app/Data/Purposes.php` und einen Platz in `App\Data\PersonalExport`.

| Schritt | Inhalt                                                                     | Braucht      | Issue | Status |
| ------- | -------------------------------------------------------------------------- | ------------ | ----- | ------ |
| 1       | Katalog: Lieferanten, Kategorien, Artikel, MWST-Sätze, Import aus CSV      | –            | #21   | Im Test |
| 2       | Lehrmittel im Katalog mit Lehrmittelstatus                                 | 1, Kapitel 9 | #22   | Offen  |
| 3       | Rollen, Schulhäuser, Fachschaften und Klassen, Budgets mit Zuständigkeiten | –            | #23   | Im Test |
| 4       | Warenkorb, Klassenbestellung, einreichen, «Meine Bestellungen»             | 1, 3         | #24   | Im Test |
| 5       | Freigabe in ein oder zwei Stufen, Budgetstand                              | 4            | #25   | Im Test |
| 6       | Einkauf: Sammelbestellung, Lieferung, Rechnungsbetrag, Bestellbeleg        | 5            | #26   | Im Test |
| 7       | Fristen und Löschläufe, Auskunft, Export, Hilfe mit Bildern                | 6, Kapitel 9 | #27   | Offen  |
| Später  | Anbindung an `connect`, `licence` und Finanzsystem, Benachrichtigungen     | –            | –     | Offen  |

**Tests, die jeder Schritt mitbringt:** Trennung mit zwei Schulen, jedes Recht einzeln, unerlaubte Zustandswechsel, Barrierefreiheit.
Schritt 5 zusätzlich: eigene Bestellung, dieselbe Person für beide Stufen, zwei gleichzeitige Freigaben auf dasselbe Budget, Betrag
genau an der Grenze.

## 9. Zu entscheiden in EduKSX-Architektur

Bis zum Entscheid gilt das Architekturkonzept unverändert.

| Punkt                                                                            | Warum                                                              | Braucht es für  | Status |
| -------------------------------------------------------------------------------- | ------------------------------------------------------------------ | --------------- | ------ |
| Lehrmittel im Shop (SH1)                                                         | die Modulübersicht nennt für `shop` nur Hard- und Software         | Schritt 2       | Offen  |
| Personenbezug aus Historie und Entscheiden entfernen, solange das Objekt besteht | DB-Standard A7 und DB-E15 löschen die Historie erst mit dem Objekt | Schritt 7 (SH5) | Offen  |
| API mit der Sitzung der Oberfläche, bis EduKSX-Ident steht (#32) | API-Standard C1 und C6 sehen für die API keine Cookies vor; EduKSX-Time macht es gleich | Echtbetrieb | Offen |
| Auskunft über die API sofort statt als Auftrag mit `202` und Download während 7 Tagen (#36) | API-Standard C9 verlangt einen Auftrag; eine bereitgelegte Datei wäre eine zweite Kopie aller Personendaten auf dem Server | Echtbetrieb | Offen |

## 10. Grundlagen

- [Modulübersicht](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md),
  [KONZEPT-ROLLEN](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ROLLEN.md),
  [DB-Standard](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DB-GUIDELINE.md),
  [API-Standard](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-API-GUIDELINE.md),
  [Rollenkonzept im Core](https://github.com/MarkusKeller8200/EduKSX-Core/blob/main/docs/KONZEPT-ROLLEN.md)
- Staatsarchiv Kanton Zürich: [Bewertungskonzept Unterlagen kommunales Finanz- und Rechnungswesen](https://www.zh.ch/content/dam/zhweb/bilder-dokumente/themen/politik-staat/informationsverwaltung/gemeindearchive-fuehren/bewertungskonzept_unterlagen_kommunales_finanz-und_rechnungswesen.pdf) (abgerufen 24.12.2026)
- Kanton Zürich: [Schwellenwerte im Beschaffungswesen](https://www.zh.ch/de/politik-staat/kanton/kantonale-verwaltung/beschaffung-einkaeufe/hilfsmittel-beratung.html) (abgerufen 24.12.2026)
- Bildungsrat: [Lehrmittelverzeichnis, Ausgabe Schuljahr 2026–2027](https://www.zh.ch/de/bildungsdirektion/generalsekretariat-der-bildungsdirektion/bildungsrat/suche-bildungsratsbeschluesse/2025-brb-17.html)
- ESTV: [MWST-Steuersätze](https://www.estv.admin.ch/de/mwst-steuersaetze-schweiz) (abgerufen 24.12.2026)

## 11. Verlauf

- 2026-12-24: Entwurf angelegt und als Plan unabhängig auf Datenschutz geprüft. Erster Entwurf: «nicht freigeben». Nachprüfung der
  überarbeiteten Fassung: «mit Auflagen»; die Auflagen sind eingearbeitet, danach nicht nochmals geprüft. Offen bleiben die
  gesetzliche Grundlage (Kapitel 6) und die Punkte in Kapitel 9.
- 2026-12-24: SH1 bis SH5 per Kachel entschieden («Übernehmen, aber mit Lehrmitteln»); Issues #21 bis #27 angelegt.
- 2026-12-25: API für eigene Bestellungen umgesetzt (#32); #36 und #37 mit `triage` angelegt.
- 2026-12-25: Katalog und Auswahl über die API umgesetzt (#37).
- 2026-12-25: Auskunft über die API umgesetzt (#36).
