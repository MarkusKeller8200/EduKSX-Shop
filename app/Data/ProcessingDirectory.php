<?php

namespace App\Data;

use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Data\Purposes as CorePurposes;

/** Teil «Bearbeitungen» von docs/DATENSCHUTZ-VERZEICHNIS.md, erzeugt aus den Zwecken und dem Datenkatalog (B9). */
final class ProcessingDirectory
{
    public const PATH = 'docs/DATENSCHUTZ-VERZEICHNIS.md';

    private const START = '<!-- erzeugt: php artisan shop:datenschutz-verzeichnis -->';

    private const END = '<!-- /erzeugt -->';

    /** Datei mit nachgeführtem Teil; der Text ausserhalb der Marken bleibt. */
    public static function render(string $document): string
    {
        $start = strpos($document, self::START);
        $end = strpos($document, self::END);
        if ($start === false || $end === false || $end < $start) {
            throw new \RuntimeException('Marken fehlen in '.self::PATH);
        }

        return substr($document, 0, $start + strlen(self::START))."\n\n".self::markdown()."\n".substr($document, $end);
    }

    private static function markdown(): string
    {
        $parts = [];
        foreach (CorePurposes::map() as $key => $purpose) {
            $lines = ["### {$purpose['purpose']} (`{$key}`)", '', '| Angabe | Inhalt |', '| --- | --- |'];
            foreach (['Grundlage' => 'basis', 'Geltungsbereich' => 'scope', 'Betroffene' => 'subjects', 'Empfänger' => 'recipients', 'Löschfrist' => 'retention'] as $label => $field) {
                $lines[] = "| {$label} | {$purpose[$field]} |";
            }
            $lines[] = '| Vorgänge | '.implode(', ', $purpose['operations']).' |';
            array_push($lines, '', '| Tabelle | Inhalt | Höchste Datenklasse | Stufe Kanton Zürich |', '| --- | --- | --- | --- |');
            foreach ($purpose['tables'] as $table) {
                // Die Sitzungen gehören dem Framework und stehen nicht im Datenkatalog
                $isFramework = in_array($table, DataClasses::FRAMEWORK, true);
                $class = $isFramework ? DataClass::Personal : CorePurposes::highestClass($table);
                $lines[] = "| `{$table}` | ".($isFramework ? 'Sitzung mit IP-Adresse und Browser' : (Descriptions::table($table)[0] ?? ''))." | {$class->label()} | {$class->zhLevel()->label()} |";
            }
            $parts[] = implode("\n", $lines)."\n";
        }

        return implode("\n", $parts);
    }
}
