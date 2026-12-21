<?php

namespace App\Support;

use DOMDocument;
use RuntimeException;
use ZipArchive;

/**
 * Pembaca dan pembuat berkas Excel sederhana tanpa dependensi eksternal.
 *
 * - .xlsx dibaca/ditulis sebagai arsip OOXML (shared strings + inline string).
 * - .xls berupa SpreadsheetML XML, HTML table, atau teks berpemisah didukung.
 *   Berkas .xls biner BIFF lama diarahkan untuk disimpan ulang sebagai .xlsx.
 */
class ExcelNilai
{
    /**
     * Baca sheet pertama menjadi array baris (array sel string).
     *
     * @return array<int, array<int, string>>
     */
    public static function baca(string $path, string $ext): array
    {
        $ext = strtolower(ltrim($ext, '.'));
        $signature = @file_get_contents($path, false, null, 0, 8) ?: '';

        if ($ext === 'xlsx' || str_starts_with($signature, 'PK')) {
            return self::bacaXlsx($path);
        }

        if ($ext === 'xls') {
            return self::bacaXls($path);
        }

        return self::bacaTeks(file_get_contents($path) ?: '');
    }

    /**
     * Buat berkas .xlsx dari daftar sheet.
     *
     * @param  array<int, array{nama:string, baris:array<int, array<int, mixed>>, header?:bool}>  $sheets
     */
    public static function buat(array $sheets): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xnilai_');
        if ($tmp === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Tidak dapat membuat arsip Excel.');
        }

