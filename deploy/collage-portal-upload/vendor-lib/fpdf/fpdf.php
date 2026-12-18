<?php
declare(strict_types=1);

/**
 * Lightweight Pure-PHP PDF 1.4 Generator (FPDF-compatible core subset)
 * Zero external extensions or font files required — uses standard PDF Type1 Helvetica.
 */
class SimplePdfWriter
{
    private float $wPt = 595.28; // A4 width in points
    private float $hPt = 841.89; // A4 height in points
    private string $buffer = '';
    private string $fontFamily = 'F1'; // F1 = Helvetica, F2 = Helvetica-Bold
    private float $fontSize = 11.0;
    private string $fillColor = '1 1 1 rg';
    private string $textColor = '0 0 0 rg';
    private string $drawColor = '0 0 0 RG';
    private float $lineWidth = 0.6;

    public function setDrawColor(int $r, int $g, int $b): void
    {
        $this->drawColor = sprintf('%.3f %.3f %.3f RG', $r / 255, $g / 255, $b / 255);
        $this->buffer .= $this->drawColor . "\n";
    }

    public function setFillColor(int $r, int $g, int $b): void
    {
        $this->fillColor = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
        $this->buffer .= $this->fillColor . "\n";
    }

    public function setTextColor(int $r, int $g, int $b): void
    {
        $this->textColor = sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255);
    }

    public function setLineWidth(float $pt): void
    {
        $this->lineWidth = $pt;
        $this->buffer .= sprintf("%.2f w\n", $pt);
    }

    public function setFont(bool $bold = false, float $size = 11.0): void
    {
        $this->fontFamily = $bold ? 'F2' : 'F1';
        $this->fontSize = $size;
    }

    public function rect(float $xMm, float $yMm, float $wMm, float $hMm, string $style = 'S'): void
    {
        $k = 72.0 / 25.4;
        $x = $xMm * $k;
        $y = $this->hPt - ($yMm + $hMm) * $k;
        $w = $wMm * $k;
        $h = $hMm * $k;
        $op = match ($style) {
            'F' => 'f',
            'FD', 'DF' => 'B',
            default => 'S',
        };
        $this->buffer .= sprintf("%.2f %.2f %.2f %.2f re %s\n", $x, $y, $w, $h, $op);
    }

    public function line(float $x1Mm, float $y1Mm, float $x2Mm, float $y2Mm): void
    {
        $k = 72.0 / 25.4;
        $this->buffer .= sprintf(
            "%.2f %.2f m %.2f %.2f l S\n",
            $x1Mm * $k,
            $this->hPt - $y1Mm * $k,
            $x2Mm * $k,
            $this->hPt - $y2Mm * $k
        );
    }

    public function text(float $xMm, float $yMm, string $txt): void
    {
        $k = 72.0 / 25.4;
        $x = $xMm * $k;
        $y = $this->hPt - $yMm * $k;
        $safe = $this->escapePdfText($txt);
        $this->buffer .= sprintf(
            "BT /%s %.2f Tf %s %.2f %.2f Td (%s) Tj ET\n",
            $this->fontFamily,
            $this->fontSize,
            $this->textColor,
            $x,
            $y,
            $safe
        );
    }

    public function outputDownload(string $filename): never
    {
        $pdf = $this->buildPdfBinary();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: private, max-age=0, must-revalidate');
        }
        echo $pdf;
        exit;
    }

    private function escapePdfText(string $s): string
    {
        // Convert UTF-8 punctuation to safe ASCII/Latin-1 equivalents for PDF Type1 Helvetica
        $s = str_replace(['–', '—', '•', '₹'], ['-', '-', '*', 'Rs. '], $s);
        $s = preg_replace('/[^\x20-\x7E]/', ' ', $s) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    private function buildPdfBinary(): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $objects[3] = sprintf(
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            $this->wPt,
            $this->hPt
        );
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $stream = $this->buffer;
        $objects[6] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";

        $out = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($out);
            $out .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefPos = strlen($out);
        $count = count($objects) + 1;
        $out .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";

        return $out;
    }
}
