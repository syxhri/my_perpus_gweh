<?php

/**
 * Generator PDF 1.4 murni PHP tanpa dependensi eksternal.
 * Mendukung koordinat milimeter dari kiri-atas, multi-halaman,
 * font Helvetica/Courier (WinAnsiEncoding), kotak bergaya Neobrutalism,
 * serta tabel dengan pembungkusan teks otomatis.
 */
class SimplePdf
{
    private const K = 72.0 / 25.4;

    private float $pageW;
    private float $pageH;
    private array $pages = [];
    private int $currentPage = -1;
    private array $fillRgb = [255, 255, 255];
    private array $drawRgb = [17, 17, 17];
    private array $textRgb = [17, 17, 17];
    private float $lineWidthPt = 1.0;
    private string $fontKey = 'F1';
    private float $fontSizePt = 10.0;

    public function __construct(string $orientation = 'P', string $format = 'A4')
    {
        $sizes = [
            'A4' => [210.0, 297.0],
            'A5' => [148.0, 210.0],
        ];
        [$w, $h] = $sizes[strtoupper($format)] ?? $sizes['A4'];
        if (strtoupper($orientation) === 'L') {
            $this->pageW = $h;
            $this->pageH = $w;
        } else {
            $this->pageW = $w;
            $this->pageH = $h;
        }
        $this->addPage();
    }

    public function getPageWidth(): float
    {
        return $this->pageW;
    }

    public function getPageHeight(): float
    {
        return $this->pageH;
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->setLineWidthMm(0.4);
    }

    public function setFillColor(int $r, int $g, int $b): void
    {
        $this->fillRgb = [$r, $g, $b];
        $this->out(sprintf('%.3F %.3F %.3F rg', $r / 255, $g / 255, $b / 255));
    }

    public function setDrawColor(int $r, int $g, int $b): void
    {
        $this->drawRgb = [$r, $g, $b];
        $this->out(sprintf('%.3F %.3F %.3F RG', $r / 255, $g / 255, $b / 255));
    }

    public function setTextColor(int $r, int $g, int $b): void
    {
        $this->textRgb = [$r, $g, $b];
    }

    public function setLineWidthMm(float $mm): void
    {
        $this->lineWidthPt = max(0.2, $mm * self::K);
        $this->out(sprintf('%.3F w', $this->lineWidthPt));
    }

    public function setFont(string $family = 'Helvetica', string $style = '', float $sizePt = 10.0): void
    {
        $isBold = stripos($style, 'B') !== false;
        $isMono = stripos($family, 'Courier') !== false;
        if ($isMono) {
            $this->fontKey = $isBold ? 'F4' : 'F3';
        } else {
            $this->fontKey = $isBold ? 'F2' : 'F1';
        }
        $this->fontSizePt = $sizePt;
    }

    public function rect(float $xMm, float $yMm, float $wMm, float $hMm, string $style = 'D'): void
    {
        $x = $xMm * self::K;
        $y = ($this->pageH - $yMm - $hMm) * self::K;
        $w = $wMm * self::K;
        $h = $hMm * self::K;

        $op = match ($style) {
            'F' => 'f',
            'DF', 'FD' => 'B',
            default => 'S',
        };
        $this->out(sprintf('%.2F %.2F %.2F %.2F re %s', $x, $y, $w, $h, $op));
    }

    /**
     * Menggambar kotak Neobrutalism lengkap dengan bayangan solid hitam & border tebal.
     */
    public function brutalBox(
        float $xMm,
        float $yMm,
        float $wMm,
        float $hMm,
        array $fillRgb = [255, 255, 255],
        float $shadowMm = 1.4,
        float $borderMm = 0.65
    ): void {
        if ($shadowMm > 0) {
            $this->setFillColor(17, 17, 17);
            $this->rect($xMm + $shadowMm, $yMm + $shadowMm, $wMm, $hMm, 'F');
        }
        $this->setFillColor($fillRgb[0], $fillRgb[1], $fillRgb[2]);
        $this->setDrawColor(17, 17, 17);
        $this->setLineWidthMm($borderMm);
        $this->rect($xMm, $yMm, $wMm, $hMm, 'FD');
    }

    public function line(float $x1Mm, float $y1Mm, float $x2Mm, float $y2Mm): void
    {
        $this->out(sprintf(
            '%.2F %.2F m %.2F %.2F l S',
            $x1Mm * self::K,
            ($this->pageH - $y1Mm) * self::K,
            $x2Mm * self::K,
            ($this->pageH - $y2Mm) * self::K
        ));
    }

