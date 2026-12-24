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
                'purpose' => 'Änderungen an Konten, an der Schule und am Katalog nachvollziehen',
                'basis' => $security,
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende mit einem Konto',
                'recipients' => 'eigene Person über die Auskunft; Administration nur in einer Auskunft auf Gesuch',
                'retention' => 'solange das Objekt besteht (DB-E15)',
                'tables' => ['data_changes'],
                'operations' => ['schreiben', 'Auskunft erstellen'],
            ],
            'security_log' => [
                'purpose' => 'Missbrauch erkennen und Vorfälle klären, nicht Verhalten beurteilen',
                'basis' => $security,
                'scope' => 'Organisation bzw. Instanz',
                'subjects' => 'Mitarbeitende mit einem Konto',
                'recipients' => 'eigene Person über die Auskunft; Administration nur in einer Auskunft auf Gesuch, ohne Anmeldungen und eigene Handlungen; Betrieb bei einem Vorfall',
                'retention' => config('eduksx.security_log.retention_days')." Tage; Änderungen an Konten und Auskünfte {$years} Jahre (DB-E15, ZU PRÜFEN)",
                'tables' => ['security_events', 'security_holds', 'security_hold_entries', 'security_hold_requests', 'security_target_ends'],
                'operations' => ['schreiben', 'Auskunft erstellen', 'nach Frist leeren'],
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
