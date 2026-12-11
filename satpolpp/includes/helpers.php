<?php
declare(strict_types=1);

/* ---------- Dasar ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
/** Alamat beranda Portal Terpadu (satu tingkat di atas folder aplikasi ini). */
function portal_home(): string { $d = str_replace('\\', '/', dirname(BASE_URL !== '' ? BASE_URL : '/')); return ($d === '/' || $d === '.' || $d === '') ? '/' : rtrim($d, '/') . '/'; }
function redirect(string $p): never {
    header('Location: ' . (preg_match('~^https?://~', $p) ? $p : url($p)));
    exit;
}
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.');
    }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function get(string $k, string $d = ''): string { return trim((string)($_GET[$k] ?? $d)); }
function json_out(array $d, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function now(): string { return date('Y-m-d H:i:s'); }

/* ---------- Database ---------- */
function db(): PDO {
    static $pdo = null;
    if (isset($GLOBALS['__pdo_override'])) return $GLOBALS['__pdo_override'];
    if ($pdo) return $pdo;
    $c = CFG;
    if (empty($c)) throw new RuntimeException('Konfigurasi database belum ada. Jalankan install.php.');
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['sqlite_path']);
        $pdo->exec('PRAGMA foreign_keys=ON');
    } else {
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass']);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }
function insert(string $table, array $data): int {
    $cols = implode(',', array_keys($data));
    $ph = implode(',', array_fill(0, count($data), '?'));
    q("INSERT INTO $table ($cols) VALUES ($ph)", array_values($data));
    return (int)db()->lastInsertId();
}
function update(string $table, int $id, array $data): void {
    $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id=?", [...array_values($data), $id]);
}

function paginate(string $from, array $params, int $per = 15, string $cols = '*', string $order = ''): array {
    $page  = max(1, (int)($_GET['p'] ?? 1));
    $total = (int)val("SELECT COUNT(*) FROM $from", $params);
    $pages = max(1, (int)ceil($total / $per));
    $page  = min($page, $pages);
    $off   = ($page - 1) * $per;
    $per   = (int)$per;
    $data  = rows("SELECT $cols FROM $from $order LIMIT $per OFFSET $off", $params);
    return ['rows' => $data, 'total' => $total, 'pages' => $pages, 'page' => $page, 'per' => $per];
}
function pager(array $pg): string {
    if ($pg['pages'] <= 1) return '<div class="pager-info">' . (int)$pg['total'] . ' data</div>';
    $qs = $_GET; unset($qs['p']);
    $mk = function (int $p, string $label, bool $active = false, bool $dis = false) use ($qs) {
        if ($dis) return '<span class="pg dis">' . $label . '</span>';
        $href = '?' . http_build_query($qs + ['p' => $p]);
        return '<a class="pg' . ($active ? ' on' : '') . '" href="' . e($href) . '">' . $label . '</a>';
    };
    $o = '<div class="pager"><span class="pager-info">' . (int)$pg['total'] . ' data &middot; hal ' . $pg['page'] . '/' . $pg['pages'] . '</span><div class="pgs">';
    $o .= $mk($pg['page'] - 1, '&lsaquo;', false, $pg['page'] <= 1);
    $from = max(1, $pg['page'] - 2); $to = min($pg['pages'], $pg['page'] + 2);
    if ($from > 1) { $o .= $mk(1, '1'); if ($from > 2) $o .= '<span class="pg dis">&hellip;</span>'; }
    for ($i = $from; $i <= $to; $i++) $o .= $mk($i, (string)$i, $i === $pg['page']);
    if ($to < $pg['pages']) { if ($to < $pg['pages'] - 1) $o .= '<span class="pg dis">&hellip;</span>'; $o .= $mk($pg['pages'], (string)$pg['pages']); }
    $o .= $mk($pg['page'] + 1, '&rsaquo;', false, $pg['page'] >= $pg['pages']);
    return $o . '</div></div>';
}

/* ---------- Pengaturan & log ---------- */
function settings(bool $fresh = false): array {
    static $s = null;
    if ($s === null || $fresh) {
        $s = [];
        try { foreach (db()->query('SELECT k,v FROM settings') as $r) $s[$r['k']] = (string)$r['v']; } catch (Throwable $e) {}
    }
    return $s;
}
function setting(string $k, string $d = ''): string { $s = settings(); return ($s[$k] ?? '') !== '' ? $s[$k] : $d; }
function set_setting(string $k, string $v): void {
    if (val('SELECT 1 FROM settings WHERE k=?', [$k])) q('UPDATE settings SET v=? WHERE k=?', [$v, $k]);
    else q('INSERT INTO settings(k,v) VALUES(?,?)', [$k, $v]);
}
function log_act(string $aksi, string $detail = ''): void {
    try {
        $u = current_user();
        q('INSERT INTO log_aktivitas(user_id,nama,aksi,detail,ip,created_at) VALUES(?,?,?,?,?,?)',
            [$u['id'] ?? null, $u['nama'] ?? 'Sistem', $aksi, mb_substr($detail, 0, 500), client_ip(), now()]);
    } catch (Throwable $e) {}
}

/* ---------- Format tanggal Indonesia ---------- */
const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI_ID  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
function tgl_id(?string $d, bool $short = false): string {
    if (!$d || $d === '0000-00-00') return '-';
    $t = strtotime($d); if (!$t) return '-';
    $b = BULAN_ID[(int)date('n', $t)];
    return date('j', $t) . ' ' . ($short ? mb_substr($b, 0, 3) : $b) . ' ' . date('Y', $t);
}
function hari_id(?string $d): string { $t = $d ? strtotime($d) : false; return $t ? HARI_ID[(int)date('w', $t)] : ''; }
function dt_id(?string $d): string { $t = $d ? strtotime($d) : false; return $t ? tgl_id(date('Y-m-d', $t), true) . ', ' . date('H.i', $t) : '-'; }
function romawi(int $n): string { return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$n] ?? (string)$n; }
function ago(?string $d): string {
    $t = $d ? strtotime($d) : false; if (!$t) return '-';
    $s = time() - $t;
    if ($s < 60) return 'baru saja';
    if ($s < 3600) return floor($s / 60) . ' menit lalu';
    if ($s < 86400) return floor($s / 3600) . ' jam lalu';
    if ($s < 86400 * 7) return floor($s / 86400) . ' hari lalu';
    return tgl_id(date('Y-m-d', $t), true);
}

