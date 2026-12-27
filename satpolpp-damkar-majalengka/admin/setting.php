<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
$GLOBALS['adm_active'] = 'setting';
$available = portal_admin_accounts_init();
$pdo = portal_settings_pdo();
$myId = (($admin['source'] ?? '') === 'portal') ? (int)($admin['id'] ?? 0) : 0;
$errors = []; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba lagi.';
    } elseif (!$available || !$pdo || $myId < 1) {
        $errors[] = 'Profil ini tidak bisa diubah dari sini.';
    } else {
        try {
            $nama = mb_substr(p_in('nama'), 0, 120);
            $user = mb_substr(p_in('username'), 0, 80);
            $lama = (string)($_POST['lama'] ?? '');
            $baru = (string)($_POST['baru'] ?? '');
            $ulang = (string)($_POST['ulang'] ?? '');
            if ($nama === '' || $user === '') throw new RuntimeException('Nama dan username wajib diisi.');
            $st = $pdo->prepare('SELECT password FROM portal_admin_accounts WHERE id=?');
            $st->execute([$myId]);
            $hash = (string)$st->fetchColumn();
            if ($hash === '' || !password_verify($lama, $hash)) throw new RuntimeException('Kata sandi saat ini salah.');
            $norm = mb_strtolower($user);
            $cek = $pdo->prepare('SELECT id FROM portal_admin_accounts WHERE username_norm=? AND id<>? LIMIT 1');
            $cek->execute([$norm, $myId]);
            if ($cek->fetchColumn()) throw new RuntimeException('Username itu sudah dipakai admin lain.');
            $f = ['nama' => $nama, 'username' => $user, 'username_norm' => $norm];
            if ($baru !== '') {
                if (mb_strlen($baru) < 10) throw new RuntimeException('Kata sandi baru minimal 10 karakter.');
                if ($baru !== $ulang) throw new RuntimeException('Ulangi kata sandi baru dengan sama persis.');
                $f['password'] = password_hash($baru, PASSWORD_DEFAULT);
            }
            if (!portal_admin_account_update($myId, $f)) throw new RuntimeException('Perubahan gagal disimpan.');
            $_SESSION['portal_admin']['nama'] = $nama; $_SESSION['portal_admin']['username'] = $user;
            $_SESSION['user']['nama'] = $nama; $_SESSION['user']['username'] = $user;
            $admin = portal_admin_user() ?: $admin;
            $ok = 'Profil berhasil disimpan.';
        } catch (RuntimeException $e) { $errors[] = $e->getMessage(); }
        catch (Throwable $e) { $errors[] = 'Terjadi kesalahan database. Buka menu Cek dan perbaiki.'; }
    }
}
$akun = portal_admin_accounts_all();
$me = null;
foreach ($akun as $a) if ((int)$a['id'] === $myId) $me = $a;
$ago = static function (?string $t): string {
    if (!$t) return 'Belum pernah masuk';
    $s = time() - (int)strtotime($t);
    if ($s < 120) return 'Baru saja';
    if ($s < 3600) return floor($s / 60) . ' menit lalu';
    if ($s < 86400) return floor($s / 3600) . ' jam lalu';
    return p_tgl(substr($t, 0, 10)) . ', ' . substr($t, 11, 5);
};

require __DIR__ . '/_shell.php';
adm_head('Profil dan daftar admin', 'Pengaturan akun', 'Profil dan daftar admin.', 'Ubah profil Anda dan lihat siapa saja yang menjadi admin website.');
if ($ok): ?><div class="admin-alert success"><?= e($ok) ?></div><?php endif;
foreach ($errors as $er): ?><div class="admin-alert error"><?= e($er) ?></div><?php endforeach; ?>

<?php if ($me): ?>
<form class="linmas-editor" method="post" autocomplete="off">
  <?= p_csrf_field() ?>
  <div class="editor-title"><span class="account-avatar"><?= e(mb_strtoupper(mb_substr((string)$me['nama'], 0, 1))) ?></span><div><h2>Profil saya</h2><p>Akun dibuat <?= e(p_tgl(substr((string)$me['created_at'], 0, 10))) ?>. Login terakhir: <?= e($ago($me['last_login'])) ?>.</p></div></div>
  <div class="adm-2">
    <div><label for="nama">Nama lengkap</label><input id="nama" name="nama" required maxlength="120" value="<?= e($me['nama']) ?>"></div>
    <div><label for="username">Username</label><input id="username" name="username" required maxlength="80" value="<?= e($me['username']) ?>"></div>
    <div><label for="baru">Kata sandi baru <small>(kosongkan bila tidak diganti)</small></label><input id="baru" type="password" name="baru" minlength="10" autocomplete="new-password"></div>
    <div><label for="ulang">Ulangi kata sandi baru</label><input id="ulang" type="password" name="ulang" minlength="10" autocomplete="new-password"></div>
  </div>
  <label for="lama">Kata sandi saat ini <small>(wajib untuk menyimpan)</small></label><input id="lama" type="password" name="lama" required autocomplete="current-password">
  <div class="editor-actions"><button type="submit" class="primary-submit">Simpan profil <span>✓</span></button></div>
</form>
<?php else: ?>
<div class="admin-alert">Anda masuk dengan akun admin lama milik satuan, jadi profilnya diubah di panel satuan tersebut. Daftar admin terpadu tetap bisa dilihat di bawah.</div>
<?php endif; ?>

<section class="adm-list"><h2>Admin website (<?= count($akun) ?>)</h2>
<?php if (!$akun): ?><p class="adm-empty">Daftar admin belum bisa dibaca. Buka menu Cek dan perbaiki.</p><?php else: ?>
<div class="adm-table"><table><thead><tr><th>Admin</th><th>Status</th><th>Login terakhir</th><th>Bergabung</th></tr></thead><tbody>
<?php foreach ($akun as $a): $self = (int)$a['id'] === $myId; ?>
<tr><td><b><?= e($a['nama']) ?></b><?= $self ? ' <small>(Anda)</small>' : '' ?><small>@<?= e($a['username']) ?></small></td>
<td><span class="account-status <?= (int)$a['aktif'] ? 'active' : 'inactive' ?>"><?= (int)$a['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
<td><?= e($ago($a['last_login'])) ?></td><td><?= e(p_tgl(substr((string)$a['created_at'], 0, 10))) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<p style="margin-top:14px"><a class="visit-site secondary" href="<?= e(purl('admin/akun.php')) ?>">Tambah, nonaktifkan, atau hapus admin →</a></p>
<?php endif; ?></section>
<?php adm_foot();
