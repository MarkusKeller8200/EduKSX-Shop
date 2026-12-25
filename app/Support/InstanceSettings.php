<?php

namespace App\Support;

use EduKSX\Core\Settings\Settings;

/** Impressum (KONZEPT-MODULVORLAGE W8) und Grenze der zweiten Freigabe, gepflegt unter Administration › System. */
final class InstanceSettings
{
    /** Schlüssel im Formular und auf den Seiten → Bezeichnung */
    public const array IMPRINT = ['operator' => 'Betreiberin', 'address' => 'Anschrift', 'contact' => 'Kontakt', 'privacy_contact' => 'Kontakt für den Datenschutz'];

    public const int MAX_LENGTH = 300;

    /** Ab diesem Betrag gibt eine zweite Person frei (SH2). */
    private const string APPROVAL_LIMIT = 'orders.second_approval_cents';

    public static function define(Settings $settings): void
    {
        foreach (self::IMPRINT as $field => $label) {
            $settings->define("imprint.{$field}", ['type' => 'text', 'label' => $label, 'default' => '', 'group' => 'Impressum', 'max' => self::MAX_LENGTH]);
        }
        $settings->define(self::APPROVAL_LIMIT, ['type' => 'int', 'label' => 'Zweite Freigabe ab (Rappen)', 'default' => 100_000, 'group' => 'Bestellungen', 'min' => 0, 'max' => 100_000_000]);
    }

    public static function approvalLimit(): int
    {
        return app(Settings::class)->int(self::APPROVAL_LIMIT);
    }

    public static function setApprovalLimit(int $cents, string $actorId): void
    {
        app(Settings::class)->set([self::APPROVAL_LIMIT => $cents], $actorId);
    }

    /** @return array{operator: string, address: string, contact: string, privacy_contact: string} */
    public static function imprint(): array
    {
        $settings = app(Settings::class);

        return [
            'operator' => $settings->string('imprint.operator'),
            'address' => $settings->string('imprint.address'),
            'contact' => $settings->string('imprint.contact'),
            'privacy_contact' => $settings->string('imprint.privacy_contact'),
        ];
    }
}
