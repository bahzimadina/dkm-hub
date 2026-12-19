<?php

namespace App\Services;

/**
 * FR-KAS-03 (revisi 2026-09-17): penulis berkas Excel ASLI (.xlsx) tanpa
 * dependensi composer — memakai ekstensi `zip` bawaan PHP.
 *
 * Sebelumnya "Export Excel" menghasilkan tabel HTML berekstensi .xls sehingga
 * Excel menampilkan peringatan format. Berkas .xlsx di sini adalah paket OOXML
 * minimal (inline string, tanpa sharedStrings) yang dihitung sebagai angka asli
 * untuk kolom nominal.
 *
 * Pemakaian:
 *   $xlsx = app(XlsxService::class);
 *   $isi  = $xlsx->buat($rows, 'Laporan Kas', [18, 12, 40]);   // string biner
 *   $file = $xlsx->simpan($isi, 'Laporan-Kas.xlsx');           // nama berkas di public/exports
 */
class XlsxService
{
    /** Apakah ekstensi zip tersedia (syarat berkas .xlsx). */
    public static function tersedia(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    /**
     * Bangun isi berkas .xlsx (biner).
     *
     * @param array<int, array<int, string|int|float|null>> $baris
     * @param string $namaSheet
     * @param array<int, float|int>|null $lebarKolom lebar per kolom (karakter)
     * @param array<int, int> $barisTebal nomor baris (1-based) yang dicetak tebal
     */
    public function buat(array $baris, string $namaSheet = 'Laporan', ?array $lebarKolom = null, array $barisTebal = []): string
    {
        if (! self::tersedia()) {
            throw new \RuntimeException('Ekstensi zip PHP tidak aktif — berkas .xlsx tidak bisa dibuat.');
        }

        $namaSheet = $this->namaSheetAman($namaSheet);

        $tmp = tempnam(sys_get_temp_dir(), 'dkmxlsx');
        $zip = new \ZipArchive();

        if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat berkas Excel sementara.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rels());
        $zip->addFromString('xl/workbook.xml', $this->workbook($namaSheet));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet($baris, $lebarKolom, $barisTebal));

        $zip->close();

        $isi = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $isi;
    }

    /**
     * Simpan berkas .xlsx ke public/exports → kembalikan NAMA berkasnya
     * (URL publik dibentuk pemanggil: url('exports/'.$nama)).
     */
    public function simpan(string $isi, ?string $namaBerkas = null): string
    {
        $namaBerkas = $namaBerkas ?: 'Laporan-' . date('Ymd_His') . '.xlsx';

        if (! file_exists(public_path('exports'))) {
            mkdir(public_path('exports'), 0777, true);
        }

        file_put_contents(public_path('exports/' . $namaBerkas), $isi);

        return $namaBerkas;
    }

    // ------------------------------------------------------------------
    // Bagian-bagian paket OOXML
    // ------------------------------------------------------------------

    protected function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    protected function rels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    protected function workbook(string $namaSheet): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->esc($namaSheet) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    protected function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /** Gaya minimal: 0 = normal, 1 = tebal, 2 = angka ribuan (#,##0). */
    protected function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    protected function sheet(array $baris, ?array $lebarKolom, array $barisTebal): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if (! empty($lebarKolom)) {
            $xml .= '<cols>';
            foreach ($lebarKolom as $i => $lebar) {
                $kolom = $i + 1;
                $xml .= '<col min="' . $kolom . '" max="' . $kolom . '" width="' . (float) $lebar . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';

        foreach ($baris as $indeksBaris => $isi) {
            $noBaris = $indeksBaris + 1;
            $tebal = in_array($noBaris, $barisTebal, true);

            $xml .= '<row r="' . $noBaris . '">';

            foreach (array_values($isi) as $noKolom => $nilai) {
                $ref = $this->kolom($noKolom + 1) . $noBaris;

                if ($nilai === null || $nilai === '') {
                    continue;
                }

                if (is_int($nilai) || is_float($nilai)) {
                    // Nominal → angka asli dengan format ribuan
                    $xml .= '<c r="' . $ref . '" s="2"><v>' . $this->angka($nilai) . '</v></c>';
                } elseif (is_string($nilai) && preg_match('/^-?\d+(\.\d+)?$/', $nilai)) {
                    $xml .= '<c r="' . $ref . '" s="2"><v>' . $this->angka($nilai + 0) . '</v></c>';
                } else {
                    $gaya = $tebal ? ' s="1"' : '';
                    $xml .= '<c r="' . $ref . '" t="inlineStr"' . $gaya . '><is><t xml:space="preserve">'
                        . $this->esc((string) $nilai) . '</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    /** Nomor kolom → huruf Excel (1 → A, 27 → AA). */
    protected function kolom(int $nomor): string
    {
        $huruf = '';

        while ($nomor > 0) {
            $sisa = ($nomor - 1) % 26;
            $huruf = chr(65 + $sisa) . $huruf;
            $nomor = intdiv($nomor - 1, 26);
        }

        return $huruf;
    }

    protected function angka($nilai): string
    {
        // Excel tidak menerima notasi ilmiah / koma desimal
        $teks = rtrim(rtrim(sprintf('%.2F', (float) $nilai), '0'), '.');

        return $teks === '' || $teks === '-' ? '0' : $teks;
    }

    protected function esc(string $teks): string
    {
        // Buang karakter kontrol yang tidak valid di XML
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $teks) ?? '';

        return htmlspecialchars($teks, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    protected function namaSheetAman(string $nama): string
    {
        $nama = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/u', ' ', $nama) ?? $nama;

        return mb_substr(trim($nama) !== '' ? trim($nama) : 'Laporan', 0, 31);
    }
}
