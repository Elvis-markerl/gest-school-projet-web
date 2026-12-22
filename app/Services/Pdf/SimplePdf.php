<?php

namespace App\Services\Pdf;

/**
 * Générateur PDF minimaliste sans dépendance externe.
 * Les coordonnées sont exprimées en millimètres depuis le haut de la page.
 */
class SimplePdf
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    /** @var array<int, string> */
    private array $pages = [];

    private string $content = '';

    private int $size = 11;

    private bool $bold = false;

    private float $lineWidth = 0.5;

    public function addPage(): void
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
            $this->content = '';
        }
    }

    public function setFont(float $size = 11, bool $bold = false): void
    {
        $this->size = (int) round($size);
        $this->bold = $bold;
    }

    public function setLineWidth(float $width): void
    {
        $this->lineWidth = $width;
    }

    public function text(float $xmm, float $ymm, string $text): void
    {
        $font = $this->bold ? 'F2' : 'F1';
        $encoded = $this->encode($text);
        $x = $xmm * 72 / 25.4;
        $y = self::PAGE_HEIGHT - ($ymm * 72 / 25.4);
        $this->content .= sprintf(
            "BT /%s %d Tf %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $this->size,
            $x,
            $y,
            $encoded
        );
    }

    public function centerText(float $pageWidthMm, float $ymm, string $text): void
    {
        $width = $this->textWidthMm($text);
        $this->text(max(2, ($pageWidthMm - $width) / 2), $ymm, $text);
    }

    public function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->content .= sprintf(
            "%.2F w %.2F %.2F m %.2F %.2F l S\n",
            $this->lineWidth,
            $this->ptX($x1),
            $this->ptY($y1),
            $this->ptX($x2),
            $this->ptY($y2)
        );
    }

    public function fillRect(float $xmm, float $ymm, float $wmm, float $hmm, float $gray = 0.9): void
    {
        $this->content .= sprintf(
            "%.2F g %.2F %.2F %.2F %.2F re f 0 g\n",
            $gray,
            $this->ptX($xmm),
            $this->ptY($ymm + $hmm),
            $wmm * 72 / 25.4,
            $hmm * 72 / 25.4
        );
    }

    public function rect(float $xmm, float $ymm, float $wmm, float $hmm): void
    {
        $this->content .= sprintf(
            "%.2F w %.2F %.2F %.2F %.2F re S\n",
            $this->lineWidth,
            $this->ptX($xmm),
            $this->ptY($ymm + $hmm),
            $wmm * 72 / 25.4,
            $hmm * 72 / 25.4
        );
    }

    public function textWidthMm(string $text): float
    {
        $chars = strlen($this->convert($text));
        $ptPerChar = $this->size * ($this->bold ? 0.55 : 0.5);

        return $chars * $ptPerChar * 25.4 / 72;
    }

    public function truncate(string $text, float $maxWidthMm): string
    {
        if ($this->textWidthMm($text) <= $maxWidthMm) {
            return $text;
        }
        $converted = $this->convert($text);
        while (strlen($converted) > 3) {
            $candidate = $this->decode(substr($converted, 0, -1));
            if ($this->textWidthMm($candidate.'...') <= $maxWidthMm) {
                return $candidate.'...';
            }
            $converted = substr($converted, 0, -1);
        }

        return $this->decode($converted).'...';
    }

    public function output(): string
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
            $this->content = '';
        }
        if (count($this->pages) === 0) {
            $this->pages[] = '';
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $next = 5;
        $pageIds = [];
        foreach ($this->pages as $stream) {
            $pageId = $next++;
            $contentId = $next++;
            $pageIds[] = $pageId;
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(fn ($id) => $id.' 0 R', $pageIds)).'] /Count '.count($this->pages).' >>';

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            if (isset($offsets[$i])) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
            } else {
                $pdf .= "0000000000 65535 f \n";
            }
        }
        $pdf .= "trailer\n<< /Size ".($maxId + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF\n";

        return $pdf;
    }

    private function ptX(float $mm): float
    {
        return $mm * 72 / 25.4;
    }

    private function ptY(float $mmFromTop): float
    {
        return self::PAGE_HEIGHT - ($mmFromTop * 72 / 25.4);
    }

    private function encode(string $text): string
    {
        $converted = $this->convert($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }

    private function convert(string $text): string
    {
        $text = str_replace(['’', '‘', 'œ', 'Œ', '€', '–', '—', '…'], ["'", "'", 'oe', 'OE', 'EUR', '-', '-', '...'], $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        return $converted === false ? $text : $converted;
    }

    private function decode(string $windows1252): string
    {
        $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $windows1252);

        return $converted === false ? $windows1252 : $converted;
    }
}
