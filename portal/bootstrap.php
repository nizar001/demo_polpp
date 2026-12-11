<?php
declare(strict_types=1);
/**
 * PORTAL TERPADU — Satpol PP, Damkar, dan Aslinmas Kabupaten Majalengka
 * Portal membaca data dari database Satpol PP dan Damkar; profil Aslinmas tersimpan pada pengaturan portal.
 * Fungsi di sini sengaja bernama berbeda (prefiks p_ / unit_) agar tidak bentrok
 * dengan fungsi milik masing-masing aplikasi.
 */
date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');

define('PORTAL_ROOT', dirname(__DIR__));
// Tentukan base URL dari lokasi fisik aplikasi, bukan direktori halaman aktif.
// Dengan begitu tautan tetap benar dari /admin, /damkar/admin, dan /satpolpp/admin.
$__rootFs = str_replace('\\', '/', realpath(PORTAL_ROOT) ?: PORTAL_ROOT);
$__scriptFs = str_replace('\\', '/', realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: (string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
$__scriptUrl = '/' . ltrim(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$__base = null;
if ($__scriptFs !== '' && str_starts_with($__scriptFs, rtrim($__rootFs, '/') . '/')) {
    $__relative = substr($__scriptFs, strlen(rtrim($__rootFs, '/')) + 1);
    $__suffix = '/' . str_replace('\\', '/', $__relative);
    if (str_ends_with(strtolower($__scriptUrl), strtolower($__suffix))) {
        $__base = substr($__scriptUrl, 0, strlen($__scriptUrl) - strlen($__suffix));
    }
}
if ($__base === null) {
    $__dir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    $__base = ($__dir === '/' || $__dir === '.' || $__dir === '') ? '' : rtrim($__dir, '/');
}
define('PORTAL_BASE', rtrim((string)$__base, '/'));
unset($__rootFs, $__scriptFs, $__scriptUrl, $__base, $__relative, $__suffix, $__dir);

/** Nilai cadangan call center; nomor, WhatsApp, dan email aktif dikelola lewat Pengaturan admin. */
const PORTAL_CALL_CENTER = [
    'damkar'   => ['nama' => 'Call center Damkar Majalengka',    'nomor' => '0811 2316 113',  'tel' => '+628112316113',
                   'wa' => '628112316113',  'cs' => 'Hubungi CS Damkar',    'instansi' => 'Damkar Kabupaten Majalengka',
                   'pesan' => 'Halo CS Damkar Majalengka, saya ingin menyampaikan laporan.'],
    'satpolpp' => ['nama' => 'Call center Satpol PP Majalengka', 'nomor' => '0821 1609 9995', 'tel' => '+6282116099995',
                   'wa' => '6282116099995', 'cs' => 'Hubungi CS Satpol PP', 'instansi' => 'Satpol PP Kabupaten Majalengka',
                   'pesan' => 'Halo petugas Satpol PP Majalengka, saya ingin memperoleh informasi layanan.'],
];
/** Tautan WhatsApp langsung ke CS satuan ('damkar' / 'satpolpp'), lengkap dengan pesan pembuka. */
function p_cs_wa(string $unit): string {
    $c = PORTAL_CALL_CENTER[$unit] ?? PORTAL_CALL_CENTER['damkar'];
    $settings = function_exists('unit_settings') ? unit_settings($unit) : [];
    $number = preg_replace('/\D+/', '', (string)($settings['wa'] ?? '')) ?? '';
    if ($number !== '') {
        if (str_starts_with($number, '0')) $number = '62' . substr($number, 1);
        elseif (str_starts_with($number, '8')) $number = '62' . $number;
    }
    if ($number === '') $number = $c['wa'];
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($c['pesan']);
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function purl(string $p = ''): string { return PORTAL_BASE . '/' . ltrim($p, '/'); }

const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
function p_tgl(?string $d): string {
    $t = $d ? strtotime($d) : false;
    return $t ? date('j', $t) . ' ' . BULAN_ID[(int)date('n', $t)] . ' ' . date('Y', $t) : '';
}

/* ---------- Koneksi database tiap unit (baca-saja, toleran gagal) ---------- */
function p_damkar_cfg(): array {
    static $c = null;
    if ($c !== null) return $c;
    $txt = (string)@file_get_contents(PORTAL_ROOT . '/damkar/config/config.php');
    $get = static function (string $const) use ($txt): string {
        if (preg_match("/define\('" . $const . "',\s*getenv\('([^']+)'\)\s*\?:\s*'([^']*)'\)/", $txt, $m)) {
            $env = getenv($m[1]);
            return ($env !== false && $env !== '') ? (string)$env : $m[2];
        }
        return '';
    };
    return $c = [
        'driver' => $get('DB_DRIVER') ?: 'mysql', 'host' => $get('DB_HOST') ?: 'localhost',
        'name' => $get('DB_NAME') ?: 'damkar_majalengka', 'user' => $get('DB_USER') ?: 'root',
        'pass' => $get('DB_PASS'), 'sqlite' => $get('DB_SQLITE_FILE'),
    ];
}

function unit_pdo(string $u): ?PDO {
    static $pool = [];
    if (array_key_exists($u, $pool)) return $pool[$u];
    try {
        if ($u === 'satpolpp') {
            $f = PORTAL_ROOT . '/satpolpp/config.local.php';
            if (!is_file($f)) { unit_last_error($u, 'File satpolpp/config.local.php tidak ditemukan.'); return $pool[$u] = null; }
            $cfg = (static function () use ($f) { return require $f; })();
            if (!is_array($cfg)) return $pool[$u] = null;
            $drv = $cfg['driver'] ?? 'mysql';
            $host = $cfg['host'] ?? 'localhost'; $name = $cfg['name'] ?? ''; $user = $cfg['user'] ?? ''; $pass = $cfg['pass'] ?? '';
            $sqlite = (string)($cfg['sqlite_path'] ?? '');
            if ($sqlite !== '' && !preg_match('~^([A-Za-z]:[\\\\/]|/)~', $sqlite)) $sqlite = PORTAL_ROOT . '/satpolpp/' . $sqlite;
        } elseif ($u === 'damkar') {
            $cfg = p_damkar_cfg();
            $drv = $cfg['driver']; $host = $cfg['host']; $name = $cfg['name']; $user = $cfg['user']; $pass = $cfg['pass'];
            $sqlite = $cfg['sqlite'];
        } else {
            return $pool[$u] = null;
        }
        $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 3];
        if ($drv === 'sqlite') {
            if ($sqlite === '') return $pool[$u] = null;
            $pdo = new PDO('sqlite:' . $sqlite, null, null, $opt);
        } else {
            $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", (string)$user, (string)$pass, $opt);
        }
        return $pool[$u] = $pdo;
    } catch (Throwable $e) {
        unit_last_error($u, $e->getMessage());
        return $pool[$u] = null;
    }
}

/** Sebab terakhir koneksi unit gagal (untuk ditampilkan ke administrator). */
function unit_last_error(string $u, ?string $set = null): string {
    static $err = [];
    if ($set !== null) $err[$u] = mb_substr(trim(preg_replace('/\s+/', ' ', $set) ?? $set), 0, 220);
    return $err[$u] ?? '';
}

/**
 * Penyimpanan lokal cadangan (SQLite) khusus pengaturan portal dan agenda.
 * Dipakai hanya saat MySQL Satpol PP belum terhubung, supaya profil Linmas dan agenda tetap bisa disimpan.
 * Tidak menyentuh akun, berita, atau data historis layanan.
 */
function portal_local_pdo(): ?PDO {
    static $pdo = false;
    if ($pdo !== false) return $pdo;
    $pdo = null;
    try {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) return null;
        $dir = PORTAL_ROOT . '/satpolpp/storage';
        if (!is_dir($dir) || !is_writable($dir)) return null;
        $c = new PDO('sqlite:' . $dir . '/portal-cadangan.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $c->exec('CREATE TABLE IF NOT EXISTS settings (k VARCHAR(80) PRIMARY KEY, v TEXT)');
        $pdo = $c;
    } catch (Throwable $e) { $pdo = null; }
    return $pdo;
}
/** Koneksi untuk pengaturan portal: MySQL Satpol PP bila ada, jika tidak SQLite lokal. */
function portal_settings_pdo(): ?PDO { return unit_pdo('satpolpp') ?: portal_local_pdo(); }

function unit_rows(string $u, string $sql, array $p = []): array {
    $pdo = unit_pdo($u);
    if (!$pdo) return [];
    try { $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll(); } catch (Throwable $e) { return []; }
}
function unit_val(string $u, string $sql, array $p = []): int {
    $r = unit_rows($u, $sql, $p);
    if (!$r) return 0;
    return (int)array_values($r[0])[0];
}
function unit_settings(string $u): array {
    static $cache = [];
    if (isset($cache[$u])) return $cache[$u];
    $s = [];
    foreach (unit_rows($u, 'SELECT k, v FROM settings') as $r) $s[$r['k']] = (string)$r['v'];
    if ($u === 'satpolpp' && !unit_pdo('satpolpp') && ($lp = portal_local_pdo())) {
        try { foreach ($lp->query('SELECT k, v FROM settings')->fetchAll() as $r) $s[$r['k']] = (string)$r['v']; } catch (Throwable $e) {}
    }
    return $cache[$u] = $s;
}
function p_lines(?string $t): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$t) ?: []), 'strlen'));
}

