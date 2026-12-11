<?php
declare(strict_types=1);

/**
 * Pengubah HTML surat -> berkas .docx asli (tanpa pustaka tambahan).
 * Mendukung: paragraf, tebal/miring/garis bawah, ukuran huruf, rata teks, indentasi,
 * tabel (batas, lebar kolom, colspan/rowspan), daftar, garis, dan gambar/logo.
 */
final class DocxBuilder
{
    private const TEXT_W = 9071; // lebar area teks A4 (twips): 11906 - 1701 (kiri 3 cm) - 1134 (kanan 2 cm)
    private array $media = [];
    private int $rid = 10;
    private int $docPr = 1;

    public static function fromHtml(string $html): string
    {
        $b = new self();
        return $b->build($html);
    }

    /* ---------- util ---------- */
    private static function esc(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }
    private static function styles(DOMElement $el): array
    {
        $o = [];
        foreach (explode(';', (string)$el->getAttribute('style')) as $d) {
            if (strpos($d, ':') === false) continue;
            [$k, $v] = array_map('trim', explode(':', $d, 2));
            $o[strtolower($k)] = $v;
        }
        return $o;
    }
    /** px|pt|cm|mm -> twips */
    private static function twips(?string $v): ?int
    {
        if ($v === null || $v === '') return null;
        if (!preg_match('/^(-?[\d.]+)\s*(px|pt|cm|mm|em)?$/i', trim($v), $m)) return null;
        $n = (float)$m[1];
        return match (strtolower($m[2] ?? 'px')) { 'px' => (int)round($n * 15), 'pt' => (int)round($n * 20), 'cm' => (int)round($n * 567), 'mm' => (int)round($n * 56.7), 'em' => (int)round($n * 240), default => null };
    }
    private static function pct(?string $v): ?float
    {
        return ($v !== null && preg_match('/^([\d.]+)\s*%$/', trim($v), $m)) ? (float)$m[1] : null;
    }
    private static function len(?string $v): ?int
    {
        $p = self::pct($v);
        return $p !== null ? (int)round(self::TEXT_W * $p / 100) : self::twips($v);
    }
    /** margin / margin-xxx -> [top,right,bottom,left] twips (null jika tak ada) */
    private static function margins(array $st): array
    {
        $r = [null, null, null, null];
        if (isset($st['margin'])) {
            $p = preg_split('/\s+/', trim($st['margin'])) ?: [];
            $v = array_map(fn($x) => self::len($x === 'auto' ? '0' : $x), $p);
            $n = count($v);
            if ($n === 1) $r = [$v[0], $v[0], $v[0], $v[0]];
            elseif ($n === 2) $r = [$v[0], $v[1], $v[0], $v[1]];
            elseif ($n === 3) $r = [$v[0], $v[1], $v[2], $v[1]];
            elseif ($n >= 4) $r = [$v[0], $v[1], $v[2], $v[3]];
        }
        foreach (['margin-top' => 0, 'margin-right' => 1, 'margin-bottom' => 2, 'margin-left' => 3] as $k => $i) if (isset($st[$k])) $r[$i] = self::len($st[$k]);
        return $r;
    }

