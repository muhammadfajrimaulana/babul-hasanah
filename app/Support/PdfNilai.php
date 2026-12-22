<?php

namespace App\Support;

use RuntimeException;

/**
 * Pembaca teks PDF sederhana tanpa dependensi eksternal.
 *
 * Dirancang untuk mengambil tabel nilai dari PDF berbasis teks (hasil cetak
 * Excel/Word/browser), lalu mengubahnya menjadi baris 3 kolom:
 * [NIS, Nama Santri, Nilai Tugas]. PDF hasil scan/gambar tidak didukung.
 */
class PdfNilai
{
    /**
     * Baca tabel nilai dari berkas PDF menjadi array baris.
     *
     * @return array<int, array<int, string>>
     */
    public static function baca(string $path): array
    {
        $isi = @file_get_contents($path);
        if ($isi === false || $isi === '') {
            throw new RuntimeException('Berkas PDF kosong atau tidak dapat dibuka.');
        }
        if (! str_contains(substr($isi, 0, 1024), '%PDF-')) {
            throw new RuntimeException('Berkas bukan PDF yang valid.');
        }
        if (preg_match('/\/Encrypt\s+(?:\d+\s+\d+\s+R|<<)/', $isi)) {
            throw new RuntimeException('PDF terenkripsi atau terkunci tidak dapat dibaca. Simpan ulang PDF tanpa proteksi atau gunakan file Excel.');
        }

        $objects = self::parseObjects($isi);
        if ($objects === []) {
            throw new RuntimeException('Struktur PDF tidak dapat dibaca.');
        }

        $fonts = self::parseFonts($objects);
        $halaman = self::halaman($objects);

        $fontGlobal = [];
        foreach ($halaman as $p) {
            foreach ($p['fonts'] as $nama => $fid) {
                if (! isset($fontGlobal[$nama])) {
                    $fontGlobal[$nama] = $fid;
                }
            }
        }

        $semuaBaris = [];
        $diproses = [];

        foreach ($halaman as $p) {
            $fontMap = $p['fonts'] ?: $fontGlobal;
            $content = '';
            foreach ($p['streams'] as $sid) {
                if (! isset($objects[$sid])) {
                    continue;
                }
                $decoded = self::decodeStream($objects[$sid]);
                if ($decoded !== null && $decoded !== '') {
                    $content .= $decoded."\n";
                    $diproses[$sid] = true;
                }
            }
            if ($content !== '') {
                $items = self::ekstrakTeks($content, $fontMap, $fonts);
                $semuaBaris = array_merge($semuaBaris, self::itemsKeBaris($items));
            }
        }

        $adaTeks = false;
        foreach ($semuaBaris as $r) {
            if (trim(implode('', $r)) !== '') {
                $adaTeks = true;
                break;
            }
        }

        if (! $adaTeks) {
            $fallback = [];
            foreach ($objects as $id => $obj) {
                if (isset($diproses[$id]) || $obj['stream'] === null) {
                    continue;
                }
                if (preg_match('/\/Subtype\s*\/Image\b/', $obj['dict'])) {
                    continue;
                }
                $decoded = self::decodeStream($obj);
                if ($decoded === null || ! preg_match('/\bBT\b/', $decoded)) {
                    continue;
                }
                $items = self::ekstrakTeks($decoded, $fontGlobal, $fonts);
                $fallback = array_merge($fallback, self::itemsKeBaris($items));
            }
            if ($fallback !== []) {
                $semuaBaris = $fallback;
            }
        }

        $hasil = self::normalisasiBaris($semuaBaris);
        if ($hasil === []) {
            $teksAda = false;
            foreach ($semuaBaris as $r) {
                if (trim(implode('', $r)) !== '') {
                    $teksAda = true;
                    break;
                }
            }
            if (! $teksAda) {
                throw new RuntimeException('PDF tidak memiliki teks yang dapat dibaca. Pastikan PDF berisi tabel nilai (bukan hasil scan) atau gunakan file Excel.');
            }

            throw new RuntimeException('Tidak ditemukan baris nilai yang dapat dibaca pada PDF.');
        }

        return $hasil;
    }

    /* ====================================================== Struktur PDF */