/* ---------- Berita gabungan ---------- */
function p_img(string $u, ?string $g): string {
    $g = (string)$g;
    if ($g === '' || str_contains($g, '..')) return '';
    if ($u === 'satpolpp') return is_file(PORTAL_ROOT . '/satpolpp/' . $g) ? purl('satpolpp/' . $g) : '';
    return is_file(PORTAL_ROOT . '/damkar/uploads/' . $g) ? purl('damkar/uploads/' . $g) : '';
}
function unit_berita(string $u, int $limit = 12): array {
    $limit = max(1, min(200, $limit));
    if ($u === 'satpolpp') {
        $rs = unit_rows($u, "SELECT judul, slug, ringkasan, gambar, COALESCE(tanggal, created_at) AS tgl FROM berita WHERE publish = 1 ORDER BY COALESCE(tanggal, created_at) DESC, id DESC LIMIT $limit");
        $kat = 'Satpol PP';
    } else {
        $rs = unit_rows($u, "SELECT judul, slug, kategori, ringkasan, gambar, created_at AS tgl FROM berita WHERE status = 'terbit' ORDER BY created_at DESC LIMIT $limit");
        $kat = 'Damkar';
    }
    $out = [];
    foreach ($rs as $r) {
        $out[] = [
            'unit' => $u, 'badge' => $kat, 'judul' => (string)$r['judul'], 'ringkasan' => (string)($r['ringkasan'] ?? ''),
            'tgl' => (string)($r['tgl'] ?? ''), 'img' => p_img($u, $r['gambar'] ?? ''),
            'url' => purl('berita.php?u=' . $u . '&s=' . rawurlencode((string)$r['slug'])),
        ];
    }
    return $out;
}
function berita_gabungan(int $limit = 12, string $only = ''): array {
    $all = [];
    foreach (['satpolpp', 'damkar'] as $u) if ($only === '' || $only === $u) $all = array_merge($all, unit_berita($u, $limit * 2));
    usort($all, static fn($a, $b) => strcmp($b['tgl'], $a['tgl']));
    return $all;
}

