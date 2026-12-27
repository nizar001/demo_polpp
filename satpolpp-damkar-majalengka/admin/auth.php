<?php
declare(strict_types=1);

require_once __DIR__ . '/../portal/bootstrap.php';
require_once __DIR__ . '/_lib.php';
require_once __DIR__ . '/_persetujuan.php';

function portal_admin_user(): ?array {
    $u = $_SESSION['portal_admin'] ?? null;
    return is_array($u) && ($u['role'] ?? '') === 'admin' ? $u : null;
}

/** Kata sandi bawaan lama yang pernah tertanam di kode/panduan. Dilarang dipakai. */
if (!defined('PORTAL_SANDI_DILARANG')) define('PORTAL_SANDI_DILARANG', ['praja wibawa123', 'admin123', 'operator123', 'pimpinan123']);

function portal_admin_require(): array {
    $u = portal_admin_user();
    if (!$u) {
        header('Location: ' . purl('masuk.php'));
        exit;
    }
    // Akun yang masuk dengan sandi bawaan hanya boleh membuka halaman Akun sampai sandi diganti.
    if (!empty($u['wajib_ganti'])) {
        $pdo = portal_settings_pdo();
        $masihBawaan = true;
        try {
            $st = $pdo->prepare('SELECT password FROM portal_admin_accounts WHERE id=?');
            $st->execute([(int)$u['id']]);
            $h = (string)$st->fetchColumn();
            $masihBawaan = $h !== '' && password_verify('praja wibawa123', $h);
        } catch (Throwable $e) {}
        if (!$masihBawaan) { unset($_SESSION['portal_admin']['wajib_ganti']); }
        elseif (!in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')), ['akun.php', 'logout.php'], true)) {
            header('Location: ' . purl('admin/akun.php?wajib=1'));
            exit;
        }
    }
    if (!adm_boleh((string)($_SERVER['SCRIPT_NAME'] ?? ''))) {
        $_SESSION['portal_admin_flash'] = ['type' => 'error', 'message' => 'Peran Anda tidak punya izin untuk halaman itu.'];
        header('Location: ' . purl('admin/'));
        exit;
    }
    return $u;
}

