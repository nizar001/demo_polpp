<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$me = require_login('admin');
$act = get('act'); $id = (int)get('id');

if (is_post()) {
    csrf_check();
    try {
        $do = post('do'); $pid = (int)post('id');
        if ($do === 'simpan') {
            $nama = post('nama'); $user = strtolower(post('username')); $role = array_key_exists(post('role'), ROLE_LABEL) ? post('role') : 'staf'; $pw = (string)($_POST['password'] ?? '');
            if ($nama === '' || !preg_match('/^[a-z0-9._-]{3,30}$/', $user)) throw new RuntimeException('Nama wajib diisi dan nama pengguna 3–30 karakter (huruf kecil, angka, titik, strip).');
            if (val('SELECT 1 FROM users WHERE username=? AND id<>?', [$user, $pid])) throw new RuntimeException('Nama pengguna sudah dipakai.');
            $d = ['nama' => $nama, 'username' => $user, 'role' => $role, 'jabatan' => post('jabatan'), 'telp' => post('telp'), 'aktif' => post('aktif') === '1' ? 1 : 0];
            if ($pid) {
                if ($pid === (int)$me['id']) { $d['role'] = 'admin'; $d['aktif'] = 1; }
                if ($pw !== '') { if (strlen($pw) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.'); $d['password'] = password_hash($pw, PASSWORD_DEFAULT); $d['gagal'] = 0; $d['terkunci_sampai'] = 0; }
                update('users', $pid, $d); log_act('Ubah pengguna', $user);
            } else {
                if (strlen($pw) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
                insert('users', $d + ['password' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => now()]); log_act('Tambah pengguna', $user);
            }
            flash('success', 'Pengguna disimpan.'); redirect('admin/pengguna.php');
        }
        if ($do === 'setujui') {
            q('UPDATE users SET aktif=1, menunggu=0 WHERE id=?', [$pid]); log_act('Setujui pendaftaran', (string)val('SELECT username FROM users WHERE id=?', [$pid]));
            flash('success', 'Pendaftaran disetujui. Akun sudah dapat dipakai masuk.'); redirect('admin/pengguna.php');
        }
        if ($do === 'hapus') {
            if ($pid === (int)$me['id']) throw new RuntimeException('Anda tidak bisa menghapus akun yang sedang dipakai.');
            $r = row('SELECT * FROM users WHERE id=?', [$pid]);
            if ($r) {
                if ((int)val('SELECT COUNT(*) FROM disposisi WHERE kepada=? OR dari=?', [$pid, $pid]) > 0) {
                    q('UPDATE users SET aktif=0 WHERE id=?', [$pid]); flash('success', 'Akun memiliki riwayat disposisi sehingga dinonaktifkan, bukan dihapus.');
                } else { delete_file($r['foto']); q('DELETE FROM users WHERE id=?', [$pid]); flash('success', 'Pengguna dihapus.'); }
                log_act('Hapus pengguna', $r['username']);
            }
            redirect('admin/pengguna.php');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); $act = 'form'; $id = (int)post('id'); }
}

if ($act === 'form') {
    $r = $id ? row('SELECT * FROM users WHERE id=?', [$id]) : null;
    $v = fn(string $k, string $d = '') => e($_POST[$k] ?? ($r[$k] ?? $d));
    admin_header($r ? 'Ubah Pengguna' : 'Pengguna Baru', 'pengguna.php');
    page_head($r ? 'Ubah pengguna' : 'Pengguna baru', 'Atur peran agar setiap orang hanya melihat yang dibutuhkan.', '<a class="btn btn-ghost" href="' . e(url('admin/pengguna.php')) . '">&larr; Kembali</a>');
    ?>
<div class="grid g-main"><form method="post" class="card form"><?= csrf_field() ?><input type="hidden" name="do" value="simpan"><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="grid2">
    <div class="field"><label class="lbl">Nama lengkap <span class="req">*</span></label><input class="inp" name="nama" required value="<?= $v('nama') ?>"></div>
    <div class="field"><label class="lbl">Nama pengguna <span class="req">*</span></label><input class="inp" name="username" required autocomplete="off" value="<?= $v('username') ?>"></div>
    <div class="field"><label class="lbl">Peran</label><select class="inp" name="role"><?php foreach (ROLE_LABEL as $k => $l): ?><option value="<?= $k ?>" <?= ($_POST['role'] ?? ($r['role'] ?? 'staf')) === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label class="lbl">Jabatan</label><input class="inp" name="jabatan" value="<?= $v('jabatan') ?>"></div>
    <div class="field"><label class="lbl">Telepon / WhatsApp</label><input class="inp" name="telp" value="<?= $v('telp') ?>"></div>
    <div class="field"><label class="lbl">Kata sandi <?= $r ? '<small>(kosongkan jika tidak diganti)</small>' : '<span class="req">*</span>' ?></label><input class="inp" type="password" name="password" autocomplete="new-password" minlength="8" <?= $r ? '' : 'required' ?>></div>
  </div>
  <label class="check"><input type="checkbox" name="aktif" value="1" <?= ($_POST ? isset($_POST['aktif']) : ($r['aktif'] ?? 1)) ? 'checked' : '' ?>> Akun aktif</label>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('save', 16) ?> Simpan</button><a class="btn btn-ghost" href="<?= e(url('admin/pengguna.php')) ?>">Batal</a></div></form>
  <div class="card" style="align-self:start"><div class="card-h"><h3>Hak akses peran</h3></div><ul class="list-plain">
    <li><?= badge('admin') ?><span>Semua fitur, termasuk pengguna, log, dan pengaturan.</span></li><li><?= badge('operator') ?><span>Mencatat &amp; membuat surat, mail merge, pengaduan, berita, personel, profil.</span></li>
    <li><?= badge('pimpinan') ?><span>Melihat surat &amp; laporan, memberi disposisi.</span></li><li><?= badge('staf') ?><span>Melihat dan menindaklanjuti disposisi untuknya.</span></li></ul></div></div>
    <?php admin_footer(); exit;
}

$list = rows('SELECT * FROM users ORDER BY menunggu DESC, aktif DESC, role, nama');
admin_header('Pengguna', 'pengguna.php');
page_head('Pengguna & peran', 'Akun pegawai yang dapat masuk ke sistem.', '<a class="btn btn-primary" href="' . e(url('admin/pengguna.php?act=form')) . '">' . icon('plus', 16) . ' Pengguna baru</a>');
?>
<div class="card p0"><div class="table-wrap"><table class="table"><thead><tr><th>Pengguna</th><th>Peran</th><th>Terakhir masuk</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr style="<?= ($r['aktif'] || !empty($r['menunggu'])) ? '' : 'opacity:.55' ?>"><td><div class="row-flex" style="flex-wrap:nowrap"><?= avatar($r['foto'], $r['nama'], 38) ?><div><div class="t-main"><?= e($r['nama']) ?></div><div class="t-sub"><?= !empty($r['nik_mask']) ? e($r['nik_mask']) . ' · ' : '' ?>@<?= e($r['username']) ?> · <?= e($r['jabatan'] ?: '-') ?></div></div></div></td>
  <td><?= badge($r['role']) ?></td><td class="t-sub"><?= $r['last_login'] ? e(ago($r['last_login'])) : 'belum pernah' ?></td><td><?= !empty($r['menunggu']) ? '<span class="badge b-amber">Menunggu persetujuan</span>' : ($r['aktif'] ? '<span class="badge b-green">Aktif</span>' : '<span class="badge b-gray">Nonaktif</span>') ?></td>
  <td><div class="row-actions"><?php if (!empty($r['menunggu'])): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="do" value="setujui"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-primary btn-sm"><?= icon('check', 14) ?> Setujui</button></form><?php endif; ?><a class="ibtn" title="Ubah / atur ulang sandi" href="<?= e(url('admin/pengguna.php?act=form&id=' . $r['id'])) ?>"><?= icon('edit', 16) ?></a>
  <?php if ((int)$r['id'] !== (int)$me['id']): ?><form method="post" data-confirm="Hapus pengguna <?= e($r['nama']) ?>?" data-cyes="Ya, hapus" style="display:inline"><?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="ibtn danger"><?= icon('trash', 16) ?></button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php admin_footer();
