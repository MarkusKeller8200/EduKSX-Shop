<?php

namespace App\Data;

use App\Enums\ApprovalLevel;
use App\Enums\Decision;
use App\Enums\DecisionLevel;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\SetupPurpose;
use App\Enums\UnitType;
use App\Enums\VatCode;
use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Database\TableKind;

/**
 * Datenkatalog des Moduls (DB-Standard A3a, A8, B2): je Tabelle Art und Beschreibung, je Spalte Begriff, Datenklasse und
 * Werte. Daraus entstehen Historie, Auskunft und die Prüfungen im Konformitätstest.
 */
final class ShopTables
{
    private const I = DataClass::Internal;

    private const P = DataClass::Personal;

    private const X = DataClass::Secret;

    /** Standardspalten; eine Tabelle kann sie strenger einstufen. */
    private const STANDARD = ['id', 'organization_id', 'user_id', 'created_at', 'updated_at', 'lock_version'];

    /** Wer geändert hat, steht in der Historie nur als `actor_id`: Dort lässt sich der Personenbezug entfernen. */
    private const AUTHORS = ['created_by_id', 'updated_by_id'];

    /**
     * @return array<string, array{kind: TableKind, table: array{0: string, 1: string, 2: string}, columns: array<string, array{0: DataClass, 1: string, 2?: string, 3?: class-string|array<string, string>}>}>
     */
    public static function all(): array
    {
        return [
            'organizations' => ['kind' => TableKind::Main, 'table' => ['Schule', 'eine Zeile je Schule', 'Kopie bis zur Anbindung an EduKSX-Connect'], 'columns' => [
                'name' => [self::I, 'Name der Schule'],
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Connect'],
            ]],
            'users' => ['kind' => TableKind::Organization, 'table' => ['Konto', 'lokale Konten der Schule', 'bis zur Anbindung an EduKSX-Ident'], 'columns' => [
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Ident'],
                'name' => [self::P, 'Name'],
                'email' => [self::P, 'E-Mail', 'Anmeldename; erscheint beim Passkey auf dem Gerät'],
                'password' => [self::X, 'Passwort', 'nur als Hash; nur für das Einrichten eines neuen Passkeys'],
                'role' => [self::I, 'Rolle', 'bestimmt die Rechte', Role::class],
                'recovery_codes' => [self::X, 'Wiederherstellungscodes', 'nur als Hash'],
                'last_login_on' => [self::P, 'Letzte Anmeldung', 'nur das Datum'],
                'disabled_at' => [self::I, 'Gesperrt am'],
            ]],
            'account_setups' => ['kind' => TableKind::Personal, 'table' => ['Einrichtungslink', 'offener Link zum Einrichten eines Passkeys', 'wird mit dem Einrichten oder nach Ablauf gelöscht'], 'columns' => [
                'user_id' => [self::I, 'Person', 'Verweis auf das Konto'],
                'purpose' => [self::I, 'Anlass', 'bestimmt, welcher Nachweis nötig ist', SetupPurpose::class],
                'token_hash' => [self::X, 'Schlüssel des Links', 'nur als Hash'],
                'code_hash' => [self::X, 'Übergebener Code', 'nur als Hash'],
                'expires_at' => [self::I, 'Gültig bis'],
            ]],
            'organization_units' => ['kind' => TableKind::Organization, 'table' => ['Einheit', 'Schulhäuser, Fachschaften und Klassen', 'befristet, bis EduKSX-Connect sie liefert'], 'columns' => [
                'platform_id' => [self::I, 'Plattform-ID', 'Kennung in EduKSX-Connect'],
                'unit_type' => [self::I, 'Art', '', UnitType::class],
                'name' => [self::I, 'Name'],
                'school_year' => [self::I, 'Schuljahr', 'nur bei Klassen, z. B. 2026/27'],
            ]],
            'budgets' => ['kind' => TableKind::Organization, 'table' => ['Budget', 'Kredit eines Schulhauses oder einer Fachschaft für eine Periode', 'gepflegt von den Finanzen'], 'columns' => [
                'unit_id' => [self::I, 'Schulhaus oder Fachschaft'],
                'name' => [self::I, 'Name', 'keine Namen von Personen'],
                'account_code' => [self::I, 'Konto in der Buchhaltung'],
                'valid_from' => [self::I, 'Gültig ab'],
                'valid_until' => [self::I, 'Gültig bis'],
                'amount_cents' => [self::I, 'Kredit', 'in Rappen'],
            ]],
            'budget_approvers' => ['kind' => TableKind::Organization, 'table' => ['Zuständigkeit', 'wer Bestellungen eines Budgets freigibt', 'gepflegt von den Finanzen'], 'columns' => [
                'budget_id' => [self::I, 'Budget'],
                'user_id' => [self::P, 'Person', 'Verweis auf das Konto'],
                'level' => [self::P, 'Stufe', '', ApprovalLevel::class],
                'valid_from' => [self::P, 'Zuständig ab'],
                'valid_until' => [self::P, 'Zuständig bis'],
            ]],
            'suppliers' => ['kind' => TableKind::Organization, 'table' => ['Lieferant', 'Lieferanten der Schule', 'Angaben zur Firma, keine Kontaktpersonen'], 'columns' => [
                'name' => [self::I, 'Name'],
                'website_url' => [self::I, 'Website'],
                'customer_number' => [self::I, 'Kundennummer', 'der Schule beim Lieferanten'],
                'order_email' => [self::I, 'E-Mail für Bestellungen', 'Funktionsadresse, keine persönliche Adresse'],
                'is_active' => [self::I, 'Aktiv', 'inaktiv: Artikel erscheinen nicht im Katalog'],
            ]],
            'product_categories' => ['kind' => TableKind::Organization, 'table' => ['Kategorie', 'Kategorien des Katalogs', 'höchstens zwei Ebenen'], 'columns' => [
                'parent_id' => [self::I, 'Übergeordnete Kategorie'],
                'name' => [self::I, 'Name', 'je Schule eindeutig'],
                'position' => [self::I, 'Reihenfolge'],
            ]],
            'vat_rates' => ['kind' => TableKind::Organization, 'table' => ['MWST-Satz', 'Sätze mit Gültigkeit', 'Grunddaten nach ESTV, danach gepflegt vom Einkauf'], 'columns' => [
                'code' => [self::I, 'Art', '', VatCode::class],
                'rate_basis_points' => [self::I, 'Satz', 'in Basispunkten, 810 sind 8,1 Prozent'],
                'valid_from' => [self::I, 'Gültig ab'],
                'valid_until' => [self::I, 'Gültig bis', 'leer: bis auf Weiteres'],
            ]],
            'products' => ['kind' => TableKind::Organization, 'table' => ['Artikel', 'Artikel des Katalogs', 'von Hand oder aus einer Datei erfasst'], 'columns' => [
                'supplier_id' => [self::I, 'Lieferant'],
                'category_id' => [self::I, 'Kategorie'],
                'article_number' => [self::I, 'Artikelnummer', 'des Lieferanten, je Lieferant eindeutig'],
                'name' => [self::I, 'Name'],
                'description' => [self::I, 'Beschreibung', 'Freitext zum Artikel, keine Namen von Personen'],
                'product_type' => [self::I, 'Art', '', ProductType::class],
                'price_cents' => [self::I, 'Preis', 'in Rappen, inkl. MWST'],
                'vat_code' => [self::I, 'MWST', 'Art des Satzes', VatCode::class],
                'price_checked_on' => [self::I, 'Preis geprüft am'],
                'is_active' => [self::I, 'Aktiv', 'inaktiv: erscheint nicht im Katalog'],
            ]],
            'orders' => ['kind' => TableKind::Organization, 'table' => ['Bestellung', 'Bestellungen der Mitarbeitenden', 'der Entwurf ist der Warenkorb'], 'columns' => [
                'number' => [self::I, 'Bestellnummer', 'vergeben beim ersten Einreichen'],
                'requested_by_id' => [self::P, 'Bestellt von', 'Verweis auf das Konto'],
                'budget_id' => [self::I, 'Budget'],
                'delivery_unit_id' => [self::I, 'Lieferort', 'Schulhaus'],
                'class_unit_id' => [self::P, 'Klasse', 'keine Namen von Kindern'],
                'pupil_count' => [self::P, 'Anzahl Kinder', 'nur zum Rechnen der Mengen'],
                'reason' => [self::P, 'Begründung', 'Freitext; mit Hinweis, keine Namen von Kindern einzutragen'],
                'status' => [self::I, 'Zustand', '', OrderStatus::class],
                'submitted_at' => [self::I, 'Eingereicht am'],
                'round' => [self::I, 'Runde', 'steigt mit jedem Einreichen nach einer Rückfrage'],
                'awaiting_since' => [self::I, 'Wartet auf Freigabe seit'],
                'cancel_reason' => [self::P, 'Grund des Stornos', 'Freitext; mit Hinweis, keine Namen von Kindern einzutragen'],
                'closed_at' => [self::I, 'Abgeschlossen am', 'ab hier läuft die Aufbewahrung'],
                'voucher_filed_at' => [self::I, 'Bestellbeleg abgelegt am', 'bestätigt von den Finanzen; danach bleibt der Rechnungsbetrag'],
            ]],
            'order_items' => ['kind' => TableKind::Organization, 'table' => ['Position', 'Positionen einer Bestellung', 'Name, Preis und Satz sind ein Abbild vom Einreichen'], 'columns' => [
                'order_id' => [self::I, 'Bestellung'],
                'product_id' => [self::I, 'Artikel', 'leer beim freien Wunsch'],
                'name' => [self::P, 'Bezeichnung', 'beim freien Wunsch Freitext'],
                'quantity' => [self::I, 'Menge'],
                'per_pupil' => [self::I, 'Stück je Kind', 'nur bei Klassenbestellungen'],
                'spare_quantity' => [self::I, 'Reserve', 'nur bei Klassenbestellungen'],
                'unit_price_cents' => [self::I, 'Preis je Stück', 'in Rappen, inkl. MWST'],
                'vat_rate_basis_points' => [self::I, 'MWST-Satz', 'in Basispunkten; leer: freier Wunsch noch nicht ergänzt'],
                'is_free_request' => [self::I, 'Freier Wunsch'],
                'cancelled_quantity' => [self::I, 'Storniert', 'Stück, die nicht mehr geliefert werden'],
            ]],
            'purchase_orders' => ['kind' => TableKind::Organization, 'table' => ['Sammelbestellung', 'Bestellungen beim Lieferanten', 'fasst Positionen mehrerer Bestellungen zusammen'], 'columns' => [
                'supplier_id' => [self::I, 'Lieferant'],
                'number' => [self::I, 'Nummer', 'EK, Jahr und fortlaufende Zahl'],
                'supplier_reference' => [self::I, 'Nummer des Lieferanten', 'zum Beispiel aus dem Webshop'],
                'ordered_on' => [self::I, 'Bestellt am'],
                'ordered_by_id' => [self::P, 'Bestellt von', 'Verweis auf das Konto im Einkauf'],
            ]],
            'purchase_order_items' => ['kind' => TableKind::Organization, 'table' => ['Bestellte Position', 'Positionen einer Sammelbestellung', 'jede Position einer Bestellung höchstens einmal'], 'columns' => [
                'purchase_order_id' => [self::I, 'Sammelbestellung'],
                'order_item_id' => [self::I, 'Position der Bestellung'],
                'quantity' => [self::I, 'Menge', 'zum Zeitpunkt der Bestellung'],
                'unit_price_cents' => [self::I, 'Preis je Stück', 'des Lieferanten, in Rappen, inkl. MWST'],
            ]],
            'goods_receipts' => ['kind' => TableKind::Organization, 'table' => ['Lieferung', 'gelieferte Mengen', 'eine Zeile je Teillieferung'], 'columns' => [
                'purchase_order_item_id' => [self::I, 'Bestellte Position'],
                'quantity' => [self::I, 'Menge'],
                'received_on' => [self::I, 'Geliefert am'],
                'received_by_id' => [self::P, 'Bestätigt von', 'Verweis auf das Konto'],
            ]],
            'supplier_invoices' => ['kind' => TableKind::Organization, 'table' => ['Rechnungsbetrag', 'Betrag der Rechnung je Sammelbestellung und Budget', 'ohne Datei; die Rechnung liegt im Finanzsystem'], 'columns' => [
                'purchase_order_id' => [self::I, 'Sammelbestellung'],
                'budget_id' => [self::I, 'Budget'],
                'invoice_number' => [self::I, 'Rechnungsnummer'],
                'invoiced_on' => [self::I, 'Rechnungsdatum'],
                'amount_cents' => [self::I, 'Betrag', 'in Rappen, inkl. MWST'],
            ]],
            'order_decisions' => ['kind' => TableKind::Organization, 'table' => ['Entscheid', 'Rückfragen und Entscheide zu Bestellungen', 'wird nie geändert, höchstens der Grund geleert'], 'columns' => [
                'order_id' => [self::I, 'Bestellung'],
                'level' => [self::I, 'Stufe', '', DecisionLevel::class],
                'decision' => [self::I, 'Entscheid', '', Decision::class],
                'decided_by_id' => [self::P, 'Entschieden von', 'Verweis auf das Konto'],
                'reason' => [self::P, 'Grund', 'Freitext; mit Hinweis, keine Namen von Kindern einzutragen'],
                'amount_cents' => [self::I, 'Betrag', 'in Rappen, zum Zeitpunkt des Entscheids'],
                'round' => [self::I, 'Runde', 'Freigaben gelten nur in der Runde der Bestellung'],
            ]],
            'idempotency_keys' => ['kind' => TableKind::Personal, 'table' => ['Schlüssel der API', 'verhindert doppelte Bestellungen bei wiederholten Anfragen', 'wird nach 24 Stunden gelöscht'], 'columns' => [
                'user_id' => [self::I, 'Person', 'Verweis auf das Konto'],
                'operation' => [self::I, 'Vorgang', 'Methode und Pfad der API'],
                'key' => [self::I, 'Schlüssel', 'vom aufrufenden Programm gewählt'],
                'fingerprint' => [self::X, 'Prüfwert der Anfrage', 'nur als Hash'],
                'order_id' => [self::I, 'Bestellung'],
                'response' => [self::P, 'Antwort', 'Inhalt der Bestellung; leer, sobald jemand einen Text daraus entfernt'],
            ]],
        ];
    }

    /** @return array<string, TableKind> */
    public static function kinds(): array
    {
        return array_map(fn (array $table): TableKind => $table['kind'], self::all());
    }

    /** @return array<string, array<string, DataClass>> */
    public static function classes(): array
    {
        return array_map(fn (array $table): array => array_map(fn (array $column): DataClass => $column[0], $table['columns']) + array_fill_keys(self::AUTHORS, self::P) + array_fill_keys(self::STANDARD, self::I), self::all());
    }

    /** @return array<string, array{table: array{0: string, 1: string, 2: string}, columns: array<string, list<mixed>>}> */
    public static function descriptions(): array
    {
        return array_map(fn (array $table): array => [
            'table' => $table['table'],
            'columns' => array_map(fn (array $column): array => [$column[1], $column[2] ?? '', $column[3] ?? null], $table['columns']),
        ], self::all());
    }
}
