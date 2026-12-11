<?php
declare(strict_types=1);

function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    if (!empty($_SESSION['portal_admin']) && (($_SESSION['portal_admin']['role'] ?? '') === 'admin')) {
        $pa = $_SESSION['portal_admin'];
        return $u = [
            'id' => ((int)($pa['satpol_id'] ?? 0) > 0 ? (int)$pa['satpol_id'] : null), 'nama' => (string)($pa['nama'] ?? 'Administrator Website'),
            'username' => (string)($pa['username'] ?? ''), 'role' => 'admin', 'jabatan' => 'Administrator Website',
            'telp' => '', 'foto' => null, 'aktif' => 1, 'nik_mask' => null,
            'tempat_lahir' => null, 'tgl_lahir' => null, 'jk' => null, 'alamat' => null,
        ];
    }
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return $u = null;
    try {
        $r = row('SELECT id,nama,username,role,jabatan,telp,foto,aktif,nik_mask,tempat_lahir,tgl_lahir,jk,alamat FROM users WHERE id=?', [$id]);
    } catch (Throwable $e) { return $u = null; }
    if (!$r || !(int)$r['aktif']) { unset($_SESSION['uid']); return $u = null; }
    return $u = $r;
}

/** Admin selalu lolos. Peran lain harus tercantum. */
function can(string ...$roles): bool {
    $u = current_user();
    if (!$u) return false;
    return $u['role'] === 'admin' || in_array($u['role'], $roles, true);
}

function require_login(string ...$roles): array {
    $u = current_user();
    if ($u && !empty($_SESSION['portal_admin']) && str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/')) {
        $file = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $hidden = ['index.php','surat_masuk.php','surat_keluar.php','buat_surat.php','merge.php','template.php','disposisi.php','arsip.php','berkas.php','cetak.php','cari.php','pengguna.php','log.php'];
        if (in_array($file, $hidden, true)) {
            header('Location: ' . portal_home() . 'admin/');
            exit;
        }
    }
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    if ($roles && !can(...$roles)) forbidden();
    return $u;
}

function forbidden(): never {
    http_response_code(403);
    admin_header('Akses ditolak', '');
    echo '<div class="empty card"><div class="empty-ic">' . icon('shield', 34) . '</div><h2>Akses ditolak</h2>'
        . '<p>Peran akun Anda belum memiliki izin untuk membuka halaman ini.</p>'
        . '<a class="btn btn-primary" href="' . e(url('admin/index.php')) . '">Kembali ke Dashboard</a></div>';
    admin_footer();
    exit;
}

function attempt_login(string $username, string $password): array {
    $u = preg_match('/^\d{16}$/', nik_clean($username)) && nik_clean($username) === $username
        ? row('SELECT * FROM users WHERE nik_hash=?', [nik_hash($username)])    // masuk dengan NIK + kata sandi
        : row('SELECT * FROM users WHERE username=?', [$username]);
    if (!$u) { usleep(300000); return [false, 'Nama pengguna atau kata sandi salah.']; }
    if ((int)$u['terkunci_sampai'] > time()) {
        $m = (int)ceil(((int)$u['terkunci_sampai'] - time()) / 60);
        return [false, "Akun dikunci sementara karena terlalu banyak percobaan. Coba lagi dalam $m menit."];
    }
    if (!(int)$u['aktif']) return [false, !empty($u['menunggu']) ? 'Pendaftaran Anda belum disetujui administrator. Mohon tunggu konfirmasi.' : 'Akun ini dinonaktifkan. Hubungi administrator.'];
    if (!password_verify($password, $u['password'])) {
        $g = (int)$u['gagal'] + 1;
        $lock = $g >= 5 ? time() + 300 : 0;
        q('UPDATE users SET gagal=?, terkunci_sampai=? WHERE id=?', [$lock ? 0 : $g, $lock, $u['id']]);
        return [false, $lock ? 'Terlalu banyak percobaan. Akun dikunci 5 menit.' : 'Nama pengguna atau kata sandi salah.'];
    }
    q('UPDATE users SET gagal=0, terkunci_sampai=0, last_login=? WHERE id=?', [now(), $u['id']]);
    if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    if (($u['role'] ?? '') === 'admin') { return [false, 'Gunakan satu pintu Administrator Website melalui menu Administrator di portal utama.']; }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    return [true, ''];
}
