<?php
function current_user(): ?array {
    if (!empty($_SESSION['portal_admin']) && (($_SESSION['portal_admin']['role'] ?? '') === 'admin')) {
        $pa = $_SESSION['portal_admin'];
        $_SESSION['user'] = [
            'id' => ((int)($pa['damkar_id'] ?? 0) > 0 ? (int)$pa['damkar_id'] : null), 'nama' => (string)($pa['nama'] ?? 'Administrator Website'),
            'username' => (string)($pa['username'] ?? ''), 'role' => 'admin',
            'jabatan' => 'Administrator Website', 'foto' => null,
        ];
        return $_SESSION['user'];
    }
    return $_SESSION['user'] ?? null;
}
/** Masuk otomatis sebagai admin pertama (tanpa form login) HANYA bila define('AUTO_LOGIN', true) ada di config.
 *  Bila tidak didefinisikan, fungsi ini tertutup. config/config.php menetapkan false, jadi form login dipakai. */
function auto_login_aktif(): bool { return defined('AUTO_LOGIN') && AUTO_LOGIN; }   // tertutup bila tidak didefinisikan (config.php menetapkan false)
function is_logged(): bool {
    if (!empty($_SESSION['portal_admin']) && (($_SESSION['portal_admin']['role'] ?? '') === 'admin')) {
        current_user();
        return true;
    }
    if (empty($_SESSION['user']) && auto_login_aktif()) {
        try {
            ensure_schema();
            $u = row("SELECT * FROM users WHERE aktif = 1 AND role = 'admin' ORDER BY id LIMIT 1");
            if ($u) $_SESSION['user'] = ['id' => (int) $u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role'], 'jabatan' => $u['jabatan']];
        } catch (Throwable $e) {}
    }
    return !empty($_SESSION['user']);
}
function has_role(string ...$roles): bool { return is_logged() && in_array($_SESSION['user']['role'], $roles, true); }
function require_login(): void {
    if (!is_logged()) { flash('Silakan masuk terlebih dahulu.', 'warn'); redirect(url('admin/login.php')); }
    if (!empty($_SESSION['portal_admin']) && str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/')) {
        $file = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $hidden = ['index.php','surat_masuk.php','surat_keluar.php','surat_masuk_form.php','surat_masuk_detail.php','surat_keluar_detail.php','buat_surat.php','agenda.php','arsip.php','template.php','statistik.php','disposisi_print.php','export.php','ajax_surat.php','surat.php','users.php','log.php','akun.php'];
        if (in_array($file, $hidden, true)) {
            header('Location: ' . portal_home() . 'admin/');
            exit;
        }
    }
    ensure_schema();
}
function require_role(string ...$roles): void {
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) { http_response_code(403); die('<div style="font-family:sans-serif;max-width:520px;margin:15vh auto;padding:28px;border:2px solid #d3241b"><h2>Akses ditolak</h2><p>Peran Anda tidak memiliki izin untuk halaman ini.</p><a href="' . e(url('admin/')) . '">Kembali ke dasbor</a></div>'); }
}
/** Pesan kegagalan login terakhir (dipakai halaman login). */
function login_error(?string $set = null): string {
    if ($set !== null) $_SESSION['login_err'] = $set;
    return (string)($_SESSION['login_err'] ?? 'Username atau kata sandi salah.');
}
/** Masuk dengan username atau NIK 16 digit + kata sandi. Akun hasil pendaftaran KTP harus disetujui admin dulu. */
function attempt_login(string $username, string $password): bool {
    ensure_schema();
    $username = strtolower(trim($username));
    $digits = nik_clean($username);
    $byNik = strlen($digits) === 16 && preg_match('/^[\d\s.\-]+$/', $username);
    $u = $byNik ? row('SELECT * FROM users WHERE nik_hash = ?', [nik_hash($digits)]) : row('SELECT * FROM users WHERE username = ?', [$username]);
    if (!$u) { usleep(300000); login_error('Username atau kata sandi salah.'); return false; }
    if ((int)($u['terkunci_sampai'] ?? 0) > time()) {
        login_error('Akun dikunci sementara karena terlalu banyak percobaan. Coba lagi dalam ' . (int)ceil(((int)$u['terkunci_sampai'] - time()) / 60) . ' menit.');
        return false;
    }
    if (!password_verify($password, $u['password'])) {
        $g = (int)($u['gagal'] ?? 0) + 1; $lock = $g >= 5 ? time() + 300 : 0;
        update('users', ['gagal' => $lock ? 0 : $g, 'terkunci_sampai' => $lock], 'id = ?', [$u['id']]);
        login_error($lock ? 'Terlalu banyak percobaan. Akun dikunci 5 menit.' : 'Username atau kata sandi salah.');
        return false;
    }
    if (!(int)$u['aktif']) { login_error(!empty($u['menunggu']) ? 'Pendaftaran Anda belum disetujui administrator. Mohon tunggu konfirmasi.' : 'Akun ini dinonaktifkan. Hubungi administrator.'); return false; }
    if (($u['role'] ?? '') === 'admin') { login_error('Akun administrator menggunakan satu pintu masuk pada panel Administrator Website terpadu.'); return false; }
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role'], 'jabatan' => $u['jabatan']];
    unset($_SESSION['login_err']);
    update('users', ['last_login' => date('Y-m-d H:i:s'), 'gagal' => 0, 'terkunci_sampai' => 0], 'id = ?', [$u['id']]);
    log_act('login', 'Masuk ke sistem');
    return true;
}
function logout(): void { log_act('logout'); $_SESSION = []; session_destroy(); }
