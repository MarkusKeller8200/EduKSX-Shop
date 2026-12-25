<?php

namespace App\Support;

/**
 * Kleines PDF aus Text und Tabellen, A4 hoch, mit der Standardschrift Helvetica. Genügt für Bestellungen und Belege und
 * spart eine Bibliothek. Zeichen ausserhalb von Windows-1252 erscheinen als «?».
 */
final class PdfDocument
{
    private const float WIDTH = 595.28;

    private const float HEIGHT = 841.89;

    private const float MARGIN = 56.0;

    /** Breiten der Zeichen 32 bis 126 in Tausendsteln der Schriftgrösse (Adobe-Metrik von Helvetica) */
    private const array WIDTHS = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];

    /** @var list<string> Inhalt der fertigen Seiten */
    private array $pages = [];

    /** Inhalt der laufenden Seite */
    private string $page = '';

    private float $y = self::MARGIN;

    public function __construct(private readonly string $title) {}

    public function heading(string $text): self
    {
        return $this->paragraph($text, 16, true)->space(4);
    }

    public function subheading(string $text): self
    {
        $this->space(10);
        // die Überschrift bleibt bei der ersten Zeile danach
        $this->ensure(60);

        return $this->paragraph($text, 11.5, true)->space(2);
    }

    public function paragraph(string $text, float $size = 10, bool $isBold = false): self
    {
        foreach (self::wrap($text, self::WIDTH - 2 * self::MARGIN, $size, $isBold) as $line) {
            $this->ensure($size * 1.4);
            $this->y += $size * 1.4;
            $this->write($line, self::MARGIN, $this->y, $size, $isBold);
        }

        return $this;
    }

    public function space(float $points): self
    {
        $this->y += $points;

        return $this;
    }

    /**
     * Tabelle; der Kopf wiederholt sich auf jeder Seite, lange Texte brechen um.
     *
     * @param  list<array{string, float, bool}>  $columns  Titel, Anteil an der Breite, rechtsbündig
     * @param  list<list<string>>  $rows
     */
    public function table(array $columns, array $rows): self
    {
        $total = array_sum(array_column($columns, 1));
        $scale = (self::WIDTH - 2 * self::MARGIN) / $total;
        $this->ensure(50);
        $this->row($columns, array_column($columns, 0), $scale, true);
        foreach ($rows as $row) {
            $this->row($columns, $row, $scale, false);
        }

        return $this->space(6);
    }

    public function output(): string
    {
        $pages = [...$this->pages, $this->page];
        $count = count($pages);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R /Lang (de-CH) /ViewerPreferences << /DisplayDocTitle true >> >>',
            2 => '<< /Type /Pages /Count '.$count.' /Kids ['.implode(' ', array_map(fn (int $i): string => (6 + 2 * $i).' 0 R', range(0, $count - 1))).'] >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            5 => '<< /Title ('.self::escape(self::encode($this->title)).') >>',
        ];
        foreach ($pages as $i => $content) {
            $content .= self::text(self::encode($this->title), self::MARGIN, 32, 8, false).self::text(self::encode('Seite '.($i + 1)." von {$count}"), self::WIDTH - self::MARGIN - 60, 32, 8, false);
            $objects[6 + 2 * $i] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::WIDTH.' '.self::HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.(7 + 2 * $i).' 0 R >>';
            $objects[7 + 2 * $i] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";
        }
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = '';
        foreach ($objects as $number => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }
        $start = strlen($pdf);
        $size = count($objects) + 1;

        return $pdf."xref\n0 {$size}\n0000000000 65535 f \n{$offsets}trailer\n<< /Size {$size} /Root 1 0 R /Info 5 0 R >>\nstartxref\n{$start}\n%%EOF\n";
    }

    /**
     * @param  list<array{string, float, bool}>  $columns
     * @param  list<string>  $cells
     */
    private function row(array $columns, array $cells, float $scale, bool $isHeader): void
    {
        $lines = [];
        foreach ($columns as $i => [, $width]) {
            $lines[$i] = self::wrap($cells[$i] ?? '', $width * $scale - 8, 9, $isHeader);
        }
        $height = max(1, ...array_map(count(...), $lines)) * 12 + 6;
        if (! $isHeader && $this->y + $height > self::HEIGHT - self::MARGIN) {
            $this->newPage();
            $this->row($columns, array_column($columns, 0), $scale, true);
        }
        $x = self::MARGIN;
        foreach ($columns as $i => [, $width, $isRight]) {
            foreach ($lines[$i] as $n => $line) {
                $left = $isRight ? $x + $width * $scale - 8 - self::width($line, 9, false) : $x;
                $this->write($line, $left, $this->y + 12 * ($n + 1), 9, $isHeader);
            }
            $x += $width * $scale;
        }
        $this->y += $height;
        $line = self::HEIGHT - $this->y + 1;
        $this->page .= sprintf("%.2F w %.2F %.2F m %.2F %.2F l S\n", $isHeader ? 0.8 : 0.3, self::MARGIN, $line, self::WIDTH - self::MARGIN, $line);
    }

    private function ensure(float $height): void
    {
        if ($this->y + $height > self::HEIGHT - self::MARGIN) {
            $this->newPage();
        }
    }

    private function newPage(): void
    {
        $this->pages[] = $this->page;
        $this->page = '';
        $this->y = self::MARGIN;
    }

    private function write(string $text, float $x, float $y, float $size, bool $isBold): void
    {
        $this->page .= self::text($text, $x, self::HEIGHT - $y, $size, $isBold);
    }

    private static function text(string $text, float $x, float $y, float $size, bool $isBold): string
    {
        return sprintf("BT /F%d %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $isBold ? 2 : 1, $size, $x, $y, self::escape($text));
    }

    /** @return non-empty-list<string> Zeilen in Windows-1252 */
    private static function wrap(string $text, float $width, float $size, bool $isBold): array
    {
        $lines = [];
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $text)) as $part) {
            $line = '';
            foreach (explode(' ', self::encode($part)) as $word) {
                $next = $line === '' ? $word : "{$line} {$word}";
                if (self::width($next, $size, $isBold) <= $width) {
                    $line = $next;

                    continue;
                }
                if ($line !== '') {
                    $lines[] = $line;
                }
                // ein Wort, das allein zu lang ist, wird getrennt
                while (self::width($word, $size, $isBold) > $width && strlen($word) > 1) {
                    $length = max(1, (int) floor(strlen($word) * $width / self::width($word, $size, $isBold)) - 1);
                    $lines[] = substr($word, 0, $length);
                    $word = substr($word, $length);
                }
                $line = $word;
            }
            $lines[] = $line;
        }

        return $lines;
    }

    private static function width(string $text, float $size, bool $isBold): float
    {
        $sum = 0;
        foreach (unpack('C*', $text) ?: [] as $code) {
            $sum += self::WIDTHS[$code - 32] ?? ($code === 0x92 ? 222 : 600);
        }

        return $sum * $size / 1000 * ($isBold ? 1.08 : 1);
    }

    private static function encode(string $text): string
    {
        // geschützte schmale Leerzeichen aus Beträgen gibt es in Windows-1252 nicht
        $text = str_replace(["\u{202F}", "\u{00A0}"], ' ', (string) preg_replace('/[\x00-\x08\x0B-\x1F]/', '', $text));

        return (string) mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    private static function escape(string $text): string
    {
        return addcslashes($text, '\\()');
    }
}
