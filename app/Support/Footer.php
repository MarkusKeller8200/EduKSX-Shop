<?php

namespace App\Support;

/** Angaben für die Fusszeile jeder Seite mit den Pflichtlinks (KONZEPT-MODULVORLAGE W1–W13). */
final class Footer
{
    /** @return array<string, mixed> */
    public static function props(): array
    {
        $current = AppVersion::current();

        return [
            'version' => $current['version'],
            'stage' => $current['stage'],
            'build' => $current['stage'] === 'stabil' ? null : $current['build'],
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'sourceUrl' => self::sourceUrl($current['stage']),
            'issuesUrl' => self::address('issues'),
            'links' => [
                ['label' => 'Impressum', 'href' => '/impressum'],
                ['label' => 'KI', 'href' => '/ki'],
                ['label' => 'Entwickler', 'href' => '/entwickler'],
                ['label' => 'API', 'href' => '/api/docs'],
                ['label' => 'Daten: nicht freigegeben', 'href' => '/rechtliches#daten'],
                ['label' => 'Sitemap', 'href' => '/sitemap'],
                ...self::external('Projektseite', 'pages'),
                ...self::external('Ko-fi', 'sponsor'),
            ],
        ];
    }

    /** Quellcode der laufenden Version (AGPL-3.0 §13); ohne Build gibt es auf «dev» noch kein Tag. */
    private static function sourceUrl(string $stage): string
    {
        $ref = AppVersion::build() ?? ($stage === 'dev' ? 'main' : 'v'.AppVersion::release());

        return rtrim((string) config('shop.footer.repository'), '/').'/tree/'.$ref;
    }

    /** Adresse aus den Einstellungen der Instanz; leer oder ohne https entfällt der Link. */
    private static function address(string $key): ?string
    {
        $url = trim((string) config("shop.footer.{$key}"));

        return str_starts_with($url, 'https://') ? $url : null;
    }

    /** @return list<array{label: string, href: string, external: true}> */
    private static function external(string $label, string $key): array
    {
        $url = self::address($key);

        return $url !== null ? [['label' => $label, 'href' => $url, 'external' => true]] : [];
    }
}