/* ---------- Data ringkas gabungan ---------- */
function p_data(): array {
    static $d = null;
    if ($d !== null) return $d;
    $sp = unit_settings('satpolpp'); $dk = unit_settings('damkar');
    $linmas = [
        'nama' => trim((string)($sp['portal_linmas_nama'] ?? '')) ?: 'Aslinmas (Perlindungan Masyarakat / Linmas)',
        'subjudul' => trim((string)($sp['portal_linmas_subjudul'] ?? '')) ?: 'Kesiapsiagaan · Perlindungan · Partisipasi masyarakat',
        'angka' => array_values(array_filter([
            ['n' => (int)($sp['portal_linmas_kecamatan'] ?? 0) ?: 26, 'l' => 'Kecamatan terlayani'],
            ['n' => (int)($sp['portal_linmas_desa'] ?? 0) ?: 343, 'l' => 'Desa dan kelurahan'],
            ((int)($sp['portal_linmas_anggota'] ?? 0)) > 0 ? ['n' => (int)$sp['portal_linmas_anggota'], 'l' => 'Anggota Linmas'] : null,
        ])),
        'personel' => max(0, (int)($sp['portal_linmas_anggota'] ?? 0)),
        'poskamling' => max(0, (int)($sp['portal_linmas_poskamling'] ?? 0)),
        'deskripsi' => trim((string)($sp['portal_linmas_deskripsi'] ?? '')) ?: 'Linmas menjadi unsur pendukung perlindungan masyarakat melalui kesiapsiagaan, kepedulian lingkungan, dan partisipasi warga.',
        'visi' => trim((string)($sp['portal_linmas_visi'] ?? '')) ?: 'Terwujudnya masyarakat yang tangguh, peduli, dan siap berperan dalam perlindungan lingkungan.',
        'misi' => trim((string)($sp['portal_linmas_misi'] ?? '')) ?: "Mendorong kesiapsiagaan dan kepedulian masyarakat di lingkungan masing-masing.\nMendukung upaya perlindungan masyarakat dalam keadaan darurat dan kegiatan kemasyarakatan.\nMemperkuat koordinasi dan partisipasi warga bersama unsur pemerintah daerah.",
        'tugas' => p_lines((string)($sp['portal_linmas_tugas'] ?? '')) ?: [
            'Mendukung kesiapsiagaan dan perlindungan masyarakat di lingkungan setempat.',
            'Berpartisipasi dalam kegiatan sosial, kemasyarakatan, dan penanganan keadaan darurat sesuai arahan petugas berwenang.',
            'Membangun kepedulian, koordinasi, dan ketangguhan warga.'
        ],
    ];
    return $d = [
        'sp' => $sp, 'dk' => $dk, 'linmas' => $linmas,
        'sp_ok' => unit_pdo('satpolpp') !== null, 'dk_ok' => unit_pdo('damkar') !== null,
        'sp_personel' => ((int)($sp['portal_stat_sp_personel'] ?? 0)) > 0 ? (int)$sp['portal_stat_sp_personel'] : unit_val('satpolpp', 'SELECT COUNT(*) FROM personel WHERE aktif = 1'),
        'dk_personel' => ((int)($sp['portal_stat_dk_personel'] ?? 0)) > 0 ? (int)$sp['portal_stat_dk_personel'] : (int)($dk['stat_personel'] ?? 0),
        'dk_pos' => unit_val('damkar', 'SELECT COUNT(*) FROM pos_damkar') ?: (int)($dk['stat_pos'] ?? 0),
        'dk_laporan' => ((int)($sp['portal_stat_dk_laporan'] ?? 0)) > 0 ? (int)$sp['portal_stat_dk_laporan'] : unit_val('damkar', 'SELECT COUNT(*) FROM laporan'),
        'dk_respon' => ((int)($sp['portal_stat_dk_respon'] ?? 0)) > 0 ? (int)$sp['portal_stat_dk_respon'] : (int)($dk['stat_respon'] ?? 0),
    ];
}
function p_nama_gabungan(): string { return 'Satpol PP, Damkar, dan Aslinmas (Linmas) Kabupaten Majalengka'; }

