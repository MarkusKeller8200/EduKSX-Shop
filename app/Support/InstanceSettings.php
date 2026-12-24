<?php

namespace App\Support;

use EduKSX\Core\Settings\Settings;

/** Angaben der Betreiberin für das Impressum (KONZEPT-MODULVORLAGE W8), gepflegt unter Administration › System. */
final class InstanceSettings
{
    /** Schlüssel im Formular und auf den Seiten → Bezeichnung */
    public const array IMPRINT = ['operator' => 'Betreiberin', 'address' => 'Anschrift', 'contact' => 'Kontakt', 'privacy_contact' => 'Kontakt für den Datenschutz'];

    public const int MAX_LENGTH = 300;

    public static function define(Settings $settings): void
    {
        foreach (self::IMPRINT as $field => $label) {
            $settings->define("imprint.{$field}", ['type' => 'text', 'label' => $label, 'default' => '', 'group' => 'Impressum', 'max' => self::MAX_LENGTH]);
        }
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
