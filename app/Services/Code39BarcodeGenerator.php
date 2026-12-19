<?php

namespace App\Services;

/**
 * Code 39 Barcode Generator
 * Generates SVG barcode without external dependencies
 */
class Code39BarcodeGenerator
{
    /**
     * Code 39 encoding patterns
     * Each character is represented by 9 elements (5 bars and 4 spaces)
     * 1 = wide, 0 = narrow
     */
    private const PATTERNS = [
        '0' => '000110100', '1' => '100100001', '2' => '001100001',
        '3' => '101100000', '4' => '000110001', '5' => '100110000',
        '6' => '001110000', '7' => '000100101', '8' => '100100100',
        '9' => '001100100', 'A' => '100001001', 'B' => '001001001',
        'C' => '101001000', 'D' => '000011001', 'E' => '100011000',
        'F' => '001011000', 'G' => '000001101', 'H' => '100001100',
        'I' => '001001100', 'J' => '000011100', 'K' => '100000011',
        'L' => '001000011', 'M' => '101000010', 'N' => '000010011',
        'O' => '100010010', 'P' => '001010010', 'Q' => '000000111',
        'R' => '100000110', 'S' => '001000110', 'T' => '000010110',
        'U' => '110000001', 'V' => '011000001', 'W' => '111000000',
        'X' => '010010001', 'Y' => '110010000', 'Z' => '011010000',
        '-' => '010000101', '.' => '110000100', ' ' => '011000100',
        '$' => '010101000', '/' => '010100010', '+' => '010001010',
        '%' => '000101010', '*' => '010010100', // * is start/stop
    ];

    /**
     * Generate Code 39 barcode as SVG
     *
     * @param string $text Text to encode (uppercase, numbers, - only)
     * @param int $height Height of bars in pixels
     * @param int $narrowWidth Width of narrow bar
     * @param int $wideWidth Width of wide bar
     * @return string SVG markup
     */
    public function generate(
        string $text,
        int $height = 80,
        int $narrowWidth = 2,
        int $wideWidth = 5
    ): string {
        // Sanitize input - Code 39 supports: A-Z, 0-9, and - . $ / + % space
        $text = strtoupper($text);
        $text = preg_replace('/[^A-Z0-9\-\.\$\/\+% ]/', '', $text);

        if (empty($text)) {
            $text = 'INVALID';
        }

        // Add start and stop characters (*)
        $encoded = '*' . $text . '*';

        $bars = [];
        $x = 0;

        // Add quiet zone (10x narrow width)
        $quietZone = $narrowWidth * 10;
        $x += $quietZone;

        // Encode each character
        for ($i = 0; $i < strlen($encoded); $i++) {
            $char = $encoded[$i];

            if (!isset(self::PATTERNS[$char])) {
                continue;
            }

            $pattern = self::PATTERNS[$char];

            // Draw pattern (bars and spaces)
            for ($j = 0; $j < 9; $j++) {
                $isBar = ($j % 2 === 0); // Even positions are bars
                $isWide = ($pattern[$j] === '1');
                $width = $isWide ? $wideWidth : $narrowWidth;

                if ($isBar) {
                    $bars[] = [
                        'x' => $x,
                        'width' => $width,
                        'height' => $height,
                    ];
                }

                $x += $width;
            }

            // Intercharacter gap (narrow width)
            $x += $narrowWidth;
        }

        // Add quiet zone at end
        $x += $quietZone;

        $totalWidth = $x;
        $totalHeight = $height + 30; // Extra space for text

        // Build SVG
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $totalWidth . '" height="' . $totalHeight . '" viewBox="0 0 ' . $totalWidth . ' ' . $totalHeight . '">';
        $svg .= '<rect width="' . $totalWidth . '" height="' . $totalHeight . '" fill="#ffffff"/>';

        // Draw bars
        foreach ($bars as $bar) {
            $svg .= '<rect x="' . $bar['x'] . '" y="10" width="' . $bar['width'] . '" height="' . $bar['height'] . '" fill="#000000"/>';
        }

        // Draw text below barcode
        $textX = $totalWidth / 2;
        $textY = $height + 22;
        $svg .= '<text x="' . $textX . '" y="' . $textY . '" text-anchor="middle" font-family="monospace" font-size="14" fill="#000000">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</text>';

        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Validate if text can be encoded in Code 39
     *
     * @param string $text
     * @return bool
     */
    public function canEncode(string $text): bool
    {
        $text = strtoupper($text);
        return preg_match('/^[A-Z0-9\-\.\$\/\+% ]+$/', $text) === 1;
    }
}