        $sheetCount = max(1, count($sheets));
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>'
        );

        $workbookSheets = '';
        $workbookRels = '';
        foreach (array_values($sheets) as $idx => $sheet) {
            $n = $idx + 1;
            $nama = self::namaSheet((string) ($sheet['nama'] ?? ('Sheet'.$n)));
            $workbookSheets .= '<sheet name="'.self::esc($nama).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $workbookRels .= '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$n.'.xml', self::xmlSheet($sheet['baris'] ?? [], (bool) ($sheet['header'] ?? true)));
        }
        $workbookRels .= '<Relationship Id="rId'.($sheetCount + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$workbookSheets.'</sheets></workbook>'
        );
        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$workbookRels
            .'</Relationships>'
        );
        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>'
        );

        $zip->close();
        $isi = file_get_contents($tmp) ?: '';
        @unlink($tmp);

        return $isi;
    }

    /** @return array<int, array<int, string>> */
    private static function bacaXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas Excel tidak dapat dibuka.');
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $doc = new DOMDocument();
            if (@$doc->loadXML($sharedXml)) {
                foreach ($doc->getElementsByTagNameNS('*', 'si') as $si) {
                    $teks = '';
                    foreach ($si->getElementsByTagNameNS('*', 't') as $t) {
                        $teks .= $t->textContent;
                    }
                    $shared[] = $teks;
                }
            }
        }

        $sheetPath = self::sheetPertama($zip);
        $xml = $zip->getFromName($sheetPath);
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('Sheet pertama tidak ditemukan di dalam berkas Excel.');
        }

        $doc = new DOMDocument();
        if (! @$doc->loadXML($xml)) {
            $zip->close();
            throw new RuntimeException('Isi sheet Excel tidak dapat dibaca.');
        }

        $rows = [];
        foreach ($doc->getElementsByTagNameNS('*', 'row') as $row) {
            $baris = [];
            $maxCol = -1;
            foreach ($row->getElementsByTagNameNS('*', 'c') as $cell) {
                $ref = (string) $cell->getAttribute('r');
                $col = self::kolomKeIndeks(preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?: 'A');
                $tipe = (string) $cell->getAttribute('t');
                $nilai = '';

                if ($tipe === 'inlineStr') {
                    foreach ($cell->getElementsByTagNameNS('*', 't') as $t) {
                        $nilai .= $t->textContent;
                    }
                } else {
                    $v = $cell->getElementsByTagNameNS('*', 'v')->item(0);
                    $raw = $v ? $v->textContent : '';
                    if ($tipe === 's') {
                        $nilai = $shared[(int) $raw] ?? '';
                    } elseif ($tipe === 'b') {
                        $nilai = $raw === '1' ? 'TRUE' : 'FALSE';
                    } else {
                        $nilai = $raw;
                    }
                }

                $baris[$col] = trim((string) $nilai);
                $maxCol = max($maxCol, $col);
            }

            if ($maxCol >= 0) {
                $rapi = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $rapi[$i] = $baris[$i] ?? '';
                }
                $rows[] = $rapi;
            }
        }

        $zip->close();

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function bacaXls(string $path): array
    {
        $isi = file_get_contents($path) ?: '';
        $awal = ltrim(substr($isi, 0, 512));

        // SpreadsheetML XML (Excel 2003 XML).
        if (str_starts_with($awal, '<?xml') && stripos($isi, '<Workbook') !== false) {
            $doc = new DOMDocument();
            if (@$doc->loadXML($isi)) {
                $rows = [];
                foreach ($doc->getElementsByTagNameNS('*', 'Row') as $row) {
                    $baris = [];
                    foreach ($row->getElementsByTagNameNS('*', 'Cell') as $cell) {
                        $teks = '';
                        foreach ($cell->getElementsByTagNameNS('*', 'Data') as $data) {
                            $teks .= $data->textContent;
                        }
                        $baris[] = trim($teks);
                    }
                    if ($baris !== []) {
                        $rows[] = $baris;
                    }
                }
                if ($rows !== []) {
                    return $rows;
                }
            }
        }

        // Banyak ekspor "Excel" berupa HTML table dengan ekstensi .xls.
        if (stripos($isi, '<table') !== false) {
            $doc = new DOMDocument();
            if (@$doc->loadHTML('<?xml encoding="UTF-8">'.$isi)) {
                $rows = [];
                foreach ($doc->getElementsByTagName('tr') as $tr) {
                    $baris = [];
                    foreach ($tr->getElementsByTagName('td') as $td) {
                        $baris[] = trim(preg_replace('/\s+/', ' ', $td->textContent));
                    }
                    if ($baris === []) {
                        foreach ($tr->getElementsByTagName('th') as $th) {
                            $baris[] = trim(preg_replace('/\s+/', ' ', $th->textContent));
                        }
                    }
                    if ($baris !== []) {
                        $rows[] = $baris;
                    }
                }
                if ($rows !== []) {
                    return $rows;
                }
            }
        }

        // Teks berpemisah yang diberi ekstensi .xls.
        if (! str_contains($isi, "\0")) {
            return self::bacaTeks($isi);
        }

        throw new RuntimeException('Format .xls lama (biner) belum didukung. Simpan ulang berkas sebagai .xlsx.');
    }

    /** @return array<int, array<int, string>> */
    private static function bacaTeks(string $isi): array
    {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi) ?? $isi;
        $lines = preg_split('/\r\n|\r|\n/', $isi) ?: [];
        $lines = array_values(array_filter($lines, fn ($l) => trim($l) !== ''));
        if ($lines === []) {
            return [];
        }
        $delim = ';';
        $first = $lines[0];
        $counts = [';' => substr_count($first, ';'), ',' => substr_count($first, ','), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $delim = array_key_first($counts) ?: ';';
        if (($counts[$delim] ?? 0) === 0) {
            $delim = ',';
        }

        $rows = [];
        foreach ($lines as $line) {
            $rows[] = array_map('trim', str_getcsv($line, $delim, '"', '\\'));
        }

        return $rows;
    }

    private static function sheetPertama(ZipArchive $zip): string
    {
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false) {
            $docWb = new DOMDocument();
            $docRels = new DOMDocument();
            if (@$docWb->loadXML($wb) && @$docRels->loadXML($rels)) {
                $sheet = $docWb->getElementsByTagNameNS('*', 'sheet')->item(0);
                $rid = $sheet ? $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id') : '';
                if ($rid !== '') {
                    foreach ($docRels->getElementsByTagNameNS('*', 'Relationship') as $rel) {
                        if ($rel->getAttribute('Id') === $rid) {
                            $target = ltrim((string) $rel->getAttribute('Target'), '/');
                            if (! str_starts_with($target, 'xl/')) {
                                $target = 'xl/'.$target;
                            }
                            return $target;
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function xmlSheet(array $rows, bool $header): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols><col min="1" max="6" width="18" customWidth="1"/></cols>'
            .'<sheetData>';

        foreach (array_values($rows) as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $xml .= '<row r="'.$rowNum.'">';
            foreach (array_values($row) as $cIdx => $nilai) {
                if ($nilai === null || $nilai === '') {
                    continue;
                }
                $ref = self::indeksKeKolom($cIdx).$rowNum;
                $style = ($header && $rowNum === 1) ? ' s="1"' : '';
                if (is_int($nilai) || is_float($nilai)) {
                    $xml .= '<c r="'.$ref.'"'.$style.'><v>'.$nilai.'</v></c>';
                } else {
                    $teks = self::esc((string) $nilai);
                    $xml .= '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$teks.'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private static function namaSheet(string $nama): string
    {
        $nama = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $nama) ?? 'Sheet';
        $nama = trim($nama);

        return mb_substr($nama !== '' ? $nama : 'Sheet', 0, 31);
    }

    private static function esc(string $teks): string
    {
        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function indeksKeKolom(int $index): string
    {
        $nama = '';
        $n = $index + 1;
        while ($n > 0) {
            $sisa = ($n - 1) % 26;
            $nama = chr(65 + $sisa).$nama;
            $n = intdiv($n - 1, 26);
        }

        return $nama;
    }

    private static function kolomKeIndeks(string $kolom): int
    {
        $index = 0;
        foreach (str_split($kolom) as $ch) {
            $index = $index * 26 + (ord($ch) - 64);
        }

        return max(0, $index - 1);
    }
}
