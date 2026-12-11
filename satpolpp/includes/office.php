<?php
declare(strict_types=1);

/* ============ Excel (.xlsx) & CSV ============ */

function col_index(string $letters): int {
    $n = 0;
    foreach (str_split(strtoupper($letters)) as $ch) $n = $n * 26 + (ord($ch) - 64);
    return $n - 1;
}
function col_letter(int $i): string {
    $s = '';
    for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
    return $s;
}

/** Membaca sheet pertama .xlsx tanpa pustaka tambahan. Mengembalikan array baris -> array sel. */
function xlsx_read(string $path): array {
    $z = new ZipArchive();
    if ($z->open($path) !== true) throw new RuntimeException('File Excel tidak bisa dibuka. Pastikan formatnya .xlsx.');
    $ss = [];
    $x = $z->getFromName('xl/sharedStrings.xml');
    if ($x !== false) {
        $sx = simplexml_load_string($x);
        if ($sx) foreach ($sx->si as $si) {
            $t = '';
            if (isset($si->t)) $t = (string)$si->t;
            else foreach ($si->r as $r) $t .= (string)$r->t;
            $ss[] = $t;
        }
    }
    $sheet = 'xl/worksheets/sheet1.xml';
    $wb = $z->getFromName('xl/workbook.xml');
    $rl = $z->getFromName('xl/_rels/workbook.xml.rels');
    if ($wb !== false && $rl !== false) {
        $w = simplexml_load_string($wb);
        $sh = $w && isset($w->sheets->sheet[0]) ? $w->sheets->sheet[0] : null;
        if ($sh) {
            $rid = (string)($sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] ?? '');
            $rx = simplexml_load_string($rl);
            if ($rx) foreach ($rx->Relationship as $r) {
                if ((string)$r['Id'] === $rid) $sheet = 'xl/' . ltrim((string)preg_replace('~^/?xl/~', '', (string)$r['Target']), '/');
            }
        }
    }
    $sxml = $z->getFromName($sheet);
    $z->close();
    if ($sxml === false) throw new RuntimeException('Lembar kerja pertama tidak ditemukan di file Excel.');
    $doc = simplexml_load_string($sxml);
    if (!$doc) throw new RuntimeException('Isi file Excel tidak terbaca.');
    $out = [];
    foreach ($doc->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $c) {
            preg_match('/^([A-Z]+)/', (string)$c['r'], $m);
            $ci = isset($m[1]) ? col_index($m[1]) : count($cells);
            $t = (string)$c['t'];
            if ($t === 's') $v = $ss[(int)$c->v] ?? '';
            elseif ($t === 'inlineStr') {
                $v = '';
                if (isset($c->is->t)) $v = (string)$c->is->t;
                else foreach ($c->is->r as $rr) $v .= (string)$rr->t;
            } else $v = (string)$c->v;
            $cells[$ci] = trim($v);
        }
        if ($cells) {
            $line = [];
            for ($i = 0, $max = max(array_keys($cells)); $i <= $max; $i++) $line[] = $cells[$i] ?? '';
            $out[] = $line;
        }
    }
    return $out;
}

function csv_read(string $path): array {
    $raw = (string)file_get_contents($path);
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
    $first = strtok($raw, "\n") ?: '';
    $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
    $out = [];
    $fh = fopen('php://temp', 'r+'); fwrite($fh, $raw); rewind($fh);
    while (($r = fgetcsv($fh, 0, $delim)) !== false) {
        if ($r === [null]) continue;
        $out[] = array_map(fn($v) => trim((string)$v), $r);
    }
    fclose($fh);
    return $out;
}

function norm_key(string $h): string {
    $h = mb_strtolower(trim($h));
    $h = preg_replace('/[^a-z0-9]+/', '_', $h) ?? '';
    return trim($h, '_');
}

