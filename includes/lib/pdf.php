<?php
/**
 * HostelFinder GH - Makes a one-page PDF receipt with plain PHP (no library needed).
 * Loaded by includes/functions.php (do not open this file directly).
 */

/** PDF text: the built-in fonts only know Western letters, so ₵ and Ghanaian letters are replaced. */
function pdf_text(string $text): string
{
    $text = strtr($text, ['GH₵' => 'GHS', '₵' => 'GHS ', 'ɔ' => 'o', 'Ɔ' => 'O', 'ɛ' => 'e', 'Ɛ' => 'E', 'ŋ' => 'n', 'Ŋ' => 'N']);
    $text = preg_replace('/\s+/u', ' ', $text) ?? '';
    $old = mb_substitute_character();
    mb_substitute_character(ord('?'));
    $text = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    mb_substitute_character($old);
    return $text;
}

/**
 * Build the receipt.
 * $r = title, number, date, from, address, amount, payer, rows (label => value), note
 */
function receipt_pdf(array $r): string
{
    $out = '';
    $y = 780.0;
    // Write text (wrapped to $chars letters per line) and move down the page
    $write = function (string $text, float $x, float $size, bool $bold, string $rgb, int $chars) use (&$out, &$y): void {
        foreach (explode("\n", wordwrap(pdf_text($text), $chars, "\n", true)) as $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $out .= sprintf("BT /F%d %.1F Tf %s rg %.1F %.1F Td (%s) Tj ET\n", $bold ? 2 : 1, $size, $rgb, $x, $y, $safe);
            $y -= $size * 1.4;
        }
    };
    $rule = function (float $width, string $rgb) use (&$out, &$y): void {
        $out .= sprintf("%s RG %.1F w 50 %.1F m 545 %.1F l S\n", $rgb, $width, $y, $y);
    };
    $green = '0.063 0.290 0.188';
    $ink = '0.106 0.137 0.122';
    $grey = '0.36 0.40 0.38';
    $line = '0.886 0.878 0.847';

    $write(APP_NAME, 50, 11, true, $green, 80);
    $y -= 12;
    $write($r['from'], 50, 20, true, $ink, 42);
    $write($r['address'], 50, 10, false, $grey, 95);
    $y -= 2;
    $rule(2, $green);
    $y -= 30;
    $write($r['title'], 50, 15, true, $green, 55);
    $write('No. ' . $r['number'] . '   |   ' . $r['date'], 50, 11, false, $grey, 80);
    $y -= 14;
    $write('Received ' . $r['amount'] . ' from ' . $r['payer'], 50, 14, true, $ink, 60);
    $y -= 10;
    foreach ($r['rows'] as $label => $value) {
        $rule(0.7, $line);
        $y -= 19;
        $top = $y;
        $write($label, 50, 11, false, $grey, 32);
        $afterLabel = $y;
        $y = $top;
        $write((string) $value, 240, 11, true, $ink, 48);
        $y = min($y, $afterLabel) + 4;
    }
    $rule(0.7, $line);
    $y -= 28;
    $write($r['note'], 50, 9.5, false, $grey, 100);

    $font = '<< /Type /Font /Subtype /Type1 /Encoding /WinAnsiEncoding /BaseFont /';
    $title = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], pdf_text($r['title'] . ' ' . $r['number']));
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
        $font . 'Helvetica >>',
        $font . 'Helvetica-Bold >>',
        '<< /Length ' . strlen($out) . " >>\nstream\n" . $out . 'endstream',
        '<< /Title (' . $title . ') >>',
    ];
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $i => $body) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $o) {
        $pdf .= sprintf("%010d 00000 n \n", $o);
    }
    return $pdf . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R /Info 7 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
}

/** Send the receipt to the browser as a file download and stop. */
function download_receipt(array $r): void
{
    $pdf = receipt_pdf($r);
    $name = 'Receipt-' . preg_replace('/[^A-Za-z0-9\-]/', '', $r['number']) . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
    exit;
}
