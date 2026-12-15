<?php
declare(strict_types=1);
/**
 * AKUN TERPADU — satu login untuk Satpol PP, Damkar, dan Aslinmas.
 * Setiap akun wajib memiliki NIP (pegawai) atau NIS (anggota/siswa). Login butuh username + NIP/NIS + kata sandi.
 * Pendaftaran publik hanya membuat akun "anggota"; peran "admin" tidak pernah dibuat lewat formulir.
 *
 * Akun awal (sementara, segera ganti):
 *   username  : praja wibawa
 *   NIP/NIS   : 12345678asn
 *   kata sandi: praja wibawa123
 */
require_once __DIR__ . '/bootstrap.php';

const AKUN_UNIT = ['satpolpp' => 'Satpol PP', 'damkar' => 'Damkar', 'aslinmas' => 'Aslinmas'];

function akun_norm(string $s): string { return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $s))); }
function akun_nip_norm(string $s): string { return strtolower((string)preg_replace('/[\s.\-]/', '', $s)); }

function akun_pdo(): ?PDO {
    static $pdo = false;
    if ($pdo !== false) return $pdo;
    $pdo = unit_pdo('satpolpp') ?: unit_pdo('damkar');
    if (!$pdo) {   // cadangan: berkas SQLite lokal (folder portal/ dilindungi .htaccess)
        try {
            $dir = PORTAL_ROOT . '/portal/data';
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $pdo = new PDO('sqlite:' . $dir . '/akun.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        } catch (Throwable $e) { $pdo = null; }
    }
    return $pdo;
}

function akun_init(): ?PDO {
    static $done = null;
    if ($done !== null) return $done ?: null;
    $pdo = akun_pdo();
    if (!$pdo) { $done = false; return null; }
    try {
        $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_akun (
            id $id,
            nama VARCHAR(120) NOT NULL,
            username VARCHAR(60) NOT NULL,
            username_norm VARCHAR(60) NOT NULL UNIQUE,
            nip_nis VARCHAR(30) NOT NULL,
            nip_nis_norm VARCHAR(30) NOT NULL UNIQUE,
            unit VARCHAR(20) NOT NULL DEFAULT 'satpolpp',
            role VARCHAR(12) NOT NULL DEFAULT 'anggota',
            password VARCHAR(255) NOT NULL,
            aktif TINYINT NOT NULL DEFAULT 1,
            gagal INT NOT NULL DEFAULT 0,
            terkunci_sampai INT NOT NULL DEFAULT 0,
            last_login VARCHAR(19) NULL,
            created_at VARCHAR(19) NOT NULL
        )$tail");
        $done = $pdo;
        return $pdo;
    } catch (Throwable $e) { $done = false; return null; }
}

/** Pengguna yang sedang masuk (admin atau anggota), atau null. */
function akun_sekarang(): ?array {
    $a = $_SESSION['portal_admin'] ?? null;
    if (is_array($a) && ($a['role'] ?? '') === 'admin') return ['nama' => (string)$a['nama'], 'role' => 'admin'];
    $m = $_SESSION['portal_member'] ?? null;
    if (is_array($m)) return ['nama' => (string)($m['nama'] ?? ''), 'role' => 'anggota'];
    return null;
}

function akun_mulai_sesi(array $r): void {
    session_regenerate_id(true);
    unset($_SESSION['portal_admin'], $_SESSION['portal_member']);
    if ($r['role'] === 'admin') {
        $_SESSION['portal_admin'] = [
            'id' => (int)$r['id'], 'nama' => (string)$r['nama'], 'username' => (string)$r['username'],
            'role' => 'admin', 'source' => 'portal', 'satpol_id' => 0, 'damkar_id' => 0, 'authenticated_at' => time(),
        ];
        $_SESSION['user'] = ['id' => null, 'nama' => (string)$r['nama'], 'username' => (string)$r['username'], 'role' => 'admin', 'jabatan' => 'Administrator Website', 'foto' => null];
    } else {
        $_SESSION['portal_member'] = [
            'id' => (int)$r['id'], 'nama' => (string)$r['nama'], 'username' => (string)$r['username'],
            'unit' => (string)$r['unit'], 'authenticated_at' => time(),
        ];
    }
}

/** @return array{0:bool,1:string} [berhasil, pesan galat] */
if (!defined('PORTAL_SANDI_DILARANG')) define('PORTAL_SANDI_DILARANG', ['praja wibawa123', 'admin123', 'operator123', 'pimpinan123']);

function akun_login(string $username, string $nip, string $password): array {
    $gagal = 'Username, NIP/NIS, atau kata sandi tidak sesuai.';
    if (trim($nip) === '' && trim($username) !== '' && $password !== '') {
        // Administrator website: masuk tanpa NIP/NIS.
        require_once dirname(__DIR__) . '/admin/auth.php';
        if (!p_rate_ok('rl_login', 12)) return [false, 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.'];
        $hasil = portal_admin_attempt_login($username, $password);
        if (!$hasil[0]) p_rate_hit('rl_login');
        return $hasil;
    }
    if (trim($username) === '' || trim($nip) === '' || $password === '') return [false, 'Isi username dan kata sandi. Anggota juga mengisi NIP/NIS.'];
    if (!p_rate_ok('rl_login', 12)) return [false, 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.'];
    $pdo = akun_init();
    if (!$pdo) return [false, 'Layanan akun belum tersambung ke database. Hubungi administrator.'];
    try {
        $st = $pdo->prepare('SELECT * FROM portal_akun WHERE username_norm = ? LIMIT 1');
        $st->execute([akun_norm($username)]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($r)) { p_rate_hit('rl_login'); usleep(250000); return [false, $gagal]; }
        if ((int)$r['terkunci_sampai'] > time()) {
            return [false, 'Akun terkunci sementara. Coba lagi dalam ' . (int)ceil(((int)$r['terkunci_sampai'] - time()) / 60) . ' menit.'];
        }
        $ok = hash_equals((string)$r['nip_nis_norm'], akun_nip_norm($nip)) && password_verify($password, (string)$r['password']);
        if (!$ok) {
            p_rate_hit('rl_login');
            $n = (int)$r['gagal'] + 1;
            $up = $pdo->prepare('UPDATE portal_akun SET gagal=?, terkunci_sampai=? WHERE id=?');
            $up->execute([$n >= 5 ? 0 : $n, $n >= 5 ? time() + 300 : 0, (int)$r['id']]);
            return [false, $n >= 5 ? 'Terlalu banyak percobaan. Akun dikunci selama 5 menit.' : $gagal];
        }
        if (!(int)$r['aktif']) return [false, $r['last_login'] === null ? 'Akun Anda belum disetujui admin. Mohon tunggu, atau hubungi petugas satuan Anda.' : 'Akun ini sedang dinonaktifkan. Hubungi administrator.'];
        if (in_array($password, PORTAL_SANDI_DILARANG, true)) return [false, 'Kata sandi bawaan tidak diizinkan lagi. Hubungi administrator untuk mengganti kata sandi akun Anda.'];
        $up = $pdo->prepare('UPDATE portal_akun SET gagal=0, terkunci_sampai=0, last_login=? WHERE id=?');
        $up->execute([date('Y-m-d H:i:s'), (int)$r['id']]);
        akun_mulai_sesi($r);
        return [true, ''];
    } catch (Throwable $e) { return [false, 'Terjadi gangguan pada layanan akun. Coba lagi nanti.']; }
}

/** @return array{0:bool,1:string} */
function akun_daftar(string $username, string $nip, string $unit, string $password): array {
    // Akun baru selalu menunggu persetujuan admin (menu Pendaftar anggota). Set PORTAL_DAFTAR_TERBUKA=false untuk menutup total.
    if (defined('PORTAL_DAFTAR_TERBUKA') && !PORTAL_DAFTAR_TERBUKA) return [false, 'Pendaftaran mandiri sedang ditutup. Hubungi administrator untuk dibuatkan akun.'];
    $username = trim((string)preg_replace('/\s+/u', ' ', $username));
    $nipClean = (string)preg_replace('/[\s.\-]/', '', $nip);
    if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._-]{2,39}$/u', $username)) return [false, 'Username 3–40 karakter: huruf, angka, spasi, titik, garis bawah, atau strip.'];
    if (!preg_match('/^[A-Za-z0-9]{5,25}$/', $nipClean)) return [false, 'NIP/NIS wajib diisi: 5–25 karakter huruf atau angka.'];
    $unit = isset(AKUN_UNIT[$unit]) ? $unit : '';  // satuan tidak ditanyakan saat daftar; admin yang mengatur sistem
    if (mb_strlen($password) < 8) return [false, 'Kata sandi minimal 8 karakter.'];
    if (!p_rate_ok('rl_daftar', 6)) return [false, 'Terlalu banyak percobaan. Coba lagi nanti.'];
    $pdo = akun_init();
    if (!$pdo) return [false, 'Layanan akun belum tersambung ke database. Hubungi administrator.'];
    try {
        $q = $pdo->prepare('SELECT username_norm, nip_nis_norm FROM portal_akun WHERE username_norm = ? OR nip_nis_norm = ?');
        $q->execute([akun_norm($username), akun_nip_norm($nipClean)]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $x) {
            if ($x['username_norm'] === akun_norm($username)) return [false, 'Username sudah dipakai. Pilih username lain.'];
            return [false, 'NIP/NIS ini sudah terdaftar. Silakan masuk.'];
        }
        p_rate_hit('rl_daftar');
        $ins = $pdo->prepare('INSERT INTO portal_akun (nama,username,username_norm,nip_nis,nip_nis_norm,unit,role,password,aktif,created_at) VALUES (?,?,?,?,?,?,?,?,0,?)');
        $ins->execute([$username, $username, akun_norm($username), $nipClean, akun_nip_norm($nipClean), $unit, 'anggota', password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
        return [true, ''];
    } catch (Throwable $e) { return [false, 'Pendaftaran belum berhasil. Username atau NIP/NIS mungkin sudah terdaftar.']; }
}
