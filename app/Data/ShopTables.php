<?php

namespace App\Data;

use App\Enums\Role;
use App\Enums\SetupPurpose;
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

    /** Standardspalten, deren Klasse in allen Tabellen gleich ist. */
    private const STANDARD = ['id', 'organization_id', 'user_id', 'created_at', 'created_by_id', 'updated_at', 'updated_by_id', 'lock_version'];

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
        return array_map(fn (array $table): array => array_fill_keys(self::STANDARD, self::I) + array_map(fn (array $column): DataClass => $column[0], $table['columns']), self::all());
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