/* ---------- Data acuan ---------- */
const SIFAT_SURAT = ['Biasa', 'Penting', 'Segera', 'Rahasia'];
const KLASIFIKASI = [
    '000' => 'Umum', '100' => 'Pemerintahan', '200' => 'Politik', '300' => 'Keamanan dan Ketertiban',
    '400' => 'Kesejahteraan Rakyat', '500' => 'Perekonomian', '600' => 'Pekerjaan Umum dan Ketenagaan',
    '700' => 'Pengawasan', '800' => 'Kepegawaian', '900' => 'Keuangan',
];
const KATEGORI_ADUAN = ['PKL / Lapak liar', 'Bangunan tanpa izin', 'Minuman keras / Tempat hiburan', 'Gangguan ketertiban umum', 'Reklame / Spanduk liar', 'Kerusakan fasilitas umum', 'Bencana / Perlindungan masyarakat', 'Lainnya'];
const STATUS_ADUAN = ['Baru', 'Diverifikasi', 'Ditindaklanjuti', 'Selesai', 'Ditolak'];
const ROLE_LABEL = ['admin' => 'Administrator', 'operator' => 'Operator / Tata Usaha', 'pimpinan' => 'Pimpinan', 'staf' => 'Staf'];
const INSTRUKSI_DISPOSISI = ['Untuk diketahui', 'Tindak lanjuti', 'Koordinasikan', 'Siapkan jawaban / konsep surat', 'Hadiri / wakili', 'Laporkan hasilnya', 'Arsipkan'];

