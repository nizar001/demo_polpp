<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Akun saya'; $active = 'akun';
$u = current_user();
if (is_post()) {
    csrf_check();
    $me = row('SELECT * FROM users WHERE id = ?', [$u['id']]);
    $nama = post('nama'); $new = $_POST['baru'] ?? '';
    if ($nama === '') flash('Nama wajib diisi.', 'err');
    elseif ($new !== '' && !password_verify($_POST['lama'] ?? '', $me['password'])) flash('Kata sandi lama salah.', 'err');
    elseif ($new !== '' && strlen($new) < 6) flash('Kata sandi baru minimal 6 karakter.', 'err');
    elseif ($new !== '' && $new !== ($_POST['ulang'] ?? '')) flash('Konfirmasi kata sandi tidak sama.', 'err');
    else {
        $d = ['nama' => $nama, 'jabatan' => post('jabatan')];
        if ($new !== '') $d['password'] = password_hash($new, PASSWORD_DEFAULT);
        update('users', $d, 'id = ?', [$u['id']]);
        $_SESSION['user']['nama'] = $nama; $_SESSION['user']['jabatan'] = post('jabatan');
        log_act('akun', 'Memperbarui akun sendiri'); flash('Akun diperbarui.');
    }
    redirect('akun.php');
}
$me = row('SELECT * FROM users WHERE id = ?', [$u['id']]);
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="card" style="max-width:640px"><form method="post"><?= csrf_field() ?>
  <div class="fg"><label>Username</label><input class="in" value="<?= e($me['username']) ?>" disabled></div>
  <div class="row2"><div class="fg"><label class="req" for="nama">Nama lengkap</label><input class="in" id="nama" name="nama" required value="<?= e($me['nama']) ?>"></div><div class="fg"><label for="jabatan">Jabatan</label><input class="in" id="jabatan" name="jabatan" value="<?= e($me['jabatan']) ?>"></div></div>
  <h3 style="margin-top:22px">Ganti kata sandi</h3><p class="muted small">Kosongkan jika tidak ingin mengganti.</p>
  <div class="fg"><label for="lama">Kata sandi lama</label><input class="in" type="password" id="lama" name="lama" autocomplete="current-password"></div>
  <div class="row2"><div class="fg"><label for="baru">Kata sandi baru</label><input class="in" type="password" id="baru" name="baru" autocomplete="new-password"></div><div class="fg"><label for="ulang">Ulangi kata sandi baru</label><input class="in" type="password" id="ulang" name="ulang" autocomplete="new-password"></div></div>
  <button class="btn btn-red" type="submit">Simpan perubahan</button>
</form></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