function portal_admin_find_unit_admin(string $unit, string $username): ?array {
    $pdo = unit_pdo($unit);
    if (!$pdo) return null;
    try {
        $st = $pdo->prepare("SELECT id,nama,username,password,role,aktif,gagal,terkunci_sampai FROM users WHERE LOWER(username)=? LIMIT 1");
        $st->execute([mb_strtolower($username)]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return is_array($r) ? $r : null;
    } catch (Throwable $e) {
        return null;
    }
}

function portal_admin_bump_failure(string $unit, int $id, int $count): void {
    $pdo = unit_pdo($unit);
    if (!$pdo) return;
    $lockUntil = $count >= 5 ? time() + 300 : 0;
    try {
        $st = $pdo->prepare('UPDATE users SET gagal=?, terkunci_sampai=? WHERE id=?');
        $st->execute([$lockUntil ? 0 : $count, $lockUntil, $id]);
    } catch (Throwable $e) {}
}

function portal_admin_mark_login(string $unit, int $id): void {
    $pdo = unit_pdo($unit);
    if (!$pdo) return;
    try {
        $st = $pdo->prepare('UPDATE users SET gagal=0, terkunci_sampai=0, last_login=? WHERE id=?');
        $st->execute([date('Y-m-d H:i:s'), $id]);
    } catch (Throwable $e) {}
}

/** Database akun khusus panel terpadu, terpisah dari akun operator di tiap aplikasi. */
function portal_admin_accounts_init(): bool {
    $pdo = portal_settings_pdo();
    if (!$pdo) return false;
    try {
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS portal_admin_accounts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nama TEXT NOT NULL,
                username TEXT NOT NULL,
                username_norm TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                aktif INTEGER NOT NULL DEFAULT 1,
                gagal INTEGER NOT NULL DEFAULT 0,
                terkunci_sampai INTEGER NOT NULL DEFAULT 0,
                last_login TEXT NULL,
                created_at TEXT NOT NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS portal_admin_accounts (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(120) NOT NULL,
                username VARCHAR(80) NOT NULL,
                username_norm VARCHAR(80) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                aktif TINYINT NOT NULL DEFAULT 1,
                gagal INT NOT NULL DEFAULT 0,
                terkunci_sampai INT NOT NULL DEFAULT 0,
                last_login DATETIME NULL,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        try { $pdo->query('SELECT peran FROM portal_admin_accounts LIMIT 1'); }
        catch (Throwable $e) { try { $pdo->exec("ALTER TABLE portal_admin_accounts ADD COLUMN peran VARCHAR(12) NOT NULL DEFAULT 'super'"); } catch (Throwable $e2) {} }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function portal_admin_accounts_all(): array {
    if (!portal_admin_accounts_init()) return [];
    $pdo = portal_settings_pdo();
    if (!$pdo) return [];
    try { return $pdo->query('SELECT id,nama,username,peran,aktif,last_login,created_at FROM portal_admin_accounts ORDER BY id ASC')->fetchAll(); } catch (Throwable $e) { return []; }
}

function portal_admin_account_update(int $id, array $fields): bool {
    if (!portal_admin_accounts_init()) return false;
    $pdo = portal_settings_pdo();
    if (!$pdo) return false;
    try {
        $sets = []; $vals = [];
        foreach (['nama','username','username_norm','password','aktif','peran'] as $key) {
            if (array_key_exists($key, $fields)) { $sets[] = $key . '=?'; $vals[] = $fields[$key]; }
        }
        if (!$sets) return true;
        $vals[] = $id;
        $st = $pdo->prepare('UPDATE portal_admin_accounts SET ' . implode(',', $sets) . ' WHERE id=?');
        return $st->execute($vals);
    } catch (Throwable $e) { return false; }
}

function portal_admin_attempt_login(string $username, string $password, bool $legacy = false): array {
    $username = trim($username);
    if ($username === '' || $password === '') return [false, 'Isi nama pengguna dan kata sandi.'];

    // Akun terpadu didahulukan; kredensial lama tetap berlaku sebagai jalur kompatibilitas.
    if (portal_admin_accounts_init()) {
        $pdo = portal_settings_pdo();
        try {
            $norm = mb_strtolower($username);
            $st = $pdo->prepare('SELECT * FROM portal_admin_accounts WHERE username_norm=? LIMIT 1');
            $st->execute([$norm]);
            $account = $st->fetch(PDO::FETCH_ASSOC);
            if (is_array($account)) {
                if (!(int)$account['aktif']) return [false, 'Akun administrator ini sedang dinonaktifkan.'];
                if ((int)$account['terkunci_sampai'] > time()) {
                    $minutes = (int)ceil(((int)$account['terkunci_sampai'] - time()) / 60);
                    return [false, 'Akun terkunci sementara. Coba kembali dalam ' . $minutes . ' menit.'];
                }
                if (!password_verify($password, (string)$account['password'])) {
                    $failed = (int)$account['gagal'] + 1;
                    $locked = $failed >= 5 ? time() + 300 : 0;
                    $up = $pdo->prepare('UPDATE portal_admin_accounts SET gagal=?,terkunci_sampai=? WHERE id=?');
                    $up->execute([$locked ? 0 : $failed, $locked, (int)$account['id']]);
                    portal_log('masuk-gagal', 'Kata sandi salah (percobaan ' . $failed . ')', (string)$account['nama']);
                    return [false, $locked ? 'Terlalu banyak percobaan. Akun dikunci selama 5 menit.' : 'Nama pengguna atau kata sandi tidak sesuai.'];
                }
                $up = $pdo->prepare('UPDATE portal_admin_accounts SET gagal=0,terkunci_sampai=0,last_login=? WHERE id=?');
                $up->execute([date('Y-m-d H:i:s'), (int)$account['id']]);
                if (password_needs_rehash((string)$account['password'], PASSWORD_DEFAULT)) {
                    $rehash = $pdo->prepare('UPDATE portal_admin_accounts SET password=? WHERE id=?');
                    $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int)$account['id']]);
                }
                // Selain Super Admin, login menunggu persetujuan Super Admin lebih dulu (admin/_persetujuan.php).
                if (adm_perlu_persetujuan($account)) return adm_minta_buat($account);
                session_regenerate_id(true);
                $_SESSION['portal_admin'] = [
                    'id' => (int)$account['id'], 'nama' => (string)$account['nama'],
                    'username' => (string)$account['username'], 'role' => 'admin', 'source' => 'portal',
                    'satpol_id' => 0, 'damkar_id' => 0, 'authenticated_at' => time(),
                    'peran' => (string)($account['peran'] ?? '') === 'super' ? 'super' : 'admin',
                    'wajib_ganti' => password_verify('praja wibawa123', (string)$account['password']) ? 1 : 0,
                ];
                $_SESSION['user'] = [
                    'id' => null, 'nama' => (string)$account['nama'], 'username' => (string)$account['username'],
                    'role' => 'admin', 'jabatan' => 'Administrator Website', 'foto' => null,
                ];
                unset($_SESSION['uid'], $_SESSION['login_err']);
                portal_log('masuk', 'Login berhasil dari panel');
                return [true, ''];
            }
        } catch (Throwable $e) {
            // Bila tabel portal gagal dibaca, sistem mencoba akun admin lama di bawah.
        }
    }

    if (!$legacy) { usleep(250000); return [false, 'Nama pengguna atau kata sandi tidak sesuai.']; }
    // Kompatibilitas (nonaktif secara bawaan): akun admin lama di database Satpol PP / Damkar.
    $matches = [];
    foreach (['satpolpp', 'damkar'] as $unit) {
        $u = portal_admin_find_unit_admin($unit, $username);
        if ($u && (string)($u['role'] ?? '') === 'admin') $matches[$unit] = $u;
    }
    if (!$matches) { usleep(250000); return [false, 'Nama pengguna atau kata sandi administrator tidak sesuai.']; }

    $lockMessage = '';
    foreach ($matches as $unit => $u) {
        if ((int)($u['terkunci_sampai'] ?? 0) > time()) {
            $minutes = (int)ceil(((int)$u['terkunci_sampai'] - time()) / 60);
            $lockMessage = 'Akun terkunci sementara. Coba kembali dalam ' . $minutes . ' menit.';
            continue;
        }
        if (!(int)($u['aktif'] ?? 0)) continue;
        if (in_array($password, PORTAL_SANDI_DILARANG, true)) {
            $lockMessage = 'Kata sandi bawaan tidak diizinkan lagi. Masuk dengan akun administrator website, lalu ganti sandi akun unit di database.';
            continue;
        }
        if (!password_verify($password, (string)$u['password'])) {
            portal_admin_bump_failure($unit, (int)$u['id'], (int)($u['gagal'] ?? 0) + 1);
            continue;
        }
        $ids = ['satpolpp' => 0, 'damkar' => 0];
        foreach (['satpolpp', 'damkar'] as $target) {
            $other = $matches[$target] ?? portal_admin_find_unit_admin($target, $username);
            if ($other && (string)($other['role'] ?? '') === 'admin' && (int)($other['aktif'] ?? 0) && password_verify($password, (string)$other['password'])) $ids[$target] = (int)$other['id'];
        }
        portal_admin_mark_login($unit, (int)$u['id']);
        session_regenerate_id(true);
        $_SESSION['portal_admin'] = [
            'id' => (int)$u['id'], 'nama' => (string)$u['nama'], 'username' => (string)$u['username'],
            'role' => 'admin', 'source' => $unit, 'satpol_id' => $ids['satpolpp'], 'damkar_id' => $ids['damkar'],
            'authenticated_at' => time(),
        ];
        if ($ids['satpolpp'] > 0) $_SESSION['uid'] = $ids['satpolpp']; else unset($_SESSION['uid']);
        $_SESSION['user'] = ['id' => $ids['damkar'] > 0 ? $ids['damkar'] : null, 'nama' => (string)$u['nama'], 'username' => (string)$u['username'], 'role' => 'admin', 'jabatan' => 'Administrator Website', 'foto' => null];
        return [true, ''];
    }
    return [false, $lockMessage !== '' ? $lockMessage : 'Nama pengguna atau kata sandi administrator tidak sesuai.'];
}

function portal_admin_logout(): void {
    unset($_SESSION['portal_admin'], $_SESSION['portal_member'], $_SESSION['uid'], $_SESSION['user'], $_SESSION['login_err']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

/** Simpan beberapa pengaturan portal (tabel settings; MySQL atau SQLite cadangan). */
function portal_setting_save(array $kv): bool {
    $pdo = portal_settings_pdo();
    if (!$pdo) return false;
    try {
        $sql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v'
            : 'INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)';
        $st = $pdo->prepare($sql);
        foreach ($kv as $k => $v) $st->execute([(string)$k, (string)$v]);
        return true;
    } catch (Throwable $e) { return false; }
}