function opt_list(array $items, ?string $sel = null, bool $assoc = false): string {
    $o = '';
    foreach ($items as $k => $v) {
        $val = $assoc ? (string)$k : (string)$v;
        $lab = $assoc ? "$k - $v" : $v;
        $o .= '<option value="' . e($val) . '"' . ((string)$sel === $val ? ' selected' : '') . '>' . e($lab) . '</option>';
    }
    return $o;
}
function badge(string $text, ?string $kind = null): string {
    static $map = [
        'Biasa' => 'gray', 'Penting' => 'amber', 'Segera' => 'red', 'Rahasia' => 'dark',
        'Baru' => 'blue', 'Didisposisikan' => 'amber', 'Selesai' => 'green', 'Diproses' => 'amber',
        'Draft' => 'gray', 'Final' => 'blue', 'Terkirim' => 'green',
        'Diverifikasi' => 'blue', 'Ditindaklanjuti' => 'amber', 'Ditolak' => 'red',
        'admin' => 'dark', 'operator' => 'blue', 'pimpinan' => 'amber', 'staf' => 'gray',
    ];
    $k = $kind ?? ($map[$text] ?? 'gray');
    return '<span class="badge b-' . $k . '">' . e(ROLE_LABEL[$text] ?? $text) . '</span>';
}
function initials(string $n): string {
    $p = preg_split('/\s+/', trim($n)); $o = '';
    foreach (array_slice($p, 0, 2) as $w) $o .= mb_strtoupper(mb_substr($w, 0, 1));
    return $o ?: '?';
}
function avatar(?string $foto, string $nama, int $size = 36): string {
    if ($foto && is_file(APP_ROOT . '/' . $foto)) {
        return '<img class="avatar" style="width:' . $size . 'px;height:' . $size . 'px" src="' . e(url($foto)) . '" alt="">';
    }
    return '<span class="avatar ph" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .38) . 'px">' . e(initials($nama)) . '</span>';
}
function wa_number(string $n): string {
    $n = preg_replace('/\D+/', '', $n) ?? '';
    if ($n === '') return '';
    if (str_starts_with($n, '0')) return '62' . substr($n, 1);
    if (str_starts_with($n, '8')) return '62' . $n;
    return $n;
}
function slugify(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/u', '-', $s) ?? '';
    return trim($s, '-') ?: 'berita';
}
function excerpt(string $s, int $n = 140): string {
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)) ?? '');
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}

/* ---------- Penomoran ---------- */
function next_urut(string $table, int $tahun): int {
    return (int)val("SELECT COALESCE(MAX(no_urut),0) FROM $table WHERE tahun=?", [$tahun]) + 1;
}
function format_nomor_keluar(int $urut, string|int|null $klas, string $tgl): string {
    $klas = (string)$klas;
    $t = strtotime($tgl) ?: time();
    $fmt = setting('format_nomor', '{klas}/{no}/{kode}/{tahun}');
    return strtr($fmt, [
        '{no}' => str_pad((string)$urut, 3, '0', STR_PAD_LEFT), '{klas}' => $klas !== '' ? $klas : '000',
        '{kode}' => setting('kode_instansi', 'Satpol PP'), '{bulan}' => date('m', $t),
        '{rom}' => romawi((int)date('n', $t)), '{tahun}' => date('Y', $t),
    ]);
}

