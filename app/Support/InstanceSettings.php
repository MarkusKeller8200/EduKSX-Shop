<?php

namespace App\Support;

use EduKSX\Core\Settings\Settings;

/** Impressum (KONZEPT-MODULVORLAGE W8) und Grenzen zu Freigabe und Einkauf, gepflegt unter Administration › System. */
final class InstanceSettings
{
    /** Schlüssel im Formular und auf den Seiten → Bezeichnung */
    public const array IMPRINT = ['operator' => 'Betreiberin', 'address' => 'Anschrift', 'contact' => 'Kontakt', 'privacy_contact' => 'Kontakt für den Datenschutz'];

    public const int MAX_LENGTH = 300;

    /** Grenzen zu Freigabe und Einkauf (SH2, SH12, SH15), in Rappen oder Prozent: Feld → Bezeichnung, Vorgabe, Höchstwert */
    public const array LIMITS = [
        'second_approval_cents' => ['Zweite Freigabe ab', 100_000, 100_000_000],
        'price_rise_percent' => ['Neue Freigabe: teurer um mehr als (Prozent)', 10, 100],
        'price_rise_cents' => ['Neue Freigabe: und um mehr als', 5_000, 100_000_000],
        'tender_hint_cents' => ['Hinweis zum Vergaberecht ab', 10_000_000, 100_000_000],
    ];

    public static function define(Settings $settings): void
    {
        foreach (self::IMPRINT as $field => $label) {
            $settings->define("imprint.{$field}", ['type' => 'text', 'label' => $label, 'default' => '', 'group' => 'Impressum', 'max' => self::MAX_LENGTH]);
        }
        foreach (self::LIMITS as $field => [$label, $default, $max]) {
            $settings->define("orders.{$field}", ['type' => 'int', 'label' => $label, 'default' => $default, 'group' => 'Bestellungen', 'min' => 0, 'max' => $max]);
        }
    }

    /** @param  key-of<self::LIMITS>  $field */
    public static function limit(string $field): int
    {
        return app(Settings::class)->int("orders.{$field}");
    }

    /** @param  array<key-of<self::LIMITS>, int>  $limits */
    public static function setLimits(array $limits, string $actorId): void
    {
        app(Settings::class)->set(array_combine(array_map(fn (string $field): string => "orders.{$field}", array_keys($limits)), array_values($limits)), $actorId);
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