    /* ---------- gambar ---------- */
    private function localImage(string $src): ?array
    {
        $path = (string)(parse_url(html_entity_decode($src), PHP_URL_PATH) ?: '');
        if (BASE_URL !== '' && str_starts_with($path, BASE_URL . '/')) $path = substr($path, strlen(BASE_URL));
        $path = ltrim($path, '/');
        if (!preg_match('~^(assets|uploads)/[A-Za-z0-9._/-]+$~', $path) || str_contains($path, '..')) return null;
        $abs = APP_ROOT . '/' . $path;
        if (!is_file($abs)) return null;
        $info = @getimagesize($abs);
        if (!$info) return null;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $bin = (string)file_get_contents($abs);
        if ($ext === 'webp' || !in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
            if (!function_exists('imagecreatefromstring')) return null;
            $im = @imagecreatefromstring($bin);
            if (!$im) return null;
            ob_start(); imagepng($im); $bin = (string)ob_get_clean(); $ext = 'png';
        }
        return ['bin' => $bin, 'ext' => $ext === 'jpeg' ? 'jpg' : $ext, 'w' => $info[0], 'h' => $info[1]];
    }
    private function imageRun(DOMElement $img): string
    {
        $im = $this->localImage($img->getAttribute('src'));
        if (!$im) return '';
        $st = self::styles($img);
        $wpx = isset($st['width']) ? (self::twips($st['width']) ?? 0) / 15 : (float)$img->getAttribute('width');
        $hpx = isset($st['height']) && $st['height'] !== 'auto' ? (self::twips($st['height']) ?? 0) / 15 : (float)$img->getAttribute('height');
        if ($wpx <= 0 && $hpx <= 0) $wpx = min($im['w'], 120);
        if ($wpx <= 0) $wpx = $hpx * $im['w'] / $im['h'];
        if ($hpx <= 0) $hpx = $wpx * $im['h'] / $im['w'];
        $cx = (int)round($wpx * 9525); $cy = (int)round($hpx * 9525);
        $rid = 'rId' . (++$this->rid);
        $name = 'image' . (count($this->media) + 1) . '.' . $im['ext'];
        $this->media[] = [$name, $im['bin'], $rid];
        $id = $this->docPr++;
        return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="' . $cx . '" cy="' . $cy . '"/><wp:docPr id="' . $id . '" name="Gambar ' . $id . '"/>'
            . '<wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic><pic:nvPicPr><pic:cNvPr id="' . $id . '" name="' . $name . '"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    }

    /* ---------- inline ---------- */
    private function rpr(array $r): string
    {
        $x = '';
        if (!empty($r['b'])) $x .= '<w:b/>';
        if (!empty($r['i'])) $x .= '<w:i/>';
        if (!empty($r['caps'])) $x .= '<w:caps/>';
        if (!empty($r['s'])) $x .= '<w:strike/>';
        if (!empty($r['color'])) $x .= '<w:color w:val="' . $r['color'] . '"/>';
        if (!empty($r['sz'])) $x .= '<w:sz w:val="' . $r['sz'] . '"/><w:szCs w:val="' . $r['sz'] . '"/>';
        if (!empty($r['u'])) $x .= '<w:u w:val="single"/>';
        if (!empty($r['va'])) $x .= '<w:vertAlign w:val="' . $r['va'] . '"/>';
        return $x === '' ? '' : '<w:rPr>' . $x . '</w:rPr>';
    }
    private function runProps(DOMElement $el, array $r): array
    {
        $t = strtolower($el->nodeName); $st = self::styles($el);
        if (in_array($t, ['b', 'strong', 'th'], true)) $r['b'] = true;
        if (in_array($t, ['i', 'em'], true)) $r['i'] = true;
        if ($t === 'u') $r['u'] = true;
        if (in_array($t, ['s', 'strike'], true)) $r['s'] = true;
        if ($t === 'sub') $r['va'] = 'subscript';
        if ($t === 'sup') $r['va'] = 'superscript';
        if (preg_match('/^h([1-4])$/', $t, $m)) { $r['b'] = true; $r['sz'] = [1 => 32, 2 => 28, 3 => 26, 4 => 24][(int)$m[1]]; }
        if ($t === 'font' && $el->getAttribute('size') !== '') $r['sz'] = [1 => 16, 2 => 20, 3 => 24, 4 => 28, 5 => 36, 6 => 48, 7 => 72][(int)$el->getAttribute('size')] ?? 24;
        if (isset($st['font-weight']) && (strtolower($st['font-weight']) === 'bold' || (int)$st['font-weight'] >= 600)) $r['b'] = true;
        if (isset($st['font-style']) && stripos($st['font-style'], 'italic') !== false) $r['i'] = true;
        if (isset($st['text-decoration']) && stripos($st['text-decoration'], 'underline') !== false) $r['u'] = true;
        if (isset($st['text-decoration']) && stripos($st['text-decoration'], 'line-through') !== false) $r['s'] = true;
        if (isset($st['text-transform']) && strtolower($st['text-transform']) === 'uppercase') $r['caps'] = true;
        if (isset($st['font-size']) && preg_match('/^([\d.]+)\s*(pt|px)$/i', $st['font-size'], $m)) $r['sz'] = (int)round((float)$m[1] * (strtolower($m[2]) === 'pt' ? 2 : 1.5));
        if (isset($st['color']) && preg_match('/^#([0-9a-f]{6})$/i', $st['color'], $m)) $r['color'] = strtoupper($m[1]);
        return $r;
    }
    /** Kumpulkan segmen inline: ['t'=>teks,'r'=>rpr] atau ['x'=>xml] */
    private function collect(DOMNode $n, array $r, array &$seg): void
    {
        foreach ($n->childNodes as $c) {
            if ($c instanceof DOMText) {
                $t = preg_replace('/[ \t\r\n]+/', ' ', $c->nodeValue) ?? '';
                if ($t !== '') $seg[] = ['t' => $t, 'r' => $r];
            } elseif ($c instanceof DOMElement) {
                $tag = strtolower($c->nodeName);
                if ($tag === 'br') $seg[] = ['x' => '<w:r><w:br/></w:r>'];
                elseif ($tag === 'img') { $x = $this->imageRun($c); if ($x !== '') $seg[] = ['x' => $x]; }
                elseif (in_array($tag, ['script', 'style'], true)) continue;
                else $this->collect($c, $this->runProps($c, $r), $seg);
            }
        }
    }
    private function runsXml(array $seg): string
    {
        // buang spasi di awal & akhir paragraf
        $first = null; $last = null;
        foreach ($seg as $i => $s) if (isset($s['t'])) { $first ??= $i; $last = $i; }
        if ($first !== null) { $seg[$first]['t'] = ltrim($seg[$first]['t'], ' '); $seg[$last]['t'] = rtrim($seg[$last]['t'], ' '); }
        $o = '';
        foreach ($seg as $s) {
            if (isset($s['x'])) { $o .= $s['x']; continue; }
            if ($s['t'] === '') continue;
            $o .= '<w:r>' . $this->rpr($s['r']) . '<w:t xml:space="preserve">' . self::esc($s['t']) . '</w:t></w:r>';
        }
        return $o;
    }

    /* ---------- paragraf ---------- */
    private function para(array $nodes, ?DOMElement $el, array $ctx, array $extraSeg = [], string $extraP = ''): string
    {
        $st = $el ? self::styles($el) : [];
        $r = $ctx['r'] ?? [];
        if ($el) $r = $this->runProps($el, $r);
        $seg = $extraSeg;
        foreach ($nodes as $n) {
            if ($n instanceof DOMText) { $t = preg_replace('/[ \t\r\n]+/', ' ', $n->nodeValue) ?? ''; if ($t !== '') $seg[] = ['t' => $t, 'r' => $r]; }
            elseif ($n instanceof DOMElement) {
                $tag = strtolower($n->nodeName);
                if ($tag === 'br') $seg[] = ['x' => '<w:r><w:br/></w:r>'];
                elseif ($tag === 'img') { $x = $this->imageRun($n); if ($x !== '') $seg[] = ['x' => $x]; }
                elseif (!in_array($tag, ['script', 'style'], true)) $this->collect($n, $this->runProps($n, $r), $seg);
            }
        }
        $jc = $ctx['jc'] ?? null;
        $al = strtolower($st['text-align'] ?? ($el ? $el->getAttribute('align') : ''));
        if ($al !== '') $jc = ['left' => 'left', 'right' => 'right', 'center' => 'center', 'justify' => 'both'][$al] ?? $jc;
        if ($el && strtolower($el->nodeName) === 'center') $jc = 'center';
        [$mt, , $mb, $ml] = self::margins($st);
        $isP = $el && in_array(strtolower($el->nodeName), ['p', 'li', 'h1', 'h2', 'h3', 'h4', 'blockquote'], true);
        $before = $mt ?? 0; $after = $mb ?? ($isP ? 90 : 0);
        $left = ($ctx['ind'] ?? 0) + ($ml ?? 0);
        $first = isset($st['text-indent']) ? (self::twips($st['text-indent']) ?? 0) : 0;
        $p = '<w:pPr>' . $extraP . '<w:spacing w:before="' . max(0, $before) . '" w:after="' . max(0, $after) . '"/>';
        if ($left || $first) $p .= '<w:ind w:left="' . max(0, $left) . '" w:firstLine="' . $first . '"/>';
        if ($jc) $p .= '<w:jc w:val="' . $jc . '"/>';
        $p .= '</w:pPr>';
        return '<w:p>' . $p . $this->runsXml($seg) . '</w:p>';
    }

    /* ---------- blok ---------- */
    private const BLOCK = ['p', 'div', 'center', 'h1', 'h2', 'h3', 'h4', 'table', 'ul', 'ol', 'li', 'hr', 'blockquote'];

    private function blocks(DOMNode $parent, array $ctx): string
    {
        $out = ''; $buf = [];
        $flush = function () use (&$out, &$buf, $ctx) {
            $has = false;
            foreach ($buf as $n) if (($n instanceof DOMText && trim($n->nodeValue) !== '') || ($n instanceof DOMElement)) { $has = true; break; }
            if ($has) $out .= $this->para($buf, null, $ctx);
            $buf = [];
        };
        foreach ($parent->childNodes as $c) {
            if ($c instanceof DOMText) { $buf[] = $c; continue; }
            if (!($c instanceof DOMElement)) continue;
            $tag = strtolower($c->nodeName);
            if (in_array($tag, ['script', 'style'], true)) continue;
            if (in_array($tag, self::BLOCK, true)) { $flush(); $out .= $this->block($c, $tag, $ctx); }
            else $buf[] = $c;
        }
        $flush();
        return $out;
    }
    private function hasBlockChild(DOMElement $el): bool
    {
        foreach ($el->childNodes as $c) if ($c instanceof DOMElement && in_array(strtolower($c->nodeName), self::BLOCK, true)) return true;
        return false;
    }
    private function block(DOMElement $el, string $tag, array $ctx): string
    {
        $st = self::styles($el);
        if ($tag === 'table') return $this->table($el, $ctx);
        if ($tag === 'hr') return '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="6" w:space="1" w:color="000000"/></w:pBdr><w:spacing w:before="0" w:after="60"/></w:pPr></w:p>';
        if ($tag === 'ul' || $tag === 'ol') {
            $o = ''; $i = 0;
            foreach ($el->childNodes as $li) {
                if (!($li instanceof DOMElement) || strtolower($li->nodeName) !== 'li') continue;
                $i++;
                $mark = $tag === 'ul' ? '•' : $i . '.';
                $c2 = $ctx; $c2['ind'] = ($ctx['ind'] ?? 0) + 540;
                $nodes = iterator_to_array($li->childNodes);
                $o .= $this->para($nodes, $li, $c2, [['t' => $mark . ' ', 'r' => $ctx['r'] ?? []]]);
            }
            return $o;
        }
        $c2 = $ctx;
        $al = strtolower($st['text-align'] ?? $el->getAttribute('align'));
        if ($al !== '') $c2['jc'] = ['left' => 'left', 'right' => 'right', 'center' => 'center', 'justify' => 'both'][$al] ?? ($ctx['jc'] ?? null);
        if ($tag === 'center') $c2['jc'] = 'center';
        $spacer = fn(int $tw) => '<w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="' . max(20, $tw) . '" w:lineRule="exact"/></w:pPr></w:p>';
        if (isset($st['height']) && trim($el->textContent) === '' && !$el->getElementsByTagName('img')->length) {
            $h = self::twips($st['height']);
            if ($h) return $spacer($h);
        }
        if ($this->hasBlockChild($el)) {
            [$mt, , $mb, $ml] = self::margins($st);
            if ($ml) $c2['ind'] = ($ctx['ind'] ?? 0) + $ml;
            $c2['r'] = $this->runProps($el, $ctx['r'] ?? []);
            return ($mt ? $spacer($mt) : '') . $this->blocks($el, $c2) . ($mb ? $spacer($mb) : '');
        }
        return $this->para(iterator_to_array($el->childNodes), $el, $c2);
    }

    /* ---------- tabel ---------- */
    private function borderXml(string $css, string $side): string
    {
        if (!preg_match('/([\d.]+)px\s+(solid|double|dashed|dotted)/i', $css, $m)) return '';
        $val = ['solid' => 'single', 'double' => 'double', 'dashed' => 'dashed', 'dotted' => 'dotted'][strtolower($m[2])];
        $sz = max(2, (int)round((float)$m[1] * 6));
        return '<w:' . $side . ' w:val="' . $val . '" w:sz="' . $sz . '" w:space="0" w:color="000000"/>';
    }
    private function table(DOMElement $t, array $ctx): string
    {
        $st = self::styles($t);
        $rowsEl = [];
        foreach ($t->childNodes as $sec) {
            if (!($sec instanceof DOMElement)) continue;
            $n = strtolower($sec->nodeName);
            if ($n === 'tr') $rowsEl[] = $sec;
            elseif (in_array($n, ['thead', 'tbody', 'tfoot'], true)) foreach ($sec->childNodes as $tr) if ($tr instanceof DOMElement && strtolower($tr->nodeName) === 'tr') $rowsEl[] = $tr;
        }
        if (!$rowsEl) return '';
        // lebar total & kolom
        $avail = self::TEXT_W - ($ctx['ind'] ?? 0);
        $wAttr = $st['width'] ?? $t->getAttribute('width');
        $total = self::pct($wAttr) !== null ? (int)round($avail * self::pct($wAttr) / 100) : (self::twips($wAttr) ?: null);
        $ncols = 0;
        foreach ($rowsEl as $tr) { $s = 0; foreach ($tr->childNodes as $td) if ($td instanceof DOMElement && in_array(strtolower($td->nodeName), ['td', 'th'], true)) $s += max(1, (int)$td->getAttribute('colspan')); $ncols = max($ncols, $s); }
        if ($ncols === 0) return '';
        $cw = array_fill(0, $ncols, null);
        $ci = 0;
        foreach ($rowsEl[0]->childNodes as $td) {
            if (!($td instanceof DOMElement) || !in_array(strtolower($td->nodeName), ['td', 'th'], true)) continue;
            $span = max(1, (int)$td->getAttribute('colspan'));
            $ts = self::styles($td); $wv = $ts['width'] ?? $td->getAttribute('width');
            $w = self::pct($wv) !== null ? (int)round(($total ?: $avail) * self::pct($wv) / 100) : self::twips($wv);
            if ($w && $span === 1) $cw[$ci] = $w;
            $ci += $span;
        }
        $known = array_sum(array_filter($cw)); $unk = count(array_filter($cw, fn($x) => !$x));
        $base = $total ?: ($known && !$unk ? $known : $avail);
        if ($unk) { $each = (int)max(600, ($base - $known) / $unk); foreach ($cw as $i => $w) if (!$w) $cw[$i] = $each; }
        $sum = array_sum($cw);
        if ($sum > $avail) { $f = $avail / $sum; $cw = array_map(fn($w) => (int)floor($w * $f), $cw); $sum = array_sum($cw); }
        [, , , $ml] = self::margins($st);
        $tblPr = '<w:tblPr><w:tblW w:w="' . $sum . '" w:type="dxa"/>';
        if ($ml) $tblPr .= '<w:tblInd w:w="' . $ml . '" w:type="dxa"/>';
        // batas tabel
        $bd = '';
        $hasBorder = (int)$t->getAttribute('border') > 0 || (isset($st['border']) && stripos($st['border'], 'none') === false && $st['border'] !== '');
        if ($hasBorder) foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $s) $bd .= '<w:' . $s . ' w:val="single" w:sz="4" w:space="0" w:color="000000"/>';
        else {
            foreach (['top', 'left', 'bottom', 'right'] as $s) if (isset($st['border-' . $s])) $bd .= $this->borderXml($st['border-' . $s], $s);
        }
        if ($bd !== '') $tblPr .= '<w:tblBorders>' . $bd . '</w:tblBorders>';
        $tblPr .= '<w:tblLayout w:type="fixed"/><w:tblCellMar><w:top w:w="20" w:type="dxa"/><w:left w:w="70" w:type="dxa"/><w:bottom w:w="20" w:type="dxa"/><w:right w:w="70" w:type="dxa"/></w:tblCellMar></w:tblPr>';
        $grid = '<w:tblGrid>' . implode('', array_map(fn($w) => '<w:gridCol w:w="' . $w . '"/>', $cw)) . '</w:tblGrid>';

        $x = '<w:tbl>' . $tblPr . $grid; $carry = [];
        foreach ($rowsEl as $tr) {
            $x .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'; $col = 0;
            $cells = array_values(array_filter(iterator_to_array($tr->childNodes), fn($n) => $n instanceof DOMElement && in_array(strtolower($n->nodeName), ['td', 'th'], true)));
            $k = 0;
            while ($col < $ncols) {
                if (!empty($carry[$col])) { // lanjutan rowspan
                    $span = $carry[$col]['span'];
                    $w = array_sum(array_slice($cw, $col, $span));
                    $x .= '<w:tc><w:tcPr><w:tcW w:w="' . $w . '" w:type="dxa"/>' . ($span > 1 ? '<w:gridSpan w:val="' . $span . '"/>' : '') . '<w:vMerge/></w:tcPr><w:p/></w:tc>';
                    if (--$carry[$col]['left'] <= 0) unset($carry[$col]);
                    $col += $span; continue;
                }
                if (!isset($cells[$k])) break;
                $td = $cells[$k++]; $ts = self::styles($td);
                $span = max(1, min((int)$td->getAttribute('colspan') ?: 1, $ncols - $col));
                $w = array_sum(array_slice($cw, $col, $span));
                $pr = '<w:tcW w:w="' . $w . '" w:type="dxa"/>' . ($span > 1 ? '<w:gridSpan w:val="' . $span . '"/>' : '');
                $rs = (int)$td->getAttribute('rowspan');
                if ($rs > 1) { $pr .= '<w:vMerge w:val="restart"/>'; $carry[$col] = ['left' => $rs - 1, 'span' => $span]; }
                $cb = '';
                if (isset($ts['border']) && stripos($ts['border'], 'none') === false) foreach (['top', 'left', 'bottom', 'right'] as $s) $cb .= $this->borderXml($ts['border'], $s);
                foreach (['top', 'left', 'bottom', 'right'] as $s) if (isset($ts['border-' . $s])) $cb .= $this->borderXml($ts['border-' . $s], $s);
                if ($cb !== '') $pr .= '<w:tcBorders>' . $cb . '</w:tcBorders>';
                if (isset($ts['background']) || isset($ts['background-color'])) { $bg = $ts['background-color'] ?? $ts['background']; if (preg_match('/#([0-9a-f]{6})/i', $bg, $m)) $pr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . strtoupper($m[1]) . '"/>'; }
                $va = strtolower($ts['vertical-align'] ?? $td->getAttribute('valign'));
                if (in_array($va, ['middle', 'bottom'], true)) $pr .= '<w:vAlign w:val="' . ($va === 'middle' ? 'center' : 'bottom') . '"/>';
                $c2 = $ctx; $c2['ind'] = 0; $c2['jc'] = null; $c2['r'] = $this->runProps($td, $ctx['r'] ?? []);
                $al = strtolower($ts['text-align'] ?? $td->getAttribute('align'));
                if ($al !== '') $c2['jc'] = ['left' => 'left', 'right' => 'right', 'center' => 'center', 'justify' => 'both'][$al] ?? null;
                $inner = $this->blocks($td, $c2);
                if ($inner === '' || str_ends_with($inner, '</w:tbl>')) $inner .= '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr></w:p>';
                $x .= '<w:tc><w:tcPr>' . $pr . '</w:tcPr>' . $inner . '</w:tc>';
                $col += $span;
            }
            while ($col < $ncols) { $x .= '<w:tc><w:tcPr><w:tcW w:w="' . $cw[$col] . '" w:type="dxa"/></w:tcPr><w:p/></w:tc>'; $col++; }
            $x .= '</w:tr>';
        }
        return $x . '</w:tbl><w:p><w:pPr><w:spacing w:before="0" w:after="0" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
    }