    public function text(float $xMm, float $yMm, string $text): void
    {
        $encoded = $this->encodePdfText($text);
        $x = $xMm * self::K;
        $y = ($this->pageH - $yMm) * self::K;
        [$r, $g, $b] = $this->textRgb;
        $this->out(sprintf(
            'BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET',
            $this->fontKey,
            $this->fontSizePt,
            $r / 255,
            $g / 255,
            $b / 255,
            $x,
            $y,
            $encoded
        ));
    }

    public function textAligned(float $xMm, float $yMm, float $wMm, string $text, string $align = 'L'): void
    {
        $tw = $this->getStringWidthMm($text);
        $tx = $xMm;
        if ($align === 'R') {
            $tx = $xMm + max(0.0, $wMm - $tw);
        } elseif ($align === 'C') {
            $tx = $xMm + max(0.0, ($wMm - $tw) / 2.0);
        }
        $this->text($tx, $yMm, $text);
    }

    public function getStringWidthMm(string $text): float
    {
        $clean = $this->toWinAnsi($text);
        $len = strlen($clean);
        if ($len === 0) {
            return 0.0;
        }
        if ($this->fontKey === 'F3' || $this->fontKey === 'F4') {
            $units = $len * 600;
        } else {
            $units = 0;
            $narrow = 'iljtI1!.,:;\'"|()[] ';
            $wide = 'mwMWGOQD@%#';
            for ($i = 0; $i < $len; $i++) {
                $ch = $clean[$i];
                if (str_contains($narrow, $ch)) {
                    $units += 290;
                } elseif (str_contains($wide, $ch)) {
                    $units += 760;
                } elseif (ctype_upper($ch)) {
                    $units += 670;
                } else {
                    $units += 535;
                }
            }
            if ($this->fontKey === 'F2') {
                $units *= 1.06;
            }
        }
        return ($units / 1000.0) * ($this->fontSizePt / self::K);
    }

    public function wrapText(string $text, float $maxWidthMm): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($text === '') {
            return ['-'];
        }
        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if ($this->getStringWidthMm($candidate) <= $maxWidthMm) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = $word;
                } else {
                    $lines[] = $this->truncateToWidth($word, $maxWidthMm);
                    $current = '';
                }
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines ?: ['-'];
    }

    public function truncateToWidth(string $text, float $maxWidthMm): string
    {
        if ($this->getStringWidthMm($text) <= $maxWidthMm) {
            return $text;
        }
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = '';
        foreach ($chars as $ch) {
            if ($this->getStringWidthMm($out . $ch . '...') > $maxWidthMm) {
                break;
            }
            $out .= $ch;
        }
        return $out . '...';
    }

    public function output(string $filename = 'dokumen.pdf', bool $download = true): void
    {
        $pdf = $this->build();
        $disposition = $download ? 'attachment' : 'inline';
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'dokumen.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdf;
        exit;
    }

    public function build(): string
    {
        $objects = [];

        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";

        $fontMap = [
            3 => ['F1', 'Helvetica'],
            4 => ['F2', 'Helvetica-Bold'],
            5 => ['F3', 'Courier'],
            6 => ['F4', 'Courier-Bold'],
        ];
        foreach ($fontMap as $id => [$alias, $baseFont]) {
            $objects[$id] = "<< /Type /Font /Subtype /Type1 /BaseFont /$baseFont /Encoding /WinAnsiEncoding >>";
        }

        $nextId = 7;
        $pageIds = [];
        $wPt = sprintf('%.2F', $this->pageW * self::K);
        $hPt = sprintf('%.2F', $this->pageH * self::K);

        foreach ($this->pages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId;

            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $wPt $hPt] "
                . "/Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >> "
                . "/Contents $contentId 0 R >>";
        }

        $kids = implode(' ', array_map(fn ($id) => "$id 0 R", $pageIds));
        $objects[2] = "<< /Type /Pages /Kids [$kids] /Count " . count($pageIds) . " >>";
        ksort($objects);

        $buffer = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($buffer);
            $buffer .= "$id 0 obj\n$body\nendobj\n";
        }

        $xrefPos = strlen($buffer);
        $totalObjs = count($objects) + 1;
        $buffer .= "xref\n0 $totalObjs\n";
        $buffer .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $buffer .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $buffer .= "trailer\n<< /Size $totalObjs /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";

        return $buffer;
    }

    private function out(string $cmd): void
    {
        $this->pages[$this->currentPage] .= $cmd . "\n";
    }

    private function toWinAnsi(string $text): string
    {
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
            if ($converted !== false) {
                return $converted;
            }
        }
        return preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
    }

    private function encodePdfText(string $text): string
    {
        $ansi = $this->toWinAnsi($text);
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $ansi);
    }
}
