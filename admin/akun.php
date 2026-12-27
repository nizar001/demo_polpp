<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
$available = portal_admin_accounts_init();
$currentPortalId = (($admin['source'] ?? '') === 'portal') ? (int)($admin['id'] ?? 0) : 0;
$errors = [];
$message = '';
$pdo = portal_settings_pdo();
$lokal = !unit_pdo('satpolpp') && $pdo;

/** Peran dan status akun target, atau null bila tidak ada. */
$infoAkun = static function (PDO $pdo, int $id): ?array {
    $st = $pdo->prepare('SELECT peran,aktif FROM portal_admin_accounts WHERE id=?');
    $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return is_array($r) ? $r : null;
};
$pesanSuper = 'Hanya Super Admin yang boleh mengelola akun Super Admin.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.';
    } elseif (!$available || !$pdo) {
        $errors[] = 'Penyimpanan akun belum tersedia. ' . (unit_last_error('satpolpp') ?: 'Periksa koneksi database') . ' Pastikan folder satpolpp/storage dapat ditulis.';
    } else {
        $action = p_in('action');
        try {
            if ($action === 'create') {
                $nama = mb_substr(p_in('nama'), 0, 120);
                $username = mb_substr(p_in('username'), 0, 80);
                $password = (string)($_POST['password'] ?? '');
                if ($nama === '' || $username === '' || $password === '') throw new RuntimeException('Nama, username, dan kata sandi wajib diisi.');
                if (mb_strlen($password) < 10) throw new RuntimeException('Kata sandi baru minimal 10 karakter.');
                if (p_in('peran') === 'super' && !adm_akun_boleh_kelola('super')) throw new RuntimeException($pesanSuper);
                $peran = isset(ADM_PERAN[p_in('peran')]) ? p_in('peran') : 'admin';
                $norm = mb_strtolower($username);
                $check = $pdo->prepare('SELECT id FROM portal_admin_accounts WHERE username_norm=? LIMIT 1');
                $check->execute([$norm]);
                if ($check->fetchColumn()) throw new RuntimeException('Username tersebut sudah digunakan.');
                $st = $pdo->prepare('INSERT INTO portal_admin_accounts (nama,username,username_norm,password,aktif,gagal,terkunci_sampai,created_at,peran) VALUES (?,?,?,?,1,0,0,?,?)');
                $st->execute([$nama, $username, $norm, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), $peran]);
                portal_log('akun-tambah', $username . ' (' . $peran . ')');
                $message = 'Akun administrator baru berhasil ditambahkan.';
            } elseif ($action === 'update') {
                $id = (int)p_in('id');
                $nama = mb_substr(p_in('nama'), 0, 120);
                $username = mb_substr(p_in('username'), 0, 80);
                $password = (string)($_POST['password'] ?? '');
                if ($id < 1 || $nama === '' || $username === '') throw new RuntimeException('Nama dan username tidak boleh kosong.');
                $target = $infoAkun($pdo, $id);
                if (!$target) throw new RuntimeException('Akun tidak ditemukan.');
                if (!adm_akun_boleh_kelola((string)$target['peran'])) throw new RuntimeException($pesanSuper);
                $norm = mb_strtolower($username);
                $check = $pdo->prepare('SELECT id FROM portal_admin_accounts WHERE username_norm=? AND id<>? LIMIT 1');
                $check->execute([$norm, $id]);
                if ($check->fetchColumn()) throw new RuntimeException('Username tersebut sudah digunakan oleh akun lain.');
                $fields = ['nama' => $nama, 'username' => $username, 'username_norm' => $norm];
                if (isset(ADM_PERAN[p_in('peran')])) {
                    $peranBaru = p_in('peran');
                    if ($peranBaru === 'super' && !adm_akun_boleh_kelola('super')) throw new RuntimeException($pesanSuper);
                    if ((string)$target['peran'] === 'super' && $peranBaru !== 'super' && adm_super_aktif_lain($pdo, $id) === 0) {
                        throw new RuntimeException('Harus tetap ada satu Super Admin aktif.');
                    }
                    $fields['peran'] = $peranBaru;
                }
                portal_log('akun-ubah', $username);
                if ($password !== '') {
                    if (mb_strlen($password) < 10) throw new RuntimeException('Kata sandi baru minimal 10 karakter.');
                    $fields['password'] = password_hash($password, PASSWORD_DEFAULT);
                }
                if (!portal_admin_account_update($id, $fields)) throw new RuntimeException('Perubahan akun gagal disimpan.');
                if ($currentPortalId === $id) {
                    $_SESSION['portal_admin']['nama'] = $nama;
                    $_SESSION['portal_admin']['username'] = $username;
                    $_SESSION['user']['nama'] = $nama;
                    $_SESSION['user']['username'] = $username;
                }
                $message = 'Data akun berhasil diperbarui.';
            } elseif ($action === 'toggle') {
                $id = (int)p_in('id');
                $active = (int)p_in('aktif') === 1 ? 1 : 0;
                $target = $id > 0 ? $infoAkun($pdo, $id) : null;
                if (!$target) throw new RuntimeException('Akun tidak ditemukan.');
                if (!adm_akun_boleh_kelola((string)$target['peran'])) throw new RuntimeException($pesanSuper);
                if ($id === $currentPortalId && !$active) throw new RuntimeException('Akun yang sedang digunakan tidak dapat dinonaktifkan.');
                if (!$active && (string)$target['peran'] === 'super' && (int)$target['aktif'] === 1 && adm_super_aktif_lain($pdo, $id) === 0) {
                    throw new RuntimeException('Harus tetap ada satu Super Admin aktif.');
                }
                if (!$active) {
                    $count = (int)$pdo->query('SELECT COUNT(*) FROM portal_admin_accounts WHERE aktif=1')->fetchColumn();
                    if ($count <= 1) throw new RuntimeException('Minimal harus ada satu akun administrator aktif.');
                }
                if (!portal_admin_account_update($id, ['aktif' => $active])) throw new RuntimeException('Status akun gagal diperbarui.');
                $message = $active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.';
            } elseif ($action === 'delete') {
                $id = (int)p_in('id');
                if ($id < 1 || $id === $currentPortalId) throw new RuntimeException('Akun yang sedang digunakan tidak dapat dihapus.');
                $target = $infoAkun($pdo, $id);
                if (!$target) throw new RuntimeException('Akun tidak ditemukan.');
                if (!adm_akun_boleh_kelola((string)$target['peran'])) throw new RuntimeException($pesanSuper);
                if ((string)$target['peran'] === 'super' && (int)$target['aktif'] === 1 && adm_super_aktif_lain($pdo, $id) === 0) {
                    throw new RuntimeException('Harus tetap ada satu Super Admin aktif.');
                }
                $count = (int)$pdo->query('SELECT COUNT(*) FROM portal_admin_accounts WHERE aktif=1')->fetchColumn();
                $target = $pdo->prepare('SELECT aktif FROM portal_admin_accounts WHERE id=?');
                $target->execute([$id]);
                $isActive = (int)$target->fetchColumn() === 1;
                if ($isActive && $count <= 1) throw new RuntimeException('Minimal harus ada satu akun administrator aktif.');
                $del = $pdo->prepare('DELETE FROM portal_admin_accounts WHERE id=?');
                $del->execute([$id]);
                $message = 'Akun berhasil dihapus.';
            }
        } catch (Throwable $e) {
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan saat memproses akun. Periksa database.';
        }
    }
}
$accounts = portal_admin_accounts_all();
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title>Akun Administrator · Majalengka</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=9">
</head><body class="portal-admin">
<?php require_once __DIR__ . '/_nav.php'; adm_topbar($admin ?? null, 'akun'); ?>
<main class="admin-main narrow-admin">
  <section class="admin-welcome"><div><span class="eyebrow">Keamanan &amp; akses</span><h1>Daftar akun.</h1><p>Kelola pengguna yang dapat masuk ke panel administrasi terpadu Satpol PP dan Pemadam Kebakaran.</p></div><a class="visit-site secondary" href="<?= e(purl('admin/')) ?>">← Kembali ke panel</a></section>
  <?php if (!$available): ?><div class="admin-alert error">Penyimpanan akun tidak tersedia. <?= e(unit_last_error('satpolpp')) ?> Pastikan MySQL Satpol PP menyala, atau folder satpolpp/storage dapat ditulis.</div>
  <?php elseif ($lokal): ?><div class="admin-alert"><b>MySQL Satpol PP belum terhubung.</b> Akun disimpan di penyimpanan lokal website dan tetap bisa dipakai untuk masuk.<?php if (unit_last_error('satpolpp') !== ''): ?> <small>Sebab: <?= e(unit_last_error('satpolpp')) ?></small><?php endif; ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['portal_admin']['wajib_ganti'])): ?><div class="admin-alert error"><b>Ganti kata sandi dulu.</b> Akun Anda masih memakai kata sandi bawaan yang pernah tertulis di panduan. Ubah kata sandi akun Anda di bawah (minimal 10 karakter). Menu lain terbuka setelah itu.</div><?php endif; ?>
  <?php if ($message !== ''): ?><div class="admin-alert success"><?= e($message) ?></div><?php endif; ?>
  <?php foreach ($errors as $err): ?><div class="admin-alert error"><?= e($err) ?></div><?php endforeach; ?>
  <section class="account-panel">
    <div class="editor-title"><div class="account-symbol">＋</div><div><h2>Tambah akun administrator</h2><p>Akun baru dapat mengelola website Satpol PP, Damkar, dan Aslinmas.</p></div></div>
    <form method="post" class="account-create">
      <?= p_csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="account-grid"><div><label>Nama pengelola</label><input name="nama" required maxlength="120" placeholder="Nama lengkap"></div><div><label>Username</label><input name="username" required maxlength="80" placeholder="Contoh: nama pengguna"></div><div><label>Kata sandi</label><input type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="Minimal 10 karakter"></div></div>
      <div style="margin:10px 0"><label>Peran</label><select name="peran"><?php foreach (adm_peran_pilihan() as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === 'admin' ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select><small style="display:block;color:#6e6e73">Super Admin: semua menu dan persetujuan login admin. Admin: semua menu kecuali persetujuan login, dan tidak bisa mengelola akun Super Admin.</small></div>
      <button class="primary-submit" type="submit">Tambah akun <span>＋</span></button>
    </form>
  </section>
  <section class="account-panel account-list-panel">
    <div class="section-heading"><div><span class="eyebrow">Akses aktif &amp; nonaktif</span><h2>Daftar akun administrator</h2></div><span class="account-count"><?= count($accounts) ?> akun</span></div>
    <?php if (!$accounts): ?><div class="account-empty">Belum ada akun yang dapat ditampilkan.</div><?php else: ?>
    <div class="account-list">
      <?php foreach ($accounts as $a): $self = $currentPortalId > 0 && (int)$a['id'] === $currentPortalId;
        $peranAkun = isset(ADM_PERAN[(string)($a['peran'] ?? '')]) ? (string)$a['peran'] : 'admin';
        $bolehKelola = adm_akun_boleh_kelola($peranAkun); ?>
      <article class="account-row">
        <div class="account-person"><span class="account-avatar"><?= e(mb_strtoupper(mb_substr((string)$a['nama'],0,1))) ?></span><div><b><?= e($a['nama']) ?><?= $self ? ' <small>(akun saat ini)</small>' : '' ?></b><span>@<?= e($a['username']) ?></span><small><?= e(ADM_PERAN[$peranAkun]) ?> · Login terakhir: <?= e($a['last_login'] ?: 'Belum pernah') ?></small></div></div>
        <span class="account-status <?= (int)$a['aktif'] ? 'active' : 'inactive' ?>"><?= (int)$a['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
        <?php if ($bolehKelola): ?>
        <details class="account-edit"><summary>Ubah</summary><form method="post" class="account-edit-form">
          <?= p_csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <label>Nama</label><input name="nama" value="<?= e($a['nama']) ?>" required maxlength="120">
          <label>Username</label><input name="username" value="<?= e($a['username']) ?>" required maxlength="80">
          <label>Peran</label><select name="peran"><?php foreach (adm_peran_pilihan() as $k => $n): ?><option value="<?= e($k) ?>"<?= $peranAkun === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
          <label>Kata sandi baru <small>(kosongkan jika tidak diganti)</small></label><input type="password" name="password" minlength="10" autocomplete="new-password">
          <button class="small-action" type="submit">Simpan perubahan</button>
        </form></details>
        <div class="account-actions">
          <?php if (!$self): ?>
          <form method="post"><?= p_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="aktif" value="<?= (int)$a['aktif'] ? 0 : 1 ?>"><button class="small-action" type="submit"><?= (int)$a['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" onsubmit="return confirm('Hapus akun administrator ini?')"><?= p_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="small-action danger" type="submit">Hapus</button></form>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div><?php endif; ?>
  </section>
  <footer class="admin-footer">Kata sandi disimpan dalam bentuk hash, bukan teks biasa. Jangan bagikan kredensial administrator kepada pihak yang tidak berwenang.</footer>
</main></body></html>