/** Baris pertama = judul kolom. Hasil: ['headers'=>[key...], 'labels'=>[asli...], 'data'=>[assoc...]] */
function table_from_rows(array $rows): array {
    $rows = array_values(array_filter($rows, fn($r) => implode('', $r) !== ''));
    if (count($rows) < 2) throw new RuntimeException('Data kosong. Baris pertama harus berisi judul kolom dan minimal ada satu baris data.');
    $labels = $rows[0];
    $keys = []; $seen = [];
    foreach ($labels as $i => $l) {
        $k = norm_key((string)$l) ?: 'kolom_' . ($i + 1);
        if (isset($seen[$k])) $k .= '_' . (++$seen[$k]); else $seen[$k] = 1;
        $keys[] = $k;
    }
    $data = [];
    foreach (array_slice($rows, 1) as $r) {
        $a = [];
        foreach ($keys as $i => $k) {
            $v = (string)($r[$i] ?? '');
            // Tanggal Excel (angka seri) -> tanggal Indonesia, jika judul kolomnya berbau tanggal
            if (preg_match('/tgl|tanggal|lahir/', $k) && preg_match('/^\d{5}(\.\d+)?$/', $v) && (float)$v > 20000 && (float)$v < 80000) {
                $v = tgl_id(gmdate('Y-m-d', (int)(((float)$v - 25569) * 86400)));
            }
            $a[$k] = $v;
        }
        $data[] = $a;
    }
    return ['headers' => $keys, 'labels' => $labels, 'data' => $data];
}

function read_table_file(string $path, string $ext): array {
    $rows = strtolower($ext) === 'csv' ? csv_read($path) : xlsx_read($path);
    return table_from_rows($rows);
}

/** Membuat berkas .xlsx sederhana (judul tebal, lebar kolom otomatis). Mengembalikan path file sementara. */
function xlsx_write(array $rows, string $sheetName = 'Data'): string {
    $esc = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $widths = [];
    foreach ($rows as $r) foreach (array_values($r) as $i => $v) $widths[$i] = max($widths[$i] ?? 8, min(60, mb_strlen((string)$v) + 2));
    $cols = '';
    foreach ($widths as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    $sd = '';
    foreach (array_values($rows) as $ri => $r) {
        $sd .= '<row r="' . ($ri + 1) . '">';
        foreach (array_values($r) as $ci => $v) {
            $ref = col_letter($ci) . ($ri + 1);
            $st = $ri === 0 ? ' s="1"' : '';
            if (is_int($v) || is_float($v)) $sd .= '<c r="' . $ref . '"' . $st . '><v>' . $v . '</v></c>';
            else $sd .= '<c r="' . $ref . '"' . $st . ' t="inlineStr"><is><t xml:space="preserve">' . $esc($v) . '</t></is></c>';
        }
        $sd .= '</row>';
    }
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="' . $ns . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $esc(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $sheetName) ?? 'Data', 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="' . $ns . '"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1E40AF"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs></styleSheet>',
        'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="' . $ns . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>' . $sd . '</sheetData></worksheet>',
    ];
    return zip_from_strings($files);
}

function zip_from_strings(array $files): string {
    $tmp = tempnam(sys_get_temp_dir(), 'sip');
    $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Gagal membuat berkas ZIP.');
    foreach ($files as $n => $c) $z->addFromString($n, $c);
    $z->close();
    return $tmp;
}