/* ================= Sesi, CSRF, tulis-data, unggah (untuk formulir publik terpadu) ================= */
if (session_status() === PHP_SESSION_NONE) {
    session_name('PORTALSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => PORTAL_BASE !== '' ? PORTAL_BASE . '/' : '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    @session_start();
}
function p_csrf(): string { if (empty($_SESSION['p_csrf'])) $_SESSION['p_csrf'] = bin2hex(random_bytes(24)); return $_SESSION['p_csrf']; }
function p_csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(p_csrf()) . '">'; }
function p_csrf_ok(): bool { $t = (string)($_POST['_csrf'] ?? ''); return $t !== '' && hash_equals((string)($_SESSION['p_csrf'] ?? ''), $t); }
function p_in(string $k, string $src = 'post'): string {
    $v = $src === 'get' ? ($_GET[$k] ?? '') : ($_POST[$k] ?? '');
    $v = is_string($v) ? trim($v) : '';
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
}
function p_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function p_captcha_new(): void { $_SESSION['p_cap'] = [random_int(2, 9), random_int(2, 9)]; }
function p_captcha(): array { if (empty($_SESSION['p_cap'])) p_captcha_new(); return $_SESSION['p_cap']; }

function unit_exec(string $u, string $sql, array $p = []): bool {
    $pdo = unit_pdo($u);
    if (!$pdo) return false;
    try { return $pdo->prepare($sql)->execute($p); } catch (Throwable $e) { return false; }
}
function unit_one(string $u, string $sql, array $p = []): ?array { $r = unit_rows($u, $sql, $p); return $r[0] ?? null; }

/** Daftar personel dengan bentuk data yang seragam untuk bagan organisasi portal. */
function unit_personel(string $u): array {
    if ($u === 'satpolpp') {
        $rows = unit_rows($u, "SELECT id,nama,jabatan,bidang,pangkat,pendidikan,alamat,telp,foto FROM personel WHERE aktif=1 AND tampil=1 ORDER BY urutan,id");
    } elseif ($u === 'damkar') {
        $rows = unit_rows($u, "SELECT id,nama,jabatan,kategori,pangkat,pendidikan,alamat,telepon AS telp,foto,bio FROM personel WHERE tampil=1 ORDER BY urut,id");
    } else {
        return [];
    }
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id' => (int)($r['id'] ?? 0), 'nama' => (string)($r['nama'] ?? ''),
            'jabatan' => trim((string)($r['jabatan'] ?? '')), 'bidang' => trim((string)($r['bidang'] ?? $r['kategori'] ?? '')),
            'pangkat' => trim((string)($r['pangkat'] ?? '')), 'pendidikan' => trim((string)($r['pendidikan'] ?? '')),
            'alamat' => trim((string)($r['alamat'] ?? '')), 'telp' => trim((string)($r['telp'] ?? '')),
            'bio' => trim((string)($r['bio'] ?? '')), 'foto' => p_foto($u, $r['foto'] ?? ''), 'unit' => $u,
        ];
    }
    return $out;
}

