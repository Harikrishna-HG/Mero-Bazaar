<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight dependency-free PDF 1.4 generator using built-in PDF Type1 fonts.
 * Produces valid multi-page documents with exact cross-reference byte offsets.
 */
class SimplePdf
{
    private const PAGE_WIDTH = 595.28; // A4 points

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN = 45.0;

    /** @var array<int, array<int, string>> */
    private array $pages = [[]];

    private float $y;

    private string $title;

    public function __construct(string $title = 'Mero Bazaar Document')
    {
        $this->title = $title;
        $this->y = self::PAGE_HEIGHT - self::MARGIN;
    }

    public static function make(string $title = 'Mero Bazaar Document'): self
    {
        return new self($title);
    }

    public function text(string $text, float $size = 10, bool $bold = false, string $align = 'left', array $rgb = [0.1, 0.12, 0.18]): self
    {
        $clean = $this->normalizeText($text);
        $fontKey = $bold ? 'F2' : 'F1';
        $maxWidthChars = max(10, (int) floor((self::PAGE_WIDTH - 2 * self::MARGIN) / ($size * 0.52)));
        $lines = $this->wrapLine($clean, $maxWidthChars);

        foreach ($lines as $line) {
            $this->ensureSpace($size * 1.45);
            [$r, $g, $b] = $rgb;
            $x = self::MARGIN;
            if ($align === 'right') {
                $x = self::PAGE_WIDTH - self::MARGIN - $this->approxWidth($line, $size);
            } elseif ($align === 'center') {
                $x = (self::PAGE_WIDTH - $this->approxWidth($line, $size)) / 2;
            }

            $this->write(sprintf(
                'BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET',
                $fontKey,
                $size,
                $r,
                $g,
                $b,
                max(self::MARGIN, $x),
                $this->y,
                $this->escape($line),
            ));
            $this->y -= ($size * 1.45);
        }

        return $this;
    }

    public function heading(string $text): self
    {
        return $this->text($text, 20, true, 'left', [0.08, 0.16, 0.38]);
    }

    public function subheading(string $text): self
    {
        $this->spacer(4);

        return $this->text($text, 12, true, 'left', [0.08, 0.16, 0.38]);
    }

    public function keyValue(string $label, string $value): self
    {
        $labelW = $this->approxWidth($this->normalizeText($label), 10);
        $this->ensureSpace(16);

        $this->write(sprintf('BT /F2 10 Tf 0.2 0.2 0.25 rg %.2F %.2F Td (%s) Tj ET', self::MARGIN, $this->y, $this->escape($this->normalizeText($label))));
        $valueX = min(self::MARGIN + 150, self::MARGIN + $labelW + 12);
        $this->write(sprintf('BT /F1 10 Tf 0.1 0.12 0.18 rg %.2F %.2F Td (%s) Tj ET', $valueX, $this->y, $this->escape($this->normalizeText($value))));
        $this->y -= 16;

        return $this;
    }

    public function paragraph(string $text): self
    {
        return $this->text($text, 9.5, false, 'left', [0.2, 0.22, 0.28]);
    }

    public function divider(): self
    {
        $this->ensureSpace(14);
        $y = $this->y + 4;
        $this->write(sprintf('0.8 0.82 0.86 RG 0.6 w %.2F %.2F m %.2F %.2F l S', self::MARGIN, $y, self::PAGE_WIDTH - self::MARGIN, $y));
        $this->y -= 10;

        return $this;
    }

    public function spacer(float $points = 8): self
    {
        $this->ensureSpace($points);
        $this->y -= $points;

        return $this;
    }