function send_temp_file(string $tmp, string $name, bool $delete = true): never {
    while (ob_get_level()) ob_end_clean();
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $mime = ['xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'zip' => 'application/zip'][$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($tmp));
    header('Content-Disposition: attachment; filename="' . rawurlencode($name) . '"');
    readfile($tmp);
    if ($delete) @unlink($tmp);
    exit;
}

/* ============ Word (.docx) ============ */

/** Membuat .docx sederhana dari daftar paragraf. Tiap item: string atau ['t'=>teks,'b'=>bool,'a'=>left|center|right|both,'sz'=>pt,'u'=>bool] */
function docx_make(array $paras): string {
    $esc = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $body = '';
    foreach ($paras as $p) {
        if (is_string($p)) $p = ['t' => $p];
        $rpr = '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>'
            . (!empty($p['b']) ? '<w:b/>' : '') . (!empty($p['u']) ? '<w:u w:val="single"/>' : '')
            . '<w:sz w:val="' . (int)(($p['sz'] ?? 12) * 2) . '"/>';
        $body .= '<w:p><w:pPr><w:spacing w:after="120"/><w:jc w:val="' . ($p['a'] ?? 'left') . '"/></w:pPr><w:r><w:rPr>' . $rpr . '</w:rPr><w:t xml:space="preserve">' . $esc($p['t'] ?? '') . '</w:t></w:r></w:p>';
    }
    $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
    return zip_from_strings([
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
        'word/document.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document ' . $w . '><w:body>' . $body . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1247" w:bottom="1134" w:left="1247" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr></w:body></w:document>',
    ]);
}

/** Ganti {{kolom}} pada XML Word. Penanda yang terpecah di beberapa "run" digabung per paragraf. */
function docx_replace_xml(string $xml, array $vars): string {
    return (string)preg_replace_callback('~<w:p[ >].*?</w:p>~s', function (array $m) use ($vars) {
        $p = $m[0];
        if (!preg_match_all('~<w:t(?: [^>]*)?>(.*?)</w:t>~s', $p, $tm)) return $p;
        $full = implode('', $tm[1]);
        if (strpos($full, '{{') === false) return $p;
        $new = preg_replace_callback('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', function ($k) use ($vars) {
            $key = strtolower($k[1]);
            return array_key_exists($key, $vars) ? htmlspecialchars((string)$vars[$key], ENT_XML1 | ENT_QUOTES, 'UTF-8') : $k[0];
        }, $full);
        $i = 0;
        return (string)preg_replace_callback('~<w:t(?: [^>]*)?>.*?</w:t>~s', function () use (&$i, $new) {
            return $i++ === 0 ? '<w:t xml:space="preserve">' . $new . '</w:t>' : '<w:t></w:t>';
        }, $p);
    }, $xml);
}

function docx_merge(string $tpl, array $vars, string $out): void {
    if (!copy($tpl, $out)) throw new RuntimeException('Gagal menyalin template Word.');
    $z = new ZipArchive();
    if ($z->open($out) !== true) throw new RuntimeException('Template Word tidak bisa dibuka.');
    for ($i = 0; $i < $z->numFiles; $i++) {
        $n = (string)$z->getNameIndex($i);
        if (preg_match('~^word/(document|header\d*|footer\d*)\.xml$~', $n)) {
            $x = $z->getFromName($n);
            if ($x !== false) $z->addFromString($n, docx_replace_xml($x, $vars));
        }
    }
    $z->close();
}

/** Daftar {{penanda}} yang ada pada template Word (gabungan teks per paragraf). */
function docx_placeholders(string $tpl): array {
    $z = new ZipArchive();
    if ($z->open($tpl) !== true) throw new RuntimeException('Template Word tidak bisa dibuka. Pastikan formatnya .docx.');
    $found = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
        $n = (string)$z->getNameIndex($i);
        if (!preg_match('~^word/(document|header\d*|footer\d*)\.xml$~', $n)) continue;
        $x = (string)$z->getFromName($n);
        if (preg_match_all('~<w:p[ >].*?</w:p>~s', $x, $ps)) foreach ($ps[0] as $p) {
            if (preg_match_all('~<w:t(?: [^>]*)?>(.*?)</w:t>~s', $p, $tm)) {
                if (preg_match_all('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', implode('', $tm[1]), $mm)) foreach ($mm[1] as $k) $found[strtolower($k)] = true;
            }
        }
    }
    $z->close();
    return array_keys($found);
}