function p_inisial(string $nama): string {
    $nama = preg_replace('/\\b(Drs?|Ir|H|Hj)\\.?(?=\\s)/u', '', trim($nama)) ?? $nama;
    $words = preg_split('/[\\s.]+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
}

/** Cari pejabat berdasarkan kata kunci jabatan/bidang dan cegah satu orang muncul berulang. */
function p_cari_personel(array $people, array $keywords, array &$used): ?array {
    $keys = array_values(array_filter(array_map(static fn($v) => mb_strtolower(trim((string)$v)), $keywords), 'strlen'));
    if (!$keys) return null;
    foreach ($people as $person) {
        $id = (int)($person['id'] ?? 0);
        if ($id > 0 && isset($used[$id])) continue;
        $hay = mb_strtolower(trim((string)($person['jabatan'] ?? '') . ' ' . (string)($person['bidang'] ?? '')));
        foreach ($keys as $key) {
            if ($key !== '' && str_contains($hay, $key)) {
                if ($id > 0) $used[$id] = true;
                return $person;
            }
        }
    }
    return null;
}

/** Susunan awal sebagai template Majalengka. Ubah sesuai SOTK resmi melalui panel admin. */
function portal_org_default(string $unit = 'satpolpp'): array {
    if ($unit === 'damkar') {
        return [
            'root_title' => 'Kepala Satuan Pemadam Kebakaran Kabupaten Majalengka',
            'root_match' => 'kepala satuan|kepala damkar|kepala bidang pemadam',
            'branches' => [
                ['title' => 'Sekretariat', 'role_label' => 'Sekretaris', 'match' => 'sekretaris|sekretariat', 'children' => []],
                ['title' => 'Bidang Pencegahan dan Kesiapsiagaan', 'role_label' => 'Kepala Bidang', 'match' => 'pencegahan|kesiapsiagaan', 'children' => []],
                ['title' => 'Bidang Pemadaman dan Penyelamatan', 'role_label' => 'Kepala Bidang', 'match' => 'bidang pemadaman|kabid pemadaman', 'children' => [
                    ['title' => 'Komandan Regu A', 'match' => 'regu a'],
                    ['title' => 'Komandan Regu B', 'match' => 'regu b'],
                    ['title' => 'Komandan Regu C', 'match' => 'regu c'],
                ]],
                ['title' => 'Persuratan dan Arsip', 'role_label' => 'Pengelola', 'match' => 'persuratan|arsip', 'children' => []],
            ],
        ];
    }
    return [
        'root_title' => 'Kepala Satuan Polisi Pamong Praja Kabupaten Majalengka',
        'root_match' => 'kepala satuan|kepala satpol',
        'branches' => [
            ['title' => 'Sekretariat', 'role_label' => 'Sekretaris', 'match' => 'sekretaris|sekretariat', 'children' => [
                ['title' => 'Sub Bagian Umum dan Kepegawaian', 'match' => 'umum|kepegawaian'],
                ['title' => 'Sub Bagian Keuangan', 'match' => 'keuangan'],
                ['title' => 'Kelompok Jabatan Fungsional', 'match' => ''],
            ]],
            ['title' => 'Bidang Penegakan Perundang-undangan Daerah', 'role_label' => 'Kepala Bidang', 'match' => 'penegakan|perundang', 'children' => [
                ['title' => 'Seksi Penyelidikan dan Penyidikan', 'match' => 'penyelidikan|penyidikan'],
                ['title' => 'Seksi Penindakan', 'match' => 'penindakan'],
                ['title' => 'Kelompok Jabatan Fungsional', 'match' => ''],
            ]],
            ['title' => 'Bidang Ketertiban Umum dan Ketenteraman Masyarakat', 'role_label' => 'Kepala Bidang', 'match' => 'ketertiban|tibum|ketenteraman', 'children' => [
                ['title' => 'Seksi Operasi dan Pengendalian', 'match' => 'operasi|pengendalian'],
                ['title' => 'Seksi Kerja Sama', 'match' => 'kerja sama|kerjasama'],
            ]],
            ['title' => 'Bidang Perlindungan Masyarakat dan SDM Aparatur', 'role_label' => 'Kepala Bidang', 'match' => 'perlindungan|linmas|sdm aparatur', 'children' => [
                ['title' => 'Seksi Perlindungan Masyarakat', 'match' => 'perlindungan masyarakat'],
                ['title' => 'Seksi Pembinaan dan Pengembangan SDM Aparatur', 'match' => 'pengembangan|sdm aparatur'],
            ]],
        ],
    ];
}

function portal_org_data(string $unit = 'satpolpp'): array {
    if (!in_array($unit, ['satpolpp', 'damkar'], true)) $unit = 'satpolpp';
    $base = portal_org_default($unit);
    $settings = unit_settings('satpolpp');
    $raw = json_decode((string)($settings['portal_org_' . $unit] ?? ''), true);
    if (!is_array($raw) || !isset($raw['branches']) || !is_array($raw['branches'])) return $base;
    $root = trim((string)($raw['root_title'] ?? ''));
    if ($root !== '') $base['root_title'] = mb_substr($root, 0, 180);
    $base['root_match'] = mb_substr(trim((string)($raw['root_match'] ?? '')), 0, 180);
    $branches = [];
    foreach (array_slice($raw['branches'], 0, 12) as $b) {
        if (!is_array($b)) continue;
        $title = trim((string)($b['title'] ?? ''));
        if ($title === '') continue;
        $children = [];
        foreach (array_slice(is_array($b['children'] ?? null) ? $b['children'] : [], 0, 12) as $child) {
            if (is_string($child)) $child = ['title' => $child, 'match' => ''];
            if (!is_array($child)) continue;
            $ct = trim((string)($child['title'] ?? ''));
            if ($ct !== '') $children[] = ['title' => mb_substr($ct, 0, 180), 'match' => mb_substr(trim((string)($child['match'] ?? '')), 0, 180)];
        }
        $branches[] = [
            'title' => mb_substr($title, 0, 180),
            'role_label' => mb_substr(trim((string)($b['role_label'] ?? 'Kepala Bidang')), 0, 80),
            'match' => mb_substr(trim((string)($b['match'] ?? '')), 0, 180),
            'children' => $children,
        ];
    }
    if ($branches) $base['branches'] = $branches;
    return $base;
}

/** Unggah berkas ke folder unit. Kembalikan ['path'=>relatif terhadap folder unit,'name'=>nama asli] atau null. */
function p_upload(string $field, string $unit, string $relDir, array $exts, int $maxMb): ?array {
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Gagal mengunggah berkas (kode ' . (int)$f['error'] . ').');
    if ($f['size'] > $maxMb * 1048576) throw new RuntimeException("Ukuran berkas maksimal {$maxMb} MB.");
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) throw new RuntimeException('Jenis berkas tidak diizinkan. Gunakan: ' . strtoupper(implode(', ', $exts)) . '.');
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && !@getimagesize($f['tmp_name'])) throw new RuntimeException('Berkas bukan gambar yang valid.');
    $abs = PORTAL_ROOT . '/' . $unit . '/' . $relDir;
    if (!is_dir($abs) && !@mkdir($abs, 0755, true)) throw new RuntimeException('Folder penyimpanan tidak bisa dibuat.');
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $abs . '/' . $name)) throw new RuntimeException('Tidak bisa menyimpan berkas. Periksa izin folder.');
    return ['path' => $relDir . '/' . $name, 'name' => mb_substr((string)$f['name'], 0, 200)];
}

