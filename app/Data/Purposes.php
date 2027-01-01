<?php

namespace App\Data;

/**
 * Zweck, Grundlage, Geltungsbereich, Empfänger und Löschfrist je Tabelle (DB-Standard B9). Daraus entsteht
 * docs/DATENSCHUTZ-VERZEICHNIS.md (php artisan shop:datenschutz-verzeichnis); eine Tabelle ohne Zweck lässt den Test
 * scheitern. «ZU PRÜFEN» klärt die Schule bzw. die Fachperson, nicht der Code.
 */
final class Purposes
{
    /** @return array<string, array{purpose: string, basis: string, scope: string, subjects: string, recipients: string, retention: string, tables: list<string>, operations: list<string>}> */
    public static function all(): array
    {
        $security = 'Aufgabe der Schule: Informationen und Zugänge schützen (Informationssicherheit nach IDG); genaue Bestimmung ZU PRÜFEN';
        $years = intdiv((int) config('eduksx.security_log.retention.roles'), 365);

        return [
            'access' => [
                'purpose' => 'Konten führen und nur berechtigte Personen anmelden',
                'basis' => $security,
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende mit einem Konto',
                'recipients' => 'eigene Person; Administration der Schule ohne Angaben zu den Passkeys (nur ob einer besteht) und ohne Zeitpunkte der Anmeldung',
                'retention' => 'Konto und Passkeys bis zum Löschen des Kontos, Frist nach einem Austritt ZU PRÜFEN; Einrichtungslink '.config('shop.accounts.activation_hours').' Stunden; Sitzung '.config('session.lifetime').' Minuten nach der letzten Aktivität',
                'tables' => ['organizations', 'users', 'account_setups', 'auth_passkeys', 'sessions'],
                'operations' => ['anmelden', 'bestätigen', 'sperren', 'freigeben', 'Auskunft erstellen'],
            ],
            'history' => [
                'purpose' => 'Änderungen an Konten, an der Schule, an Budgets, Bestellungen und am Katalog nachvollziehen',
                'basis' => $security,
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende mit einem Konto',
                'recipients' => 'eigene Person über die Auskunft; Administration nur in einer Auskunft auf Gesuch',
                'retention' => 'solange das Objekt besteht (DB-E15); zu Bestellungen erst ab dem Einreichen',
                'tables' => ['data_changes'],
                'operations' => ['schreiben', 'Auskunft erstellen'],
            ],
            'security_log' => [
                'purpose' => 'Missbrauch erkennen und Vorfälle klären, nicht Verhalten beurteilen',
                'basis' => $security,
                'scope' => 'Organisation bzw. Instanz',
                'subjects' => 'Mitarbeitende mit einem Konto',
                'recipients' => 'eigene Person über die Auskunft; Administration nur in einer Auskunft auf Gesuch, ohne Anmeldungen und eigene Handlungen; Betrieb bei einem Vorfall',
                'retention' => config('eduksx.security_log.retention_days')." Tage; Änderungen an Konten und Zuständigkeiten sowie Auskünfte {$years} Jahre (DB-E15, ZU PRÜFEN)",
                'tables' => ['security_events', 'security_holds', 'security_hold_entries', 'security_hold_requests', 'security_target_ends', 'security_closed_organizations', 'command_requests'],
                'operations' => ['schreiben', 'Auskunft erstellen', 'nach Frist leeren'],
            ],
            'budgets' => [
                'purpose' => 'Kredite der Schulhäuser und Fachschaften führen und festhalten, wer Ausgaben freigibt',
                'basis' => 'Finanzhaushalt der Schule; genaue Bestimmung ZU PRÜFEN',
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende, die für ein Budget zuständig sind oder etwas angelegt oder geändert haben; von Klassen nur Name und Schuljahr',
                'recipients' => 'Finanzen: alle Budgets mit den Namen der Zuständigen, zum Zuordnen die Namen der aktiven Konten; Zuständige: eigene Budgets ohne andere Namen; alle, die bestellen: wer für ein laufendes Budget freigibt; eigene Person und Administration über die Auskunft',
                'retention' => 'Zuständigkeiten 2 Jahre nach ihrem Ende; Budgets 10 Jahre nach dem Rechnungsjahr, wer sie angelegt oder geändert hat 2 Jahre nach Ende der Periode; Schulhäuser, Fachschaften und Klassen solange in Gebrauch (alles ZU PRÜFEN); Löschen folgt mit #27',
                'tables' => ['organization_units', 'budgets', 'budget_approvers'],
                'operations' => ['anzeigen', 'anlegen', 'ändern', 'Person zuordnen', 'Zuständigkeit beenden', 'Auskunft erstellen'],
            ],
            'orders' => [
                'purpose' => 'Hard- und Software für die Schule bestellen und nachweisen, wer was entschieden hat',
                'basis' => 'Aufgabe der Schule: Material beschaffen und Ausgaben nachweisen; genaue Bestimmung ZU PRÜFEN',
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende, die bestellen, entscheiden, einkaufen oder eine Lieferung bestätigen; von Lernenden nur Klasse und Anzahl',
                'recipients' => 'eigene Person: eigene Bestellungen ohne Namen der Entscheidenden; Zuständige: eingereichte, zurückgegebene und freigegebene Bestellungen ihrer Budgets mit Namen, abgelehnte und zurückgezogene nur, wer entschieden hat; Finanzen: Summen je Budget und ab dem Abschluss den Bestellbeleg mit den Namen der Freigebenden, jeder Abruf protokolliert; Einkauf: Bestellungen mit einem freien Wunsch, bis er ergänzt ist, und freigegebene Positionen, ohne Begründung und Klasse; wer bestellt hat, nur zur Übergabe bis zum Rechnungsbetrag; Lieferant: Name und Adresse der Schule, Lieferort, Nummer und Positionen, keine Namen; Administration wie der Einkauf, alles Weitere nur in einer Auskunft auf Gesuch, ohne Entwürfe und Freitexte',
                'retention' => 'Entwürfe und Rückfragen 90 Tage ohne Änderung; zurückgezogene, abgelehnte und stornierte Bestellungen 1 Jahr; ohne Entscheid 1 Jahr, dann gelten sie als zurückgezogen; abgeschlossene mit Personenbezug 2 Jahre, danach ohne Namen bis 10 Jahre nach dem Rechnungsjahr (SH5, ZU PRÜFEN); Löschen folgt mit #27; Schlüssel der API mit der Antwort 24 Stunden',
                'tables' => ['orders', 'order_items', 'order_decisions', 'purchase_orders', 'purchase_order_items', 'goods_receipts', 'supplier_invoices', 'idempotency_keys'],
                'operations' => ['anzeigen', 'in den Warenkorb legen', 'einreichen', 'über die API lesen und einreichen', 'zurückziehen', 'nochmals bestellen', 'freien Wunsch ergänzen', 'freigeben', 'ablehnen', 'Rückfrage stellen', 'Text entfernen', 'beim Lieferanten bestellen', 'neue Freigabe verlangen', 'stornieren', 'Lieferung bestätigen', 'Rechnungsbetrag erfassen', 'Bestellbeleg abrufen', 'Warenkorb leeren', 'Auskunft erstellen'],
            ],
            'catalog' => [
                'purpose' => 'Katalog führen, aus dem Mitarbeitende Hard- und Software für die Schule wählen',
                'basis' => 'Aufgabe der Schule: Material beschaffen; genaue Bestimmung ZU PRÜFEN',
                'scope' => 'Organisation',
                'subjects' => 'keine vorgesehen; Mitarbeitende des Einkaufs nur als Person, die angelegt oder geändert hat',
                'recipients' => 'alle mit einem Konto der Schule: aktive Artikel mit Lieferant und Preis; Einkauf auch Kundennummer und E-Mail der Lieferanten',
                'retention' => 'solange in Gebrauch, danach inaktiv; Löschen folgt mit #27',
                'tables' => ['suppliers', 'product_categories', 'vat_rates', 'products'],
                'operations' => ['anzeigen', 'suchen', 'anlegen', 'ändern', 'aus einer Datei übernehmen'],
            ],
            'settings' => [
                'purpose' => 'Angaben der Instanz, zum Beispiel das Impressum',
                'basis' => 'Pflicht, die verantwortliche Stelle zu nennen; genaue Bestimmung ZU PRÜFEN',
                'scope' => 'Instanz',
                'subjects' => 'im Impressum genannte Kontaktstellen; Person, die zuletzt geändert hat',
                'recipients' => 'Öffentlichkeit (nur das Impressum); wer zuletzt geändert hat, nur die eigene Person über die Auskunft',
                'retention' => 'bis zur nächsten Änderung',
                'tables' => ['settings'],
                'operations' => ['anzeigen', 'ändern'],
            ],
        ];
    }
}