    /* ---------- rakit berkas ---------- */
    public function build(string $html): string
    {
        $d = new DOMDocument();
        libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="utf-8" ?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $d->getElementById('__root');
        $body = $root ? $this->blocks($root, ['r' => []]) : '';
        if ($body === '' || str_ends_with($body, '</w:tbl>')) $body .= '<w:p/>';

        $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            . 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"';
        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document ' . $ns . '><w:body>' . $body
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1701" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr></w:body></w:document>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:docDefaults><w:rPrDefault><w:rPr>'
            . '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:eastAsia="Times New Roman" w:cs="Times New Roman"/><w:sz w:val="24"/><w:szCs w:val="24"/><w:lang w:val="id-ID"/></w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:spacing w:after="0" w:line="259" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            . '<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/><w:uiPriority w:val="99"/><w:semiHidden/><w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar></w:tblPr></w:style></w:styles>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        foreach ($this->media as [$name, , $rid]) $rels .= '<Relationship Id="' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $name . '"/>';
        $rels .= '</Relationships>';
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Default Extension="png" ContentType="image/png"/><Default Extension="jpg" ContentType="image/jpeg"/><Default Extension="gif" ContentType="image/gif"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>';
        $tmp = tempnam(sys_get_temp_dir(), 'dx');
        $z = new ZipArchive();
        if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Gagal membuat berkas Word.');
        $z->addFromString('[Content_Types].xml', $ct);
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $z->addFromString('word/document.xml', $document);
        $z->addFromString('word/styles.xml', $styles);
        $z->addFromString('word/_rels/document.xml.rels', $rels);
        foreach ($this->media as [$name, $bin]) $z->addFromString('word/media/' . $name, $bin);
        $z->close();
        $out = (string)file_get_contents($tmp);
        @unlink($tmp);
        return $out;
    }
}
