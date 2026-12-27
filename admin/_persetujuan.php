<?php
declare(strict_types=1);
/**
 * Persetujuan login admin: setiap login Admin harus disetujui seorang Super Admin.
 * Super Admin masuk langsung. Permintaan hidup di tabel portal_login_minta (MySQL atau SQLite).
 * Dimuat oleh admin/auth.php. Memakai portal_settings_pdo() dan portal_log() yang sudah ada.
 */

const ADM_MINTA_KADALUWARSA = 300;  // detik: permintaan menunggu dibatalkan otomatis
const ADM_MINTA_KLAIM = 120;        // detik: batas memakai persetujuan setelah disetujui
const ADM_MINTA_MAKS = 3;           // permintaan menunggu per akun

/** Buat tabel bila belum ada. Null bila penyimpanan tidak siap. */
function adm_minta_tabel(): ?PDO {
    static $siap = false;
    $pdo = portal_settings_pdo();
    if (!$pdo || $siap) return $pdo;
    try {
        $lite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $id = $lite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $ekor = $lite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_login_minta (id $id, akun_id INT NOT NULL, nama VARCHAR(120) NOT NULL, username VARCHAR(80) NOT NULL, token_hash CHAR(64) NOT NULL, status VARCHAR(12) NOT NULL, dibuat BIGINT NOT NULL, diputuskan BIGINT NULL, oleh VARCHAR(120) NULL, ip VARCHAR(45) NOT NULL DEFAULT '', ua VARCHAR(200) NOT NULL DEFAULT '')$ekor");
        $siap = true;
    } catch (Throwable $e) { return null; }
    return $pdo;
}

/** Semua akun selain Super Admin wajib menunggu persetujuan. Peran tak dikenal dianggap perlu. */
function adm_perlu_persetujuan(array $akun): bool {
    return (string)($akun['peran'] ?? '') !== 'super';
}

/** Tandai permintaan menunggu yang sudah lewat batas sebagai kedaluwarsa. */
function adm_minta_bersihkan(PDO $pdo): void {
    $pdo->prepare("UPDATE portal_login_minta SET status='kedaluwarsa' WHERE status='menunggu' AND dibuat<?")
        ->execute([time() - ADM_MINTA_KADALUWARSA]);
}