    /** @return array<int, array{dict:string, stream:?string}> */
    private static function parseObjects(string $isi): array
    {
        $objects = [];
        $offset = 0;
        $len = strlen($isi);

        while ($offset < $len && preg_match('/(\d+)\s+(\d+)\s+obj\b/', $isi, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $id = (int) $m[1][0];
            $bodyStart = $m[0][1] + strlen($m[0][0]);
            $endObj = strpos($isi, 'endobj', $bodyStart);
            if ($endObj === false) {
                $endObj = $len;
            }

            $streamPos = null;
            if (preg_match('/\bstream\b/', $isi, $sm, PREG_OFFSET_CAPTURE, $bodyStart)) {
                $p = $sm[0][1];
                if ($p < $endObj) {
                    $streamPos = $p;
                }
            }

            $stream = null;
            if ($streamPos !== null) {
                $dict = substr($isi, $bodyStart, $streamPos - $bodyStart);
                $s = $streamPos + 6;
                if (substr($isi, $s, 2) === "\r\n") {
                    $s += 2;
                } elseif (substr($isi, $s, 1) === "\n" || substr($isi, $s, 1) === "\r") {
                    $s++;
                }

                $endStreamPos = strpos($isi, 'endstream', $s);
                if ($endStreamPos === false) {
                    $endStreamPos = $endObj;
                }

                $length = null;
                if (preg_match('/\/Length\s+(\d+)\b(?!\s+\d+\s+R)/', $dict, $lm)) {
                    $length = (int) $lm[1];
                }

                if ($length !== null && $length >= 0 && $s + $length <= $endStreamPos + 2) {
                    $stream = substr($isi, $s, $length);
                    $cek = substr($isi, $s + $length, 32);
                    if (strpos($cek, 'endstream') === false) {
                        $stream = substr($isi, $s, max(0, $endStreamPos - $s));
                        $stream = preg_replace('/\r?\n$/', '', $stream) ?? $stream;
                    }
                } else {
                    $stream = substr($isi, $s, max(0, $endStreamPos - $s));
                    $stream = preg_replace('/\r?\n$/', '', $stream) ?? $stream;
                }

                $endObj2 = strpos($isi, 'endobj', $endStreamPos);
                if ($endObj2 !== false) {
                    $endObj = $endObj2;
                }
            } else {
                $dict = substr($isi, $bodyStart, max(0, $endObj - $bodyStart));
            }

            $objects[$id] = ['dict' => $dict, 'stream' => $stream];
            $offset = $endObj + 6;
        }

        // Dukung object stream (ObjStm) pada PDF 1.5+ agar kamus halaman/font
        // yang dikompresi tetap dapat dibaca.
        foreach ($objects as $obj) {
            if (! preg_match('/\/Type\s*\/ObjStm\b/', $obj['dict'])) {
                continue;
            }
            $data = self::decodeStream($obj);
            if ($data === null || $data === '') {
                continue;
            }
            if (! preg_match('/\/N\s+(\d+)/', $obj['dict'], $nm) || ! preg_match('/\/First\s+(\d+)/', $obj['dict'], $fm)) {
                continue;
            }
            $n = (int) $nm[1];
            $first = (int) $fm[1];
            if ($n < 1 || $first <= 0 || $first >= strlen($data)) {
                continue;
            }
            $pairs = preg_split('/\s+/', trim(substr($data, 0, $first))) ?: [];
            $nums = [];
            $offs = [];
            for ($i = 0; $i + 1 < count($pairs) && count($nums) < $n; $i += 2) {
                $nums[] = (int) $pairs[$i];
                $offs[] = (int) $pairs[$i + 1];
            }
            for ($k = 0; $k < count($nums); $k++) {
                if (isset($objects[$nums[$k]])) {
                    continue;
                }
                $start = $first + $offs[$k];
                $end = ($k + 1 < count($nums)) ? $first + $offs[$k + 1] : strlen($data);
                $body = trim(substr($data, $start, max(0, $end - $start)));
                if ($body !== '') {
                    $objects[$nums[$k]] = ['dict' => $body, 'stream' => null];
                }
            }
        }

        return $objects;
    }

    private static function decodeStream(array $obj): ?string
    {
        $stream = $obj['stream'];
        if ($stream === null) {
            return null;
        }
        $dict = $obj['dict'];
        if (! preg_match('/\/Filter\s*(\[[^\]]*\]|\/[A-Za-z0-9]+)/', $dict, $m)) {
            return $stream;
        }
        $filters = $m[1];

        if (str_contains($filters, 'FlateDecode')) {
            $out = @gzuncompress($stream);
            if ($out === false) {
                $out = @gzinflate($stream);
            }
            if ($out === false && strlen($stream) > 2) {
                $out = @gzinflate(substr($stream, 2));
            }

            return $out === false ? null : $out;
        }

        if (str_contains($filters, 'ASCIIHexDecode')) {
            $hex = preg_replace('/[^0-9A-Fa-f]/', '', explode('>', $stream)[0]) ?? '';
            if (strlen($hex) % 2 === 1) {
                $hex .= '0';
            }

            return $hex === '' ? '' : (hex2bin($hex) ?: null);
        }

        if (preg_match('/DCTDecode|JPXDecode|CCITTFaxDecode|JBIG2Decode/', $filters)) {
            return null;
        }

        return $stream;
    }

    /** @return array<int, array{tounicode:?array, encoding:array<int, string>}> */
    private static function parseFonts(array $objects): array
    {
        $fonts = [];

        foreach ($objects as $id => $obj) {
            $dict = $obj['dict'];
            if (! preg_match('/\/Type\s*\/Font\b/', $dict)
                && ! preg_match('/\/Subtype\s*\/(Type0|Type1|TrueType|CIDFontType0|CIDFontType2)\b/', $dict)) {
                continue;
            }

            $font = ['tounicode' => null, 'encoding' => []];

            $tu = self::dictValue($dict, 'ToUnicode');
            if ($tu !== null && preg_match('/^(\d+)\s+\d+\s+R$/', trim($tu), $m)) {
                $fid = (int) $m[1];
                if (isset($objects[$fid])) {
                    $cmap = self::decodeStream($objects[$fid]);
                    if ($cmap !== null) {
                        $font['tounicode'] = self::parseToUnicode($cmap);
                    }
                }
            }

            $encVal = self::dictValue($dict, 'Encoding');
            $diffRaw = null;
            if ($encVal !== null) {
                $encDict = $encVal;
                if (preg_match('/^(\d+)\s+\d+\s+R$/', trim($encVal), $m) && isset($objects[(int) $m[1]])) {
                    $encDict = $objects[(int) $m[1]]['dict'];
                }
                if (str_contains($encDict, 'Differences')) {
                    $diffRaw = self::dictValue($encDict, 'Differences');
                }
            }
            if ($diffRaw === null && preg_match('/\/Differences\s*\[/', $dict)) {
                $diffRaw = self::dictValue($dict, 'Differences');
            }
            if ($diffRaw !== null) {
                $font['encoding'] = self::parseDifferences($diffRaw);
            }

            $fonts[$id] = $font;
        }

        return $fonts;
    }

    /** @return array<int, array{fonts:array<string,int>, streams:array<int,int>}> */
    private static function halaman(array $objects): array
    {
        $halaman = [];

        foreach ($objects as $id => $obj) {
            $dict = $obj['dict'];
            if (! preg_match('/\/Type\s*\/Page\b/', $dict)) {
                continue;
            }

            $fonts = [];
            $res = self::resolveDict($objects, $dict, 'Resources');
            if ($res !== null) {
                $fonts = self::fontsDariResources($objects, $res);
            }

            if ($fonts === [] && $res === null) {
                $parent = self::dictValue($dict, 'Parent');
                $guard = 0;
                while ($parent !== null && $guard++ < 10) {
                    if (! preg_match('/^(\d+)\s+\d+\s+R$/', trim($parent), $pm) || ! isset($objects[(int) $pm[1]])) {
                        break;
                    }
                    $pdict = $objects[(int) $pm[1]]['dict'];
                    $pres = self::resolveDict($objects, $pdict, 'Resources');
                    if ($pres !== null) {
                        $fonts = self::fontsDariResources($objects, $pres);
                        if ($fonts !== []) {
                            break;
                        }
                    }
                    $parent = self::dictValue($pdict, 'Parent');
                }
            }

            $contents = self::dictValue($dict, 'Contents');
            $streams = [];
            if ($contents !== null) {
                if (preg_match('/^(\d+)\s+\d+\s+R$/', trim($contents), $cm)) {
                    $streams[] = (int) $cm[1];
                } elseif (preg_match_all('/(\d+)\s+\d+\s+R/', $contents, $cms)) {
                    foreach ($cms[1] as $sid) {
                        $streams[] = (int) $sid;
                    }
                }
            }

            $halaman[$id] = ['fonts' => $fonts, 'streams' => $streams];
        }

        return array_values($halaman);
    }

    /** @return array<string, int> */
    private static function fontsDariResources(array $objects, string $res): array
    {
        $fontDict = self::resolveDict($objects, $res, 'Font');
        if ($fontDict === null) {
            return [];
        }
        $fonts = [];
        if (preg_match_all('/\/([^\s\/<>\[\]()%]+)\s+(\d+)\s+\d+\s+R/', $fontDict, $fm, PREG_SET_ORDER)) {
            foreach ($fm as $f) {
                $fonts[$f[1]] = (int) $f[2];
            }
        }

        return $fonts;
    }

    private static function resolveDict(array $objects, string $container, string $key): ?string
    {
        $val = self::dictValue($container, $key);
        if ($val === null) {
            return null;
        }
        $val = trim($val);
        if (preg_match('/^(\d+)\s+\d+\s+R$/', $val, $m)) {
            return isset($objects[(int) $m[1]]) ? $objects[(int) $m[1]]['dict'] : null;
        }

        return $val;
    }

    private static function dictValue(string $dict, string $key): ?string
    {
        if (! preg_match('/\/'.preg_quote($key, '/').'(?![A-Za-z0-9])\s*/', $dict, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $pos = $m[0][1] + strlen($m[0][0]);

        return self::bacaNilai($dict, $pos);
    }

    private static function bacaNilai(string $s, int $pos): ?string
    {
        $len = strlen($s);
        while ($pos < $len && ctype_space($s[$pos])) {
            $pos++;
        }
        if ($pos >= $len) {
            return null;
        }
        $ch = $s[$pos];

        if ($ch === '<' && substr($s, $pos, 2) === '<<') {
            $depth = 0;
            $start = $pos;
            for (; $pos < $len - 1; $pos++) {
                $dua = substr($s, $pos, 2);
                if ($dua === '<<') {
                    $depth++;
                    $pos++;
                } elseif ($dua === '>>') {
                    $depth--;
                    $pos++;
                    if ($depth === 0) {
                        return substr($s, $start, $pos - $start + 1);
                    }
                } elseif ($s[$pos] === '(') {
                    $pos = self::akhirStringLiteral($s, $pos) - 1;
                }
            }

            return substr($s, $start);
        }

        if ($ch === '[') {
            $depth = 0;
            $start = $pos;
            $i = $pos;
            while ($i < $len) {
                $c = $s[$i];
                if ($c === '(') {
                    $i = self::akhirStringLiteral($s, $i) + 1;
                    continue;
                }
                if ($c === '[') {
                    $depth++;
                } elseif ($c === ']') {
                    $depth--;
                    if ($depth === 0) {
                        return substr($s, $start, $i - $start + 1);
                    }
                }
                $i++;
            }

            return substr($s, $start);
        }

        if ($ch === '(') {
            $end = self::akhirStringLiteral($s, $pos);

            return substr($s, $pos, $end - $pos + 1);
        }

        $sisa = substr($s, $pos);
        if ($ch === '/' && preg_match('/^\/[^\s\/<>\[\]()%]*/', $sisa, $m)) {
            return $m[0];
        }
        if ($ch === '<' && preg_match('/^<[0-9A-Fa-f\s]*>/', $sisa, $m)) {
            return $m[0];
        }
        if (preg_match('/^(\d+)\s+(\d+)\s+R\b/', $sisa, $m)) {
            return $m[0];
        }
        if (preg_match('/^[+\-\d.]+/', $sisa, $m)) {
            return $m[0];
        }
        if (preg_match('/^[^\s\/<>\[\]()%]+/', $sisa, $m)) {
            return $m[0];
        }

        return null;
    }

    private static function akhirStringLiteral(string $s, int $start): int
    {
        $len = strlen($s);
        $depth = 0;
        for ($i = $start; $i < $len; $i++) {
            $c = $s[$i];
            if ($c === '\\') {
                $i++;
                continue;
            }
            if ($c === '(') {
                $depth++;
            } elseif ($c === ')') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return $len - 1;
    }

    /* ====================================================== ToUnicode / Font */

    /** @return array{map:array<string,string>, preferred:int} */
    private static function parseToUnicode(string $cmap): array
    {
        $map = [];
        $countByLen = [];

        $catat = function (string $srcHex, string $utf8) use (&$map, &$countByLen): void {
            $srcHex = strtoupper($srcHex);
            if (strlen($srcHex) % 2 === 1) {
                $srcHex = '0'.$srcHex;
            }
            $map[$srcHex] = $utf8;
            $b = max(1, intdiv(strlen($srcHex), 2));
            $countByLen[$b] = ($countByLen[$b] ?? 0) + 1;
        };

        if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $cmap, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $p) {
                        $catat($p[1], self::utf16HexKeUtf8($p[2]));
                    }
                }
            }
        }

        if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $cmap, $blocks)) {
            foreach ($blocks[1] as $block) {
                $tanpaArray = preg_replace('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*\[(.*?)\]/s', '', $block) ?? $block;

                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*\[(.*?)\]/s', $block, $arrs, PREG_SET_ORDER)) {
                    foreach ($arrs as $a) {
                        $start = hexdec($a[1]);
                        $end = hexdec($a[2]);
                        $lenHex = max(2, strlen($a[1]));
                        $dstList = [];
                        if (preg_match_all('/<([0-9A-Fa-f]+)>/', $a[3], $dm)) {
                            foreach ($dm[1] as $d) {
                                $dstList[] = self::utf16HexKeUtf8($d);
                            }
                        }
                        for ($code = $start, $i = 0; $code <= $end && $i < count($dstList); $code++, $i++) {
                            $key = strtoupper(str_pad(dechex($code), $lenHex, '0', STR_PAD_LEFT));
                            $catat($key, $dstList[$i]);
                        }
                    }
                }

                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $tanpaArray, $ranges, PREG_SET_ORDER)) {
                    foreach ($ranges as $r) {
                        $start = hexdec($r[1]);
                        $end = hexdec($r[2]);
                        $lenHex = max(2, strlen($r[1]));
                        $dst = strtoupper($r[3]);
                        for ($code = $start; $code <= $end && $code - $start < 65536; $code++) {
                            $key = strtoupper(str_pad(dechex($code), $lenHex, '0', STR_PAD_LEFT));
                            $catat($key, self::utf16HexKeUtf8(self::tambahHexUtf16($dst, $code - $start)));
                        }
                    }
                }
            }
        }

        $preferred = 1;
        if (($countByLen[2] ?? 0) > ($countByLen[1] ?? 0)) {
            $preferred = 2;
        }
        if (($countByLen[4] ?? 0) > ($countByLen[2] ?? 0) && ($countByLen[4] ?? 0) > ($countByLen[1] ?? 0)) {
            $preferred = 4;
        }

        return ['map' => $map, 'preferred' => $preferred];
    }

    private static function tambahHexUtf16(string $hex, int $offset): string
    {
        $hex = strtoupper($hex);
        if (strlen($hex) % 4 !== 0) {
            $hex = str_pad($hex, (int) ceil(strlen($hex) / 4) * 4, '0', STR_PAD_LEFT);
        }
        $units = str_split($hex, 4) ?: [];
        if ($units === []) {
            return $hex;
        }
        $last = count($units) - 1;
        $val = hexdec($units[$last]) + $offset;
        $units[$last] = str_pad(dechex($val % 0x10000), 4, '0', STR_PAD_LEFT);

        return implode('', $units);
    }

    private static function utf16HexKeUtf8(string $hex): string
    {
        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $hex) ?? '';
        if (strlen($hex) % 2 === 1) {
            $hex .= '0';
        }
        if ($hex === '') {
            return '';
        }
        $bin = hex2bin($hex);
        if ($bin === false) {
            return '';
        }
        $utf8 = @mb_convert_encoding($bin, 'UTF-8', 'UTF-16BE');
        if ($utf8 === false) {
            $utf8 = @iconv('UTF-16BE', 'UTF-8//IGNORE', $bin);
        }

        return $utf8 !== false ? $utf8 : '';
    }

    /** @return array<int, string> */
    private static function parseDifferences(string $raw): array
    {
        $map = [];
        $raw = trim($raw);
        if (str_starts_with($raw, '[')) {
            $raw = substr($raw, 1);
        }
        if (str_ends_with($raw, ']')) {
            $raw = substr($raw, 0, -1);
        }
        $tokens = preg_split('/\s+/', $raw) ?: [];
        $code = 0;
        foreach ($tokens as $tok) {
            if ($tok === '') {
                continue;
            }
            if (ctype_digit($tok)) {
                $code = (int) $tok;
                continue;
            }
            if (str_starts_with($tok, '/')) {
                $uni = self::glyphKeUnicode(substr($tok, 1));
                if ($uni !== null) {
                    $map[$code] = $uni;
                }
                $code++;
            }
        }

        return $map;
    }

    private static function glyphKeUnicode(string $nama): ?string
    {
        $umum = [
            'space' => ' ', 'period' => '.', 'comma' => ',', 'hyphen' => '-', 'slash' => '/',
            'colon' => ':', 'semicolon' => ';', 'parenleft' => '(', 'parenright' => ')',
            'zero' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4',
            'five' => '5', 'six' => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9',
        ];
        if (isset($umum[$nama])) {
            return $umum[$nama];
        }
        if (strlen($nama) === 1 && ctype_alpha($nama)) {
            return $nama;
        }

        return null;
    }

    /* ====================================================== Ekstraksi teks */

    /** @return array<int, array{x:float,y:float,text:string,size:float,width:float}> */
    private static function ekstrakTeks(string $content, array $fontMap, array $fonts): array
    {
        $items = [];
        $len = strlen($content);
        $i = 0;
        $operands = [];

        $state = [
            'ctm' => [1.0, 0.0, 0.0, 1.0, 0.0, 0.0],
            'stack' => [],
            'tm' => [1.0, 0.0, 0.0, 1.0, 0.0, 0.0],
            'tlm' => [1.0, 0.0, 0.0, 1.0, 0.0, 0.0],
            'font' => '',
            'size' => 12.0,
            'leading' => 0.0,
            'tc' => 0.0,
            'tw' => 0.0,
            'hscale' => 1.0,
            'rise' => 0.0,
        ];

        while ($i < $len) {
            $ch = $content[$i];

            if (ctype_space($ch) || $ch === "\0") {
                $i++;
                continue;
            }

            if ($ch === '%') {
                while ($i < $len && $content[$i] !== "\n" && $content[$i] !== "\r") {
                    $i++;
                }
                continue;
            }

            if ($ch === '(') {
                [$str, $i] = self::bacaStringLiteral($content, $i);
                $operands[] = ['s' => $str];
                continue;
            }

            if ($ch === '<') {
                if (substr($content, $i, 2) === '<<') {
                    $i = self::lewatiDict($content, $i);
                    $operands[] = ['d' => ''];
                } else {
                    $end = strpos($content, '>', $i + 1);
                    if ($end === false) {
                        $i = $len;
                        break;
                    }
                    $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($content, $i + 1, $end - $i - 1)) ?? '';
                    if (strlen($hex) % 2 === 1) {
                        $hex .= '0';
                    }
                    $bin = $hex !== '' ? (hex2bin($hex) ?: '') : '';
                    $operands[] = ['s' => $bin];
                    $i = $end + 1;
                }
                continue;
            }

            if ($ch === '[') {
                [$arr, $i] = self::bacaArray($content, $i);
                $operands[] = ['a' => $arr];
                continue;
            }

            if ($ch === ']' || $ch === '>' || $ch === ')' || $ch === '{' || $ch === '}') {
                $i++;
                continue;
            }

            if ($ch === '/') {
                $j = $i + 1;
                while ($j < $len && ! ctype_space($content[$j]) && ! self::isDelim($content[$j])) {
                    $j++;
                }
                $name = substr($content, $i + 1, $j - $i - 1);
                $name = preg_replace_callback('/#([0-9A-Fa-f]{2})/', fn ($mm) => chr(hexdec($mm[1])), $name) ?? $name;
                $operands[] = ['n' => $name];
                $i = $j;
                continue;
            }

            if ($ch === '+' || $ch === '-' || $ch === '.' || ctype_digit($ch)) {
                $j = $i;
                while ($j < $len && strpos('0123456789+-.eE', $content[$j]) !== false) {
                    $j++;
                }
                $operands[] = ['num' => (float) substr($content, $i, $j - $i)];
                $i = $j;
                continue;
            }

            $j = $i;
            while ($j < $len && ! ctype_space($content[$j]) && ! self::isDelim($content[$j])) {
                $j++;
            }
            if ($j === $i) {
                $i++;
                continue;
            }
            $op = substr($content, $i, $j - $i);
            $i = $j;

            if ($op === 'BI') {
                if (preg_match('/\sEI(?=\s|$)/', $content, $em, PREG_OFFSET_CAPTURE, $i)) {
                    $i = $em[0][1] + strlen($em[0][0]);
                } else {
                    $i = $len;
                }
                $operands = [];
                continue;
            }

            if (in_array($op, ['true', 'false', 'null'], true)) {
                $operands[] = ['raw' => $op];
                continue;
            }

            self::prosesOperator($op, $operands, $state, $items, $fontMap, $fonts);
            $operands = [];
        }

        return $items;
    }

    private static function prosesOperator(string $op, array $ops, array &$st, array &$items, array $fontMap, array $fonts): void
    {
        $num = static function ($v): float {
            return is_array($v) && array_key_exists('num', $v) ? (float) $v['num'] : 0.0;
        };
        $count = count($ops);
        $last = $count > 0 ? $ops[$count - 1] : null;

        switch ($op) {
            case 'q':
                $st['stack'][] = $st['ctm'];
                break;
            case 'Q':
                if ($st['stack'] !== []) {
                    $st['ctm'] = array_pop($st['stack']);
                }
                break;
            case 'cm':
                if ($count >= 6) {
                    $m = array_map($num, array_slice($ops, -6));
                    $st['ctm'] = self::multiply($m, $st['ctm']);
                }
                break;
            case 'BT':
                $st['tm'] = [1.0, 0.0, 0.0, 1.0, 0.0, 0.0];
                $st['tlm'] = $st['tm'];
                break;
            case 'Tf':
                if ($count >= 2) {
                    $nameOp = $ops[$count - 2];
                    $sizeOp = $ops[$count - 1];
                    if (is_array($nameOp) && isset($nameOp['n'])) {
                        $st['font'] = $nameOp['n'];
                    }
                    if (is_array($sizeOp) && array_key_exists('num', $sizeOp)) {
                        $st['size'] = (float) $sizeOp['num'];
                    }
                }
                break;
            case 'TL':
                $st['leading'] = $num($last);
                break;
            case 'Tc':
                $st['tc'] = $num($last);
                break;
            case 'Tw':
                $st['tw'] = $num($last);
                break;
            case 'Tz':
                $st['hscale'] = $num($last) / 100.0;
                break;
            case 'Ts':
                $st['rise'] = $num($last);
                break;
            case 'Td':
            case 'TD':
                if ($count >= 2) {
                    $tx = $num($ops[$count - 2]);
                    $ty = $num($ops[$count - 1]);
                    if ($op === 'TD') {
                        $st['leading'] = -$ty;
                    }
                    $st['tlm'] = self::multiply([1.0, 0.0, 0.0, 1.0, $tx, $ty], $st['tlm']);
                    $st['tm'] = $st['tlm'];
                }
                break;
            case 'Tm':
                if ($count >= 6) {
                    $m = array_map($num, array_slice($ops, -6));
                    $st['tlm'] = $m;
                    $st['tm'] = $m;
                }
                break;
            case 'T*':
                $st['tlm'] = self::multiply([1.0, 0.0, 0.0, 1.0, 0.0, -$st['leading']], $st['tlm']);
                $st['tm'] = $st['tlm'];
                break;
            case 'Tj':
                if (is_array($last) && isset($last['s'])) {
                    self::tampilkanTeks($last['s'], $st, $items, $fontMap, $fonts);
                }
                break;
            case "'":
                $st['tlm'] = self::multiply([1.0, 0.0, 0.0, 1.0, 0.0, -$st['leading']], $st['tlm']);
                $st['tm'] = $st['tlm'];
                if (is_array($last) && isset($last['s'])) {
                    self::tampilkanTeks($last['s'], $st, $items, $fontMap, $fonts);
                }
                break;
            case '"':
                if ($count >= 3) {
                    $st['tw'] = $num($ops[$count - 3]);
                    $st['tc'] = $num($ops[$count - 2]);
                    $st['tlm'] = self::multiply([1.0, 0.0, 0.0, 1.0, 0.0, -$st['leading']], $st['tlm']);
                    $st['tm'] = $st['tlm'];
                    if (is_array($last) && isset($last['s'])) {
                        self::tampilkanTeks($last['s'], $st, $items, $fontMap, $fonts);
                    }
                }
                break;
            case 'TJ':
                if (is_array($last) && isset($last['a']) && is_array($last['a'])) {
                    self::tampilkanTJ($last['a'], $st, $items, $fontMap, $fonts);
                }
                break;
            default:
                break;
        }
    }

    private static function tampilkanTeks(string $bytes, array &$st, array &$items, array $fontMap, array $fonts): void
    {
        $fid = $fontMap[$st['font']] ?? null;
        $font = ($fid !== null && isset($fonts[$fid])) ? $fonts[$fid] : null;
        $text = self::decodeString($bytes, $font);

        $trm = self::multiply($st['tm'], $st['ctm']);
        $x = $trm[4];
        $y = $trm[5] + $st['rise'];
        $det = abs($trm[0] * $trm[3] - $trm[1] * $trm[2]);
        $eff = abs($st['size']) * ($det > 0 ? sqrt($det) : 1.0);
        $teks = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]+/', '', $text) ?? $text);

        if ($teks !== '') {
            $items[] = [
                'x' => $x,
                'y' => $y,
                'text' => $teks,
                'size' => max(1.0, $eff),
                'width' => max(1.0, mb_strlen($teks) * max(1.0, $eff) * 0.5 * max(0.1, abs($st['hscale']))),
            ];
        }

        $advance = self::hitungLanjut($text, $st);
        if ($advance != 0.0) {
            $st['tm'] = self::multiply([1.0, 0.0, 0.0, 1.0, $advance, 0.0], $st['tm']);
        }
    }

    private static function tampilkanTJ(array $arr, array &$st, array &$items, array $fontMap, array $fonts): void
    {
        $fid = $fontMap[$st['font']] ?? null;
        $font = ($fid !== null && isset($fonts[$fid])) ? $fonts[$fid] : null;

        $text = '';
        $pendingSpace = false;
        $adjTotal = 0.0;

        foreach ($arr as $el) {
            if (! is_array($el)) {
                continue;
            }
            if (array_key_exists('num', $el)) {
                $adj = (float) $el['num'];
                if ($adj <= -200) {
                    $pendingSpace = true;
                }
                $adjTotal += -$adj / 1000.0 * abs($st['size']) * $st['hscale'];
                continue;
            }
            if (isset($el['s'])) {
                if ($pendingSpace && $text !== '' && ! str_ends_with($text, ' ')) {
                    $text .= ' ';
                }
                $pendingSpace = false;
                $text .= self::decodeString($el['s'], $font);
            }
        }

        if ($text === '') {
            return;
        }

        $trm = self::multiply($st['tm'], $st['ctm']);
        $x = $trm[4];
        $y = $trm[5] + $st['rise'];
        $det = abs($trm[0] * $trm[3] - $trm[1] * $trm[2]);
        $eff = abs($st['size']) * ($det > 0 ? sqrt($det) : 1.0);
        $teks = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]+/', '', $text) ?? $text);

        if ($teks !== '') {
            $items[] = [
                'x' => $x,
                'y' => $y,
                'text' => $teks,
                'size' => max(1.0, $eff),
                'width' => max(1.0, mb_strlen($teks) * max(1.0, $eff) * 0.5 * max(0.1, abs($st['hscale']))),
            ];
        }

        $advance = self::hitungLanjut($text, $st) + $adjTotal;
        if ($advance != 0.0) {
            $st['tm'] = self::multiply([1.0, 0.0, 0.0, 1.0, $advance, 0.0], $st['tm']);
        }
    }

    private static function hitungLanjut(string $text, array $st): float
    {
        $count = mb_strlen($text);
        if ($count === 0) {
            return 0.0;
        }
        $spaces = substr_count($text, ' ');
        $fs = abs($st['size']);
        $hs = $st['hscale'];

        return ($count * 0.5 * $fs * $hs) + ($count * $st['tc'] * $hs) + ($spaces * $st['tw'] * $hs);
    }

    private static function decodeString(string $bytes, ?array $font): string
    {
        if ($bytes === '') {
            return '';
        }

        $tu = $font['tounicode'] ?? null;
        if (is_array($tu) && ! empty($tu['map'])) {
            $map = $tu['map'];
            $preferred = (int) ($tu['preferred'] ?? 1);
            $len = strlen($bytes);
            $out = '';
            $i = 0;

            while ($i < $len) {
                $decoded = null;
                $step = $preferred;

                if ($i + $preferred <= $len) {
                    $hex = strtoupper(bin2hex(substr($bytes, $i, $preferred)));
                    if (isset($map[$hex])) {
                        $decoded = $map[$hex];
                    }
                }
                if ($decoded === null && $preferred !== 1 && $i + 1 <= $len) {
                    $hex = strtoupper(bin2hex(substr($bytes, $i, 1)));
                    if (isset($map[$hex])) {
                        $decoded = $map[$hex];
                        $step = 1;
                    }
                }
                if ($decoded === null && $preferred === 1 && $i + 2 <= $len) {
                    $hex = strtoupper(bin2hex(substr($bytes, $i, 2)));
                    if (isset($map[$hex])) {
                        $decoded = $map[$hex];
                        $step = 2;
                    }
                }
                if ($decoded !== null) {
                    $out .= $decoded;
                    $i += $step;
                    continue;
                }

                $byte = $bytes[$i];
                $ord = ord($byte);
                if (! empty($font['encoding'][$ord])) {
                    $out .= $font['encoding'][$ord];
                } else {
                    $out .= self::cp1252Char($byte);
                }
                $i++;
            }

            return $out;
        }

        if (! empty($font['encoding'])) {
            $out = '';
            $len = strlen($bytes);
            for ($i = 0; $i < $len; $i++) {
                $num = ord($bytes[$i]);
                $out .= $font['encoding'][$num] ?? self::cp1252Char($bytes[$i]);
            }

            return $out;
        }

        $utf8 = @mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');

        return $utf8 !== false ? $utf8 : $bytes;
    }

    private static function cp1252Char(string $byte): string
    {
        $ord = ord($byte);
        if ($ord < 32) {
            return '';
        }
        $utf8 = @mb_convert_encoding($byte, 'UTF-8', 'Windows-1252');

        return $utf8 !== false ? $utf8 : $byte;
    }

    /* ====================================================== Tokenizer */

    private static function isDelim(string $ch): bool
    {
        return $ch !== '' && strpos('()<>[]{}/%', $ch) !== false;
    }

    /** @return array{0:string,1:int} */
    private static function bacaStringLiteral(string $s, int $start): array
    {
        $len = strlen($s);
        $i = $start + 1;
        $depth = 1;
        $out = '';

        while ($i < $len) {
            $c = $s[$i];
            if ($c === '\\') {
                $i++;
                if ($i >= $len) {
                    break;
                }
                $e = $s[$i];
                if ($e === 'n') {
                    $out .= "\n";
                    $i++;
                } elseif ($e === 'r') {
                    $out .= "\r";
                    $i++;
                } elseif ($e === 't') {
                    $out .= "\t";
                    $i++;
                } elseif ($e === 'b') {
                    $out .= "\x08";
                    $i++;
                } elseif ($e === 'f') {
                    $out .= "\f";
                    $i++;
                } elseif ($e === "\r") {
                    $i++;
                    if ($i < $len && $s[$i] === "\n") {
                        $i++;
                    }
                } elseif ($e === "\n") {
                    $i++;
                } elseif ($e >= '0' && $e <= '7') {
                    $oct = '';
                    for ($k = 0; $k < 3 && $i < $len && $s[$i] >= '0' && $s[$i] <= '7'; $k++, $i++) {
                        $oct .= $s[$i];
                    }
                    $out .= chr(octdec($oct) & 0xFF);
                } else {
                    $out .= $e;
                    $i++;
                }
                continue;
            }
            if ($c === '(') {
                $depth++;
                $out .= $c;
                $i++;
                continue;
            }
            if ($c === ')') {
                $depth--;
                $i++;
                if ($depth === 0) {
                    break;
                }
                $out .= $c;
                continue;
            }
            $out .= $c;
            $i++;
        }

        return [$out, $i];
    }

    /** @return array{0:array<int, array<string, mixed>>,1:int} */
    private static function bacaArray(string $s, int $start): array
    {
        $len = strlen($s);
        $i = $start + 1;
        $arr = [];

        while ($i < $len) {
            $c = $s[$i];
            if (ctype_space($c) || $c === "\0") {
                $i++;
                continue;
            }
            if ($c === ']') {
                $i++;
                break;
            }
            if ($c === '(') {
                [$str, $i] = self::bacaStringLiteral($s, $i);
                $arr[] = ['s' => $str];
                continue;
            }
            if ($c === '<') {
                if (substr($s, $i, 2) === '<<') {
                    $i = self::lewatiDict($s, $i);
                    continue;
                }
                $end = strpos($s, '>', $i + 1);
                if ($end === false) {
                    $i = $len;
                    break;
                }
                $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($s, $i + 1, $end - $i - 1)) ?? '';
                if (strlen($hex) % 2 === 1) {
                    $hex .= '0';
                }
                $arr[] = ['s' => $hex !== '' ? (hex2bin($hex) ?: '') : ''];
                $i = $end + 1;
                continue;
            }
            if ($c === '/') {
                $j = $i + 1;
                while ($j < $len && ! ctype_space($s[$j]) && ! self::isDelim($s[$j])) {
                    $j++;
                }
                $arr[] = ['n' => substr($s, $i + 1, $j - $i - 1)];
                $i = $j;
                continue;
            }
            if ($c === '[') {
                [$sub, $i] = self::bacaArray($s, $i);
                $arr[] = ['a' => $sub];
                continue;
            }
            if ($c === '+' || $c === '-' || $c === '.' || ctype_digit($c)) {
                $j = $i;
                while ($j < $len && strpos('0123456789+-.eE', $s[$j]) !== false) {
                    $j++;
                }
                $arr[] = ['num' => (float) substr($s, $i, $j - $i)];
                $i = $j;
                continue;
            }
            $j = $i;
            while ($j < $len && ! ctype_space($s[$j]) && ! self::isDelim($s[$j])) {
                $j++;
            }
            if ($j === $i) {
                $i++;
                continue;
            }
            $arr[] = ['raw' => substr($s, $i, $j - $i)];
            $i = $j;
        }

        return [$arr, $i];
    }

    private static function lewatiDict(string $s, int $start): int
    {
        $len = strlen($s);
        $depth = 0;
        $i = $start;
        while ($i < $len - 1) {
            $dua = substr($s, $i, 2);
            if ($dua === '<<') {
                $depth++;
                $i += 2;
                continue;
            }
            if ($dua === '>>') {
                $depth--;
                $i += 2;
                if ($depth <= 0) {
                    return $i;
                }
                continue;
            }
            if ($s[$i] === '(') {
                $i = self::akhirStringLiteral($s, $i) + 1;
                continue;
            }
            $i++;
        }

        return $len;
    }

    /* ====================================================== Matriks & baris */

    /** @param array<int, float> $m1 @param array<int, float> $m2 @return array<int, float> */
    private static function multiply(array $m1, array $m2): array
    {
        [$a1, $b1, $c1, $d1, $e1, $f1] = $m1;
        [$a2, $b2, $c2, $d2, $e2, $f2] = $m2;

        return [
            $a1 * $a2 + $b1 * $c2,
            $a1 * $b2 + $b1 * $d2,
            $c1 * $a2 + $d1 * $c2,
            $c1 * $b2 + $d1 * $d2,
            $e1 * $a2 + $f1 * $c2 + $e2,
            $e1 * $b2 + $f1 * $d2 + $f2,
        ];
    }

    /** @return array<int, array<int, string>> */
    private static function itemsKeBaris(array $items): array
    {
        if ($items === []) {
            return [];
        }

        usort($items, static function (array $a, array $b): int {
            if (abs($b['y'] - $a['y']) > 0.5) {
                return $b['y'] <=> $a['y'];
            }

            return $a['x'] <=> $b['x'];
        });

        $groups = [];
        $current = [];
        $refY = null;
        $refSize = 10.0;

        foreach ($items as $it) {
            if ($refY === null) {
                $refY = $it['y'];
                $refSize = $it['size'];
                $current[] = $it;
                continue;
            }
            $toleransi = max(2.5, 0.45 * max($refSize, $it['size']));
            if (abs($it['y'] - $refY) <= $toleransi) {
                $current[] = $it;
                $refY = ($refY * (count($current) - 1) + $it['y']) / count($current);
            } else {
                $groups[] = $current;
                $current = [$it];
                $refY = $it['y'];
                $refSize = $it['size'];
            }
        }
        if ($current !== []) {
            $groups[] = $current;
        }

        $rows = [];
        foreach ($groups as $group) {
            usort($group, static fn (array $a, array $b): int => $a['x'] <=> $b['x']);
            $cells = [];
            $cur = '';
            $prevEnd = null;
            $prevSize = 10.0;

            foreach ($group as $it) {
                $gap = $prevEnd === null ? null : ($it['x'] - $prevEnd);
                $threshold = max(4.0, 0.9 * max($prevSize, $it['size']));
                $spaceThreshold = 0.18 * max($prevSize, $it['size']);

                if ($cur === '') {
                    $cur = $it['text'];
                } elseif ($gap !== null && $gap > $threshold) {
                    $cells[] = trim($cur);
                    $cur = $it['text'];
                } else {
                    $needSpace = $cur !== '' && ! str_ends_with($cur, ' ') && ! str_starts_with($it['text'], ' ')
                        && $gap !== null && $gap > $spaceThreshold;
                    $cur .= ($needSpace ? ' ' : '').$it['text'];
                }

                $prevEnd = $it['x'] + $it['width'];
                $prevSize = $it['size'];
            }
            if (trim($cur) !== '') {
                $cells[] = trim($cur);
            }

            $cells = array_values(array_filter($cells, static fn (string $c): bool => $c !== ''));
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function normalisasiBaris(array $rows): array
    {
        $hasil = [];

        foreach ($rows as $cells) {
            $cells = array_values(array_filter(
                array_map(static fn ($c) => trim(preg_replace('/\s+/u', ' ', (string) $c) ?? (string) $c), $cells),
                static fn ($c) => $c !== ''
            ));
            if ($cells === []) {
                continue;
            }

            $gabung = implode(' ', $cells);
            $lower = mb_strtolower($gabung);

            if (str_contains($lower, 'petunjuk pengisian')
                || str_contains($lower, 'isi kolom')
                || str_contains($lower, 'jangan mengubah')
                || str_contains($lower, 'kosongkan kolom')
                || str_contains($lower, 'nama kolom')
                || str_contains($lower, 'konteks:')
                || str_contains($lower, 'periode:')) {
                continue;
            }
            if (preg_match('/^\d+\.\s+/u', $gabung)) {
                continue;
            }
            if (count($cells) > 1 && preg_match('/^\d+\.$/', $cells[0])) {
                continue;
            }

            $punyaNis = preg_match('/\bnis\b/u', $lower) === 1;
            $punyaNamaAtauNilai = preg_match('/\b(nama|nilai)\b/u', $lower) === 1;
            if ($punyaNis && $punyaNamaAtauNilai) {
                continue;
            }

            if (count($cells) === 1) {
                $satu = $cells[0];
                if (preg_match('/^\d{1,3}$/', $satu)) {
                    continue;
                }
                $pecah = preg_split('/\s{2,}|\t+/', $satu) ?: [];
                $pecah = array_values(array_filter(array_map('trim', $pecah), static fn ($c) => $c !== ''));
                if (count($pecah) > 1) {
                    $cells = $pecah;
                } elseif (preg_match('/^(\S+)\s+(.+?)\s+([+-]?\d+(?:[.,]\d+)?%?)$/u', $satu, $m)) {
                    $cells = [$m[1], $m[2], $m[3]];
                } elseif (preg_match('/^(\S+)\s+(.+)$/u', $satu, $m)) {
                    $cells = [$m[1], $m[2], ''];
                }
            }

            // Kolom "No" di depan (mis. 1 | 2025001 | Ahmad | 90).
            if (count($cells) >= 4 && preg_match('/^\d{1,3}$/', $cells[0]) && preg_match('/\d/', $cells[1])) {
                array_shift($cells);
            }

            if (count($cells) >= 3) {
                $nis = $cells[0];
                $idxNilai = null;
                for ($i = count($cells) - 1; $i >= 2; $i--) {
                    $cand = rtrim($cells[$i], '%');
                    if (preg_match('/^[+-]?\d+(?:[.,]\d+)?$/u', $cand)) {
                        $idxNilai = $i;
                        break;
                    }
                }
                if ($idxNilai === null) {
                    $idxNilai = count($cells) - 1;
                }
                $nilai = $cells[$idxNilai];
                $nama = implode(' ', array_slice($cells, 1, $idxNilai - 1));
                $cells = [$nis, $nama, $nilai];
            } elseif (count($cells) === 2) {
                $cells = [$cells[0], $cells[1], ''];
            } else {
                $cells = [$cells[0], '', ''];
            }

            if (! preg_match('/\d/', $cells[0])) {
                continue;
            }

            $hasil[] = $cells;
        }

        return $hasil;
    }
}
