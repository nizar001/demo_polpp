<?php
/** Penulis XLSX sederhana (tanpa library) memakai ZipArchive */
class SimpleXlsx {
    private static function col(int $i): string { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s; return $s; }
    private static function esc($v): string { return htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

    public static function build(array $headers, array $rows, string $sheet = 'Data', ?string $title = null, array $widths = []): string {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $hr = $title ? 3 : 1; $nc = count($headers);
        $x .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="' . $hr . '" topLeftCell="A' . ($hr + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        $x .= '<sheetFormatPr defaultRowHeight="18"/><cols>';
        for ($i = 0; $i < $nc; $i++) $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . ($widths[$i] ?? 18) . '" customWidth="1"/>';
        $x .= '</cols><sheetData>';
        $r = 1;
        if ($title) { $x .= '<row r="1" ht="26" customHeight="1"><c r="A1" s="2" t="inlineStr"><is><t>' . self::esc($title) . '</t></is></c></row>'; $r = 3; }
        $x .= '<row r="' . $r . '" ht="24" customHeight="1">';
        foreach ($headers as $i => $h) $x .= '<c r="' . self::col($i) . $r . '" s="1" t="inlineStr"><is><t>' . self::esc($h) . '</t></is></c>';
        $x .= '</row>';
        foreach ($rows as $row) {
            $r++; $x .= '<row r="' . $r . '">';
            $i = 0;
            foreach ($row as $v) {
                $ref = self::col($i++) . $r;
                if ($v === null || $v === '') $x .= '<c r="' . $ref . '" s="3"/>';
                elseif (is_int($v) || is_float($v)) $x .= '<c r="' . $ref . '" s="3"><v>' . $v . '</v></c>';
                else $x .= '<c r="' . $ref . '" s="3" t="inlineStr"><is><t xml:space="preserve">' . self::esc($v) . '</t></is></c>';
            }
            $x .= '</row>';
        }
        $x .= '</sheetData><autoFilter ref="A' . $hr . ':' . self::col($nc - 1) . max($hr, $r) . '"/><pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/><pageSetup orientation="landscape" paperSize="9" fitToHeight="0"/></worksheet>';
        return $x;
    }

    public static function download(string $filename, array $headers, array $rows, string $sheet = 'Data', ?string $title = null, array $widths = []): void {
        $tmp = tempnam(sys_get_temp_dir(), 'xl'); $z = new ZipArchive();
        $z->open($tmp, ZipArchive::OVERWRITE);
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . self::esc(mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/', '', $sheet), 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="15"/><color rgb="FF0F1A2E"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0F1A2E"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFDCE2EB"/></left><right style="thin"><color rgb="FFDCE2EB"/></right><top style="thin"><color rgb="FFDCE2EB"/></top><bottom style="thin"><color rgb="FFDCE2EB"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs></styleSheet>');
        $z->addFromString('xl/worksheets/sheet1.xml', self::build($headers, $rows, $sheet, $title, $widths));
        $z->close();
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) . '.xlsx"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp); @unlink($tmp); exit;
    }
}