/** Baris permintaan milik sesi peramban ini (id dan token cocok), atau null. */
function adm_minta_milik_sesi(PDO $pdo): ?array {
    $t = $_SESSION['portal_admin_tunggu'] ?? null;
    if (!is_array($t) || empty($t['id']) || !is_string($t['token'] ?? null)) return null;
    $st = $pdo->prepare('SELECT * FROM portal_login_minta WHERE id=? AND token_hash=?');
    $st->execute([(int)$t['id'], hash('sha256', $t['token'])]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return is_array($r) ? $r : null;
}

/**
 * Buat permintaan login untuk akun $akun (baris portal_admin_accounts) yang kata sandinya sudah benar.
 * Tidak membuat sesi panel. @return array{0:bool,1:string}
 */
function adm_minta_buat(array $akun): array {
    $pdo = adm_minta_tabel();
    if (!$pdo) return [false, 'Antrean persetujuan belum siap. Hubungi Super Admin.'];
    try {
        adm_minta_bersihkan($pdo);
        // Peramban yang sama tidak menumpuk permintaan: yang lama dibatalkan.
        if ($lama = adm_minta_milik_sesi($pdo)) {
            $pdo->prepare("UPDATE portal_login_minta SET status='dibatalkan' WHERE id=? AND status='menunggu'")->execute([(int)$lama['id']]);
        }
        $n = $pdo->prepare("SELECT COUNT(*) FROM portal_login_minta WHERE akun_id=? AND status='menunggu'");
        $n->execute([(int)$akun['id']]);
        if ((int)$n->fetchColumn() >= ADM_MINTA_MAKS) {
            return [false, 'Sudah ada ' . ADM_MINTA_MAKS . ' permintaan login yang menunggu untuk akun ini. Tunggu beberapa menit lalu coba lagi.'];
        }
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO portal_login_minta (akun_id,nama,username,token_hash,status,dibuat,ip,ua) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([
                (int)$akun['id'], mb_substr((string)$akun['nama'], 0, 120), mb_substr((string)$akun['username'], 0, 80),
                hash('sha256', $token), 'menunggu', time(),
                mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
            ]);
        $id = (int)$pdo->lastInsertId();
        if ($id < 1) return [false, 'Permintaan login belum tersimpan. Coba lagi.'];
        if (session_status() === PHP_SESSION_ACTIVE) @session_regenerate_id(true);
        unset($_SESSION['portal_admin']);
        $_SESSION['portal_admin_tunggu'] = ['id' => $id, 'token' => $token];
        portal_log('login-minta', 'Menunggu persetujuan Super Admin', (string)$akun['nama']);
        return [true, ''];
    } catch (Throwable $e) {
        return [false, 'Permintaan login belum bisa dibuat. Coba lagi nanti atau hubungi Super Admin.'];
    }
}

/** Permintaan yang masih menunggu keputusan, terlama dahulu. */
function adm_minta_daftar(): array {
    $pdo = adm_minta_tabel();
    if (!$pdo) return [];
    try {
        adm_minta_bersihkan($pdo);
        return $pdo->query("SELECT id,akun_id,nama,username,dibuat,ip,ua FROM portal_login_minta WHERE status='menunggu' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { return []; }
}

/** Super Admin menyetujui atau menolak. Hanya sekali dan hanya yang masih menunggu. @return array{0:bool,1:string} */
function adm_minta_putuskan(int $id, bool $setuju, string $oleh): array {
    $pdo = adm_minta_tabel();
    if (!$pdo) return [false, 'Antrean persetujuan belum siap.'];
    try {
        $sek = time();
        $up = $pdo->prepare("UPDATE portal_login_minta SET status=?, diputuskan=?, oleh=? WHERE id=? AND status='menunggu' AND dibuat>=?");
        $up->execute([$setuju ? 'disetujui' : 'ditolak', $sek, mb_substr($oleh, 0, 120), $id, $sek - ADM_MINTA_KADALUWARSA]);
        $st = $pdo->prepare('SELECT username,status FROM portal_login_minta WHERE id=?');
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($r)) return [false, 'Permintaan tidak ditemukan.'];
        if ($up->rowCount() !== 1) {
            if ($r['status'] === 'menunggu') { adm_minta_bersihkan($pdo); return [false, 'Permintaan sudah kedaluwarsa. Minta ' . $r['username'] . ' masuk lagi.']; }
            return [false, 'Permintaan ' . $r['username'] . ' sudah berstatus ' . $r['status'] . '. Tidak ada yang diubah.'];
        }
        portal_log($setuju ? 'login-setujui' : 'login-tolak', (string)$r['username']);
        return [true, ($setuju ? 'Login ' : 'Login ditolak: ') . $r['username'] . ($setuju ? ' disetujui.' : '.')];
    } catch (Throwable $e) {
        return [false, 'Keputusan belum tersimpan. Coba lagi.'];
    }
}

/** Status permintaan milik sesi ini: menunggu, disetujui, ditolak, kedaluwarsa, atau tidak_ada. */
function adm_minta_status(): string {
    $pdo = adm_minta_tabel();
    if (!$pdo) return 'tidak_ada';
    try {
        $r = adm_minta_milik_sesi($pdo);
        if (!$r) return 'tidak_ada';
        $sek = time();
        switch ($r['status']) {
            case 'menunggu': return (int)$r['dibuat'] < $sek - ADM_MINTA_KADALUWARSA ? 'kedaluwarsa' : 'menunggu';
            case 'disetujui': return (int)$r['diputuskan'] < $sek - ADM_MINTA_KLAIM ? 'kedaluwarsa' : 'disetujui';
            case 'ditolak': return 'ditolak';
            case 'kedaluwarsa': return 'kedaluwarsa';
            default: return 'tidak_ada';   // dipakai atau dibatalkan
        }
    } catch (Throwable $e) { return 'tidak_ada'; }
}

/** Isi sesi panel dari baris akun, dengan bentuk yang sama seperti login langsung. */
function adm_sesi_dari_akun(array $akun): void {
    if (session_status() === PHP_SESSION_ACTIVE) @session_regenerate_id(true);
    $_SESSION['portal_admin'] = [
        'id' => (int)$akun['id'], 'nama' => (string)$akun['nama'], 'username' => (string)$akun['username'],
        'role' => 'admin', 'source' => 'portal', 'satpol_id' => 0, 'damkar_id' => 0, 'authenticated_at' => time(),
        'peran' => (string)($akun['peran'] ?? '') === 'super' ? 'super' : 'admin',
        'wajib_ganti' => password_verify('praja wibawa123', (string)$akun['password']) ? 1 : 0,
    ];
    $_SESSION['user'] = [
        'id' => null, 'nama' => (string)$akun['nama'], 'username' => (string)$akun['username'],
        'role' => 'admin', 'jabatan' => 'Administrator Website', 'foto' => null,
    ];
    unset($_SESSION['uid'], $_SESSION['login_err'], $_SESSION['portal_admin_tunggu']);
}

/** Pakai persetujuan: sekali, hanya oleh peramban pemilik token, dalam jendela klaim. @return array{0:bool,1:string} */
function adm_minta_klaim(): array {
    $pdo = adm_minta_tabel();
    if (!$pdo) return [false, 'Antrean persetujuan belum siap.'];
    try {
        $r = adm_minta_milik_sesi($pdo);
        if (!$r) return [false, 'Permintaan login tidak ditemukan. Silakan masuk lagi.'];
        $up = $pdo->prepare("UPDATE portal_login_minta SET status='dipakai' WHERE id=? AND token_hash=? AND status='disetujui' AND diputuskan>=?");
        $up->execute([(int)$r['id'], $r['token_hash'], time() - ADM_MINTA_KLAIM]);
        if ($up->rowCount() !== 1) {
            if ($r['status'] === 'menunggu') return [false, 'Masih menunggu persetujuan Super Admin.'];
            if ($r['status'] === 'ditolak') { unset($_SESSION['portal_admin_tunggu']); return [false, 'Login Anda ditolak Super Admin.']; }
            unset($_SESSION['portal_admin_tunggu']);
            return [false, 'Persetujuan sudah tidak berlaku. Silakan masuk lagi.'];
        }
        $st = $pdo->prepare('SELECT * FROM portal_admin_accounts WHERE id=?');
        $st->execute([(int)$r['akun_id']]);
        $akun = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($akun) || !(int)$akun['aktif']) {
            unset($_SESSION['portal_admin_tunggu']);
            return [false, 'Akun ini sudah tidak aktif. Hubungi Super Admin.'];
        }
        adm_sesi_dari_akun($akun);
        portal_log('masuk', 'Login disetujui oleh ' . (string)$r['oleh']);
        return [true, ''];
    } catch (Throwable $e) {
        return [false, 'Persetujuan belum bisa dipakai. Coba lagi.'];
    }
}

/** Admin membatalkan permintaannya sendiri dan melepas sesi tunggu. */
function adm_minta_batal(): void {
    try {
        $pdo = adm_minta_tabel();
        if ($pdo && ($r = adm_minta_milik_sesi($pdo))) {
            $pdo->prepare("UPDATE portal_login_minta SET status='dibatalkan' WHERE id=? AND status='menunggu'")->execute([(int)$r['id']]);
        }
    } catch (Throwable $e) { /* sesi tetap dilepas */ }
    unset($_SESSION['portal_admin_tunggu']);
}

/** Jumlah permintaan menunggu yang masih berlaku. Hanya membaca, aman dipanggil di tiap halaman. */
function adm_minta_jumlah(): int {
    $pdo = adm_minta_tabel();
    if (!$pdo) return 0;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM portal_login_minta WHERE status='menunggu' AND dibuat>=?");
        $st->execute([time() - ADM_MINTA_KADALUWARSA]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