/* ---------- Daftar pilihan formulir ---------- */
const UNIT_INFO = [
    'damkar'   => ['nama' => 'Pemadam Kebakaran', 'pendek' => 'Damkar', 'logo' => 'assets/img/logo-damkar.png'],
    'satpolpp' => ['nama' => 'Satuan Polisi Pamong Praja', 'pendek' => 'Satpol PP', 'logo' => 'assets/img/logo-satpolpp.png'],
];
const JENIS_DAMKAR = ['Kebakaran', 'Penyelamatan / Evakuasi', 'Evakuasi Hewan Berbahaya', 'Permintaan Layanan', 'Pengaduan / Saran', 'Pesan Umum'];
const JENIS_SATPOLPP = ['PKL / Lapak liar', 'Bangunan tanpa izin', 'Minuman keras / Tempat hiburan', 'Gangguan ketertiban umum', 'Reklame / Spanduk liar', 'Kerusakan fasilitas umum', 'Bencana / Perlindungan masyarakat', 'Lainnya'];
const KECAMATAN = ['Argapura', 'Banjaran', 'Bantarujeg', 'Cigasong', 'Cikijing', 'Cingambul', 'Dawuan', 'Jatitujuh', 'Jatiwangi', 'Kadipaten', 'Kasokandel', 'Kertajati', 'Lemahsugih', 'Leuwimunding', 'Ligung', 'Majalengka', 'Maja', 'Malausma', 'Palasah', 'Panyingkiran', 'Rajagaluh', 'Sindang', 'Sindangwangi', 'Sukahaji', 'Sumberjaya', 'Talaga'];
const SURAT_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv'];
const ROMAWI_P = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
function p_opts(array $list, string $sel = ''): string {
    $o = ''; foreach ($list as $x) $o .= '<option' . ($x === $sel ? ' selected' : '') . '>' . e($x) . '</option>';
    return $o;
}
function p_rate_ok(string $key, int $max = 5): bool {
    $h = array_filter($_SESSION[$key] ?? [], static fn($t) => $t > time() - 3600);
    return count($h) < $max;
}
function p_rate_hit(string $key): void {
    $h = array_filter($_SESSION[$key] ?? [], static fn($t) => $t > time() - 3600); $h[] = time(); $_SESSION[$key] = $h;
}
/** Path gambar unit (foto personel, galeri, berita) yang dapat ditampilkan, atau ''. */
function p_foto(string $u, ?string $g): string { return p_img($u, $g); }