    public function table(array $headers, array $rows, array $colRatios = [0.44, 0.14, 0.2, 0.22]): self
    {
        $contentWidth = self::PAGE_WIDTH - 2 * self::MARGIN;
        $ratiosSum = array_sum($colRatios) ?: 1;

        $drawRow = function (array $cells, bool $bold) use ($contentWidth, $ratiosSum, $colRatios): void {
            $this->ensureSpace(22);
            $x = self::MARGIN;
            $font = $bold ? 'F2' : 'F1';
            foreach (array_values($cells) as $i => $cell) {
                $ratio = $colRatios[$i] ?? 0.2;
                $w = $contentWidth * ($ratio / $ratiosSum);
                $maxChars = max(6, (int) floor($w / 5.2));
                $str = $this->normalizeText((string) $cell);
                if (strlen($str) > $maxChars) {
                    $str = substr($str, 0, max(1, $maxChars - 3)).'...';
                }
                $alignRight = $i > 0 && $i === count($cells) - 1;
                $tx = $alignRight ? $x + max(4, $w - $this->approxWidth($str, 9) - 4) : $x + 4;
                $this->write(sprintf('BT /%s 9 Tf 0.1 0.12 0.18 rg %.2F %.2F Td (%s) Tj ET', $font, $tx, $this->y - 4, $this->escape($str)));
                $x += $w;
            }
            $this->write(sprintf('0.88 0.9 0.94 RG 0.4 w %.2F %.2F m %.2F %.2F l S', self::MARGIN, $this->y - 9, self::PAGE_WIDTH - self::MARGIN, $this->y - 9));
            $this->y -= 21;
        };

        $drawRow($headers, true);
        foreach ($rows as $row) {
            $drawRow($row, false);
        }

        return $this;
    }

    public function output(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageObjStart = 5;
        $pageKids = [];

        foreach (array_keys($this->pages) as $index) {
            $pageId = $pageObjStart + ($index * 2);
            $contentId = $pageId + 1;
            $pageKids[] = "{$pageId} 0 R";

            $stream = implode("\n", $this->pages[$index] ?? []);
            $streamLength = strlen($stream);
            $objects[$contentId] = "<< /Length {$streamLength} >>\nstream\n{$stream}\nendstream";
        }

        $kids = implode(' ', $pageKids);
        $count = count($pageKids);
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count {$count} >>";
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        foreach (array_keys($this->pages) as $index) {
            $pageId = $pageObjStart + ($index * 2);
            $contentId = $pageId + 1;
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT."] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
        }

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $infoId = max(array_keys($objects)) + 1;
        $offsets[$infoId] = strlen($pdf);
        $escapedTitle = $this->escape($this->normalizeText($this->title));
        $pdf .= "{$infoId} 0 obj\n<< /Title ({$escapedTitle}) /Creator (Mero Bazaar) /Producer (SimplePdf) >>\nendobj\n";

        $xrefPos = strlen($pdf);
        $size = $infoId + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($i = 1; $i < $size; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R /Info {$infoId} 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    public function download(string $filename): Response
    {
        return new Response($this->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function inline(string $filename): Response
    {
        return new Response($this->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    private function write(string $pdfOp): void
    {
        $index = count($this->pages) - 1;
        $this->pages[$index][] = $pdfOp;
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->y - $needed < self::MARGIN) {
            $this->pages[] = [];
            $this->y = self::PAGE_HEIGHT - self::MARGIN;
            $this->write(sprintf('BT /F1 8 Tf 0.5 0.5 0.55 rg %.2F %.2F Td (%s) Tj ET', self::MARGIN, $this->y + 10, $this->escape('Mero Bazaar - Your Market, Your Choice (continued)')));
            $this->y -= 8;
        }
    }

    private function wrapLine(string $text, int $maxChars): array
    {
        if ($text === '') {
            return [''];
        }

        $words = explode(' ', $text);
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            if ($line === '') {
                $line = $word;
            } elseif (strlen($line.' '.$word) <= $maxChars) {
                $line .= ' '.$word;
            } else {
                $lines[] = $line;
                $line = $word;
            }
            while (strlen($line) > $maxChars) {
                $lines[] = substr($line, 0, $maxChars);
                $line = substr($line, $maxChars);
            }
        }
        $lines[] = $line;

        return $lines;
    }

    private function approxWidth(string $text, float $size): float
    {
        return strlen($text) * ($size * 0.5);
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace(['रू', "\u{20B9}"], ['Rs. ', 'Rs.'], $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if (is_string($converted)) {
            $text = $converted;
        }
        $text = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '', $text) ?? '';

        return $text;
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