/* ---------- Unggah & unduh berkas ---------- */
function save_upload(string $field, string $dir, array $exts, int $maxMb = 10, bool $private = false): ?array {
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Gagal mengunggah berkas (kode ' . $f['error'] . ').');
    if ($f['size'] > $maxMb * 1048576) throw new RuntimeException("Ukuran berkas maksimal {$maxMb} MB.");
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) throw new RuntimeException('Jenis berkas tidak diizinkan. Gunakan: ' . strtoupper(implode(', ', $exts)) . '.');
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && !@getimagesize($f['tmp_name'])) {
        throw new RuntimeException('Berkas bukan gambar yang valid.');
    }
    $rel = ($private ? 'storage/private' : 'uploads') . '/' . $dir;
    $abs = APP_ROOT . '/' . $rel;
    if (!is_dir($abs) && !mkdir($abs, 0755, true)) throw new RuntimeException('Folder penyimpanan tidak bisa dibuat.');
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $abs . '/' . $name)) throw new RuntimeException('Tidak bisa menyimpan berkas. Periksa izin folder.');
    return ['path' => "$rel/$name", 'name' => mb_substr($f['name'], 0, 200)];
}
function delete_file(?string $rel): void {
    if ($rel && preg_match('~^(uploads|storage/private)/~', $rel) && is_file(APP_ROOT . '/' . $rel)) @unlink(APP_ROOT . '/' . $rel);
}
function stream_file(string $abs, string $name, bool $inline = true): never {
    $mime = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odt' => 'application/vnd.oasis.opendocument.text', 'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'odp' => 'application/vnd.oasis.opendocument.presentation', 'rtf' => 'application/rtf', 'txt' => 'text/plain', 'csv' => 'text/csv',
        'zip' => 'application/zip', 'sql' => 'text/plain',
    ][strtolower(pathinfo($abs, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    $inl = $inline && in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($abs));
    header('Content-Disposition: ' . ($inl ? 'inline' : 'attachment') . '; filename="' . rawurlencode($name) . '"');
    readfile($abs);
    exit;
}
function safe_name(string $s, int $max = 60): string {
    $s = preg_replace('/[^A-Za-z0-9._-]+/', '_', $s) ?? '';
    return trim(mb_substr($s, 0, $max), '_') ?: 'berkas';
}

/* ---------- Surat: kop, tanda tangan, pembersih HTML ---------- */
function kop_html(array $s): string {
    $line = fn(string $t, string $style) => $t !== '' ? '<div style="' . $style . '">' . e($t) . '</div>' : '';
    return '<div class="kop" style="position:relative;min-height:112px;border-bottom:3px double #000;padding-bottom:8px;margin-bottom:16px;text-align:center">'
        . '<img data-logo="1" src="assets/img/logo.png" alt="Logo" style="position:absolute;left:2px;top:4px;width:92px;height:auto">'
        . '<div class="kop-text" style="padding:0 100px;line-height:1.25">'
        . $line($s['pemda'] ?? 'PEMERINTAH KABUPATEN MAJALENGKA', 'font-size:14pt;font-weight:bold;text-transform:uppercase')
        . $line($s['instansi_nama'] ?? 'SATUAN POLISI PAMONG PRAJA', 'font-size:17pt;font-weight:bold;text-transform:uppercase')
        . $line($s['kop_alamat'] ?? '', 'font-size:10pt')
        . $line($s['kop_kontak'] ?? '', 'font-size:10pt')
        . '</div></div>';
}
function ttd_html(array $s): string {
    return '<div style="margin-top:28px;margin-left:50%;text-align:center;line-height:1.35">'
        . '<div>' . e($s['pejabat_jabatan'] ?? 'Kepala Satuan Polisi Pamong Praja') . '</div>'
        . '<div style="height:70px"></div>'
        . '<div><b><u>' . e($s['pejabat_nama'] ?? 'NAMA PEJABAT') . '</u></b></div>'
        . '<div>' . e($s['pejabat_pangkat'] ?? '') . '</div>'
        . '<div>' . e($s['pejabat_nip'] ?? '') . '</div></div>';
}
/** Ubah src relatif (assets/, uploads/) menjadi alamat penuh untuk tampilan */
function paper_in(string $html): string {
    return preg_replace('~(src=["\'])(assets/|uploads/)~i', '$1' . BASE_URL . '/$2', $html) ?? $html;
}
/** Kebalikannya: simpan src dalam bentuk relatif agar tahan pindah folder/domain */
function paper_out(string $html): string {
    if (BASE_URL === '') return $html;
    return str_replace(['src="' . BASE_URL . '/', "src='" . BASE_URL . "/"], ['src="', "src='"], $html);
}
function sanitize_html(string $html): string {
    if (trim($html) === '') return '';
    $allowed = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 'span', 'div', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'img', 'hr', 'sub', 'sup', 'font', 'a', 'blockquote', 'colgroup', 'col', 'center', 's', 'strike'];
    $attrs = ['style', 'class', 'src', 'alt', 'colspan', 'rowspan', 'align', 'width', 'height', 'href', 'border', 'cellpadding', 'cellspacing',
        'data-logo', 'data-bind', 'valign', 'target', 'size', 'face', 'color'];
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8" ?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $d->getElementById('__root');
    if (!$root) return '';
    $walk = function (DOMNode $n) use (&$walk, $allowed, $attrs) {
        foreach (iterator_to_array($n->childNodes) as $c) {
            if (!($c instanceof DOMElement)) continue;
            if (!in_array(strtolower($c->tagName), $allowed, true)) { $n->removeChild($c); continue; }
            foreach (iterator_to_array($c->attributes) as $a) {
                $nm = strtolower($a->name); $v = $a->value;
                if (!in_array($nm, $attrs, true)) { $c->removeAttribute($a->name); continue; }
                if ($nm === 'style' && preg_match('/expression\s*\(|javascript:|behavior\s*:|@import|url\s*\(/i', $v)) $c->removeAttribute('style');
                if (($nm === 'src' || $nm === 'href') &&
                    !preg_match('~^(https?://|/|uploads/|assets/|data:image/(png|jpe?g|gif|webp);base64,|mailto:|tel:|#)~i', trim($v))) {
                    $c->removeAttribute($a->name);
                }
            }
            $walk($c);
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $d->saveHTML($c);
    return $out;
}
/** Halaman HTML mandiri untuk cetak / Word */
function paper_page(string $title, string $paperHtml, bool $autoPrint = false, string $extraHead = ''): void {
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>' . e($title) . '</title>'
        . '<link rel="stylesheet" href="' . e(url('assets/css/paper.css')) . '">' . $extraHead . '</head><body class="paper-page">'
        . '<div class="paper-bar no-print"><button onclick="window.print()">Cetak / Simpan PDF</button><button onclick="history.length>1?history.back():window.close()">Tutup</button>'
        . '<span>Tip: pada jendela cetak pilih &ldquo;Simpan sebagai PDF&rdquo; untuk membuat berkas PDF.</span></div>'
        . '<div class="paper">' . paper_in($paperHtml) . '</div>'
        . ($autoPrint ? '<script>window.addEventListener("load",()=>setTimeout(()=>window.print(),400))</script>' : '')
        . '</body></html>';
}
function unresolved_tokens(string $html): array {
    preg_match_all('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', strip_tags($html), $m);
    return array_values(array_unique($m[1] ?? []));
}

/** Ubah kop berlogo posisi bebas menjadi tabel (Word tidak membaca position:absolute dengan baik). */
function word_ready_html(string $html): string {
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8" ?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $x = new DOMXPath($d);
    foreach ($x->query('//*[contains(concat(" ", normalize-space(@class), " "), " kop ")]') as $kop) {
        $logos = []; $text = null;
        foreach ($x->query('.//img[@data-logo]', $kop) as $img) {
            preg_match('/left\s*:\s*(-?\d+)/', (string)$img->getAttribute('style'), $l);
            preg_match('/width\s*:\s*(\d+)/', (string)$img->getAttribute('style'), $w);
            $logos[] = ['left' => (int)($l[1] ?? 0), 'w' => (int)($w[1] ?? 90), 'src' => $img->getAttribute('src')];
        }
        foreach ($x->query('.//*[contains(concat(" ", normalize-space(@class), " "), " kop-text ")]', $kop) as $t) { $text = $t; break; }
        $inner = '';
        if ($text) foreach ($text->childNodes as $c) $inner .= $d->saveHTML($c);
        $mid = 300; $L = ''; $R = '';
        foreach ($logos as $g) {
            $img = '<img src="' . e($g['src']) . '" width="' . $g['w'] . '" style="width:' . $g['w'] . 'px">';
            if ($g['left'] < $mid) $L .= $img; else $R .= $img;
        }
        $tbl = '<table width="100%" style="width:100%;border-collapse:collapse;border-bottom:3px double #000"><tr>'
            . '<td width="18%" align="left" valign="middle">' . $L . '</td>'
            . '<td align="center" valign="middle" style="text-align:center">' . $inner . '</td>'
            . '<td width="18%" align="right" valign="middle">' . $R . '</td></tr></table><p>&nbsp;</p>';
        $frag = new DOMDocument();
        libxml_use_internal_errors(true);
        $frag->loadHTML('<?xml encoding="utf-8" ?><div id="__f">' . $tbl . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $new = [];
        foreach ($frag->getElementById('__f')->childNodes as $c) $new[] = $d->importNode($c, true);
        foreach ($new as $n) $kop->parentNode->insertBefore($n, $kop);
        $kop->parentNode->removeChild($kop);
    }
    $out = '';
    foreach ($d->getElementById('__root')->childNodes as $c) $out .= $d->saveHTML($c);
    return $out;
}

/** Surat -> isi berkas .docx asli (kop & logo tertanam). */
function word_string(string $title, string $paperHtml): string {
    return DocxBuilder::fromHtml(word_ready_html(paper_in($paperHtml)));
}
function word_output(string $title, string $paperHtml, string $filename): never {
    $bin = word_string($title, $paperHtml);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Length: ' . strlen($bin));
    header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
    echo $bin;
    exit;
}

function abs_url(string $p = ''): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