/** Validasi deklarasi CSS terbatas untuk format artikel. */
function p_clean_style_attr(string $source): string {
    $safe = [];
    $allowed = ['color','background-color','text-align','font-family','font-size','font-weight','font-style','text-decoration','border','border-collapse','border-color','border-width','border-style','padding','padding-left','padding-right','padding-top','padding-bottom','margin-left','margin-right','width','max-width'];
    foreach (explode(';', $source) as $declaration) {
        if (!str_contains($declaration, ':')) continue;
        [$property, $value] = array_map('trim', explode(':', $declaration, 2));
        $property = strtolower($property); $value = trim($value);
        if (in_array($property, $allowed, true) && preg_match('/^[#(),.%\\w\\s"\'-]+$/u', $value) && !preg_match('/url|expression|javascript|var\\(/i', $value)) {
            $safe[] = $property . ':' . $value;
        }
    }
    return implode(';', $safe);
}

/** Bersihkan HTML dari isi berita: hanya tag dan atribut pemformatan aman. */
function p_clean_html(string $html): string {
    if (trim($html) === '') return '';
    $ok = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'del', 'sup', 'sub', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a', 'img', 'hr', 'span', 'div', 'table', 'caption', 'colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'];
    if (!class_exists('DOMDocument')) {
        // Shared-host fallback: keep approved formatting tags and rebuild every attribute.
        $tags = '<p><br><b><strong><i><em><u><s><strike><del><sup><sub><ul><ol><li><h2><h3><h4><blockquote><a><img><hr><span><div><table><caption><colgroup><col><thead><tbody><tfoot><tr><th><td><font>';
        $clean = strip_tags($html, $tags);
        $clean = preg_replace_callback('/<font\\b([^>]*)>/i', static function ($m): string {
            $attrs = $m[1]; $styles = [];
            foreach (['face' => 'font-family', 'color' => 'color'] as $attr => $prop) {
                if (preg_match('/\\b' . $attr . '\\s*=\\s*(["\'])(.*?)\\1/i', $attrs, $v)) $styles[] = $prop . ':' . $v[2];
            }
            if (preg_match('/\\bsize\\s*=\\s*(["\']?)([1-7])\\1/i', $attrs, $v)) {
                $sizes = [1=>'8pt',2=>'10pt',3=>'12pt',4=>'14pt',5=>'18pt',6=>'24pt',7=>'36pt'];
                $styles[] = 'font-size:' . $sizes[(int)$v[2]];
            }
            $style = p_clean_style_attr(implode(';', $styles));
            return '<span' . ($style !== '' ? ' style="' . e($style) . '"' : '') . '>';
        }, $clean) ?? $clean;
        $clean = preg_replace('/<\\/font\\s*>/i', '</span>', $clean) ?? $clean;
        $clean = preg_replace_callback('/<([a-z][a-z0-9]*)\\b([^>]*)>/i', static function ($m) use ($ok): string {
            $tag = strtolower($m[1]);
            if (!in_array($tag, $ok, true)) return '<' . $tag . '>';
            $attrs = '';
            preg_match_all('/([a-zA-Z_:][a-zA-Z0-9_:.-]*)\\s*=\\s*(?:"([^"]*)"|\'([^\']*)\'|([^\\s>]+))/', $m[2], $matches, PREG_SET_ORDER);
            foreach ($matches as $a) {
                $name = strtolower($a[1]); $value = $a[2] !== '' ? $a[2] : ($a[3] !== '' ? $a[3] : ($a[4] ?? ''));
                $keep = false;
                if ($tag === 'a' && $name === 'href' && preg_match('~^(https?:|mailto:|tel:|/|#)~i', trim($value))) $keep = true;
                if ($tag === 'img' && $name === 'src' && preg_match('~^(https?:|/|uploads/|berita/)~i', trim($value))) $keep = true;
                if ($tag === 'img' && $name === 'alt') $keep = true;
                if ($name === 'title' && in_array($tag, ['a','img','th','td'], true)) $keep = true;
                if ($name === 'style' && in_array($tag, ['p','div','span','h2','h3','h4','li','blockquote','table','th','td','img'], true)) {
                    $style = p_clean_style_attr($value);
                    if ($style !== '') { $attrs .= ' style="' . e($style) . '"'; continue; }
                }
                if (in_array($tag, ['td','th'], true) && in_array($name, ['colspan','rowspan'], true) && ctype_digit($value) && (int)$value >= 1 && (int)$value <= 12) $keep = true;
                if ($keep) $attrs .= ' ' . $name . '="' . e($value) . '"';
            }
            return '<' . $tag . $attrs . ($tag === 'img' || $tag === 'br' || $tag === 'hr' || $tag === 'col' ? '>' : '>');
        }, $clean) ?? $clean;
        $clean = preg_replace_callback('/<a\\b([^>]*)>/i', static fn($m) => preg_match('/\\bhref=/i', $m[1]) ? '<a' . $m[1] . ' rel="noopener noreferrer" target="_blank">' : '<a>', $clean) ?? $clean;
        return $clean;
    }
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8" ?><div id="__r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $d->getElementById('__r');
    if (!$root) return '';
    $walk = static function (DOMNode $n) use (&$walk, $ok, $d): void {
        foreach (iterator_to_array($n->childNodes) as $c) {
            if ($c instanceof DOMElement) {
                $tag = strtolower($c->nodeName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math', 'link', 'meta'], true)) { $n->removeChild($c); continue; }
                if ($tag === 'font') {
                    $span = $d->createElement('span'); $styles = [];
                    if ($c->hasAttribute('face')) $styles[] = 'font-family:' . $c->getAttribute('face');
                    if ($c->hasAttribute('color')) $styles[] = 'color:' . $c->getAttribute('color');
                    if ($c->hasAttribute('size') && ctype_digit($c->getAttribute('size'))) {
                        $sizes = [1=>'8pt',2=>'10pt',3=>'12pt',4=>'14pt',5=>'18pt',6=>'24pt',7=>'36pt'];
                        $number = (int)$c->getAttribute('size'); if (isset($sizes[$number])) $styles[] = 'font-size:' . $sizes[$number];
                    }
                    $style = p_clean_style_attr(implode(';', $styles));
                    if ($style !== '') $span->setAttribute('style', $style);
                    while ($c->firstChild) $span->appendChild($c->firstChild);
                    $n->replaceChild($span, $c); $c = $span; $tag = 'span';
                }
                $walk($c);
                if (!in_array($tag, $ok, true)) {
                    while ($c->firstChild) $n->insertBefore($c->firstChild, $c);
                    $n->removeChild($c);
                    continue;
                }
                foreach (iterator_to_array($c->attributes) as $a) {
                    $an = strtolower($a->nodeName); $av = trim($a->nodeValue ?? '');
                    $keep = ($tag === 'a' && $an === 'href' && preg_match('~^(https?:|mailto:|tel:|/|#)~i', $av))
                         || ($tag === 'img' && $an === 'src' && preg_match('~^(https?:|/|uploads/|berita/)~i', $av))
                         || ($tag === 'img' && $an === 'alt')
                         || ($an === 'title' && in_array($tag, ['a','img','th','td'], true))
                         || (in_array($tag, ['td','th'], true) && in_array($an, ['colspan','rowspan'], true) && ctype_digit($av) && (int)$av >= 1 && (int)$av <= 12);
                    if ($an === 'style' && in_array($tag, ['p','div','span','h2','h3','h4','li','blockquote','table','th','td','img'], true)) {
                        $style = p_clean_style_attr($av);
                        if ($style !== '') $c->setAttribute('style', $style);
                        else $c->removeAttribute('style');
                        continue;
                    }
                    if (!$keep) $c->removeAttribute($a->nodeName);
                }
                if ($tag === 'a') { $c->setAttribute('rel', 'noopener noreferrer'); $c->setAttribute('target', '_blank'); }
                if ($tag === 'img') $c->setAttribute('loading', 'lazy');
            }
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $d->saveHTML($c);
    return $out;
}
/** Ambil satu berita (detail) dari unit tertentu, dalam bentuk seragam. */
function unit_berita_detail(string $u, string $slug): ?array {
    if ($u === 'satpolpp') {
        $r = unit_one($u, 'SELECT id, judul, slug, ringkasan, isi, gambar, COALESCE(tanggal, created_at) AS tgl FROM berita WHERE slug = ? AND publish = 1', [$slug]);
        if (!$r) return null;
        $source = (string)$r['isi'];
        if (strip_tags($source) === $source) {
            $paras = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', $source) ?: []), 'strlen'));
            $source = ''; foreach ($paras as $p) $source .= '<p>' . nl2br(e($p)) . '</p>';
        }
        $html = p_clean_html($source);
        return ['unit' => $u, 'badge' => 'Satpol PP', 'id' => (int)$r['id'], 'judul' => (string)$r['judul'], 'tgl' => (string)$r['tgl'], 'img' => p_img($u, $r['gambar'] ?? ''), 'html' => $html];
    }
    if ($u === 'damkar') {
        $r = unit_one($u, "SELECT id, judul, slug, kategori, ringkasan, isi, gambar, created_at AS tgl FROM berita WHERE slug = ? AND status = 'terbit'", [$slug]);
        if (!$r) return null;
        return ['unit' => $u, 'badge' => 'Damkar', 'id' => (int)$r['id'], 'judul' => (string)$r['judul'], 'tgl' => (string)$r['tgl'], 'img' => p_img($u, $r['gambar'] ?? ''), 'html' => p_clean_html((string)$r['isi'])];
    }
    return null;
}
