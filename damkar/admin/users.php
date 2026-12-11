<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
$page_title = 'Pengguna'; $active = 'users';
$id = (int) get('id'); $new = get('a') === 'baru'; $me = current_user()['id'];
if (is_post()) {
    csrf_check();
    if (post('act') === 'setujui') { $rl = in_array(post('role'), ['admin', 'operator', 'pimpinan'], true) ? post('role') : 'operator'; update('users', ['aktif' => 1, 'menunggu' => 0, 'role' => $rl], 'id = ?', [(int) post('id')]); log_act('pengguna', 'setujui #' . (int) post('id')); flash('Pendaftaran disetujui. Akun sudah aktif.'); redirect('users.php'); }
    if (post('act') === 'tolak') { q('DELETE FROM users WHERE id = ? AND menunggu = 1', [(int) post('id')]); log_act('pengguna', 'tolak #' . (int) post('id')); flash('Pendaftaran ditolak dan dihapus.'); redirect('users.php'); }
    if (post('act') === 'hapus') { if ((int) post('id') === $me) flash('Anda tidak dapat menghapus akun sendiri.', 'err'); else { q('DELETE FROM users WHERE id = ?', [(int) post('id')]); flash('Pengguna dihapus.'); } redirect('users.php'); }
    $d = ['nama' => post('nama'), 'username' => strtolower(post('username')), 'role' => in_array(post('role'), ['admin', 'operator', 'pimpinan'], true) ? post('role') : 'operator', 'jabatan' => nullable(post('jabatan')), 'aktif' => post('aktif') ? 1 : 0];
    $pw = $_POST['password'] ?? ''; $err = null;
    if ($d['nama'] === '' || !preg_match('/^[a-z0-9_.]{3,30}$/', $d['username'])) $err = 'Nama wajib diisi dan username 3-30 karakter (huruf kecil, angka, titik, garis bawah).';
    elseif (val('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$d['username'], $id])) $err = 'Username sudah dipakai.';
    elseif (!$id && strlen($pw) < 6) $err = 'Kata sandi minimal 6 karakter.';
    elseif ($pw !== '' && strlen($pw) < 6) $err = 'Kata sandi minimal 6 karakter.';
    elseif ($id === $me && (!$d['aktif'] || $d['role'] !== 'admin')) $err = 'Anda tidak dapat menonaktifkan atau menurunkan peran akun sendiri.';
    if (!$err) { if ($pw !== '') $d['password'] = password_hash($pw, PASSWORD_DEFAULT); if ($d['aktif']) $d['menunggu'] = 0; if ($id) update('users', $d, 'id = ?', [$id]); else insert('users', $d); log_act('pengguna', $d['username']); flash('Pengguna tersimpan.'); redirect('users.php'); }
    flash($err, 'err');
}
$eu = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;  // bukan $u: admin_header.php menimpa $u dengan pengguna yang login
require __DIR__ . '/../includes/admin_header.php';
if ($new || $eu): $v = $eu ?: ['nama' => '', 'username' => '', 'role' => 'operator', 'jabatan' => '', 'aktif' => 1]; ?>
<form class="card" method="post" style="max-width:640px"><?= csrf_field() ?>
  <div class="row2"><div class="fg"><label class="req" for="nama">Nama lengkap</label><input class="in" id="nama" name="nama" required value="<?= e($v['nama']) ?>"></div><div class="fg"><label class="req" for="username">Username</label><input class="in" id="username" name="username" required value="<?= e($v['username']) ?>" autocomplete="off"></div></div>
  <div class="row2"><div class="fg"><label for="role">Peran</label><select class="in" id="role" name="role"><option value="admin" <?= $v['role'] === 'admin' ? 'selected' : '' ?>>Admin (semua akses)</option><option value="operator" <?= $v['role'] === 'operator' ? 'selected' : '' ?>>Operator (persuratan dan konten)</option><option value="pimpinan" <?= $v['role'] === 'pimpinan' ? 'selected' : '' ?>>Pimpinan (lihat dan disposisi)</option></select></div><div class="fg"><label for="jabatan">Jabatan</label><input class="in" id="jabatan" name="jabatan" value="<?= e($v['jabatan']) ?>"></div></div>
  <div class="fg"><label for="password"><?= $eu ? 'Kata sandi baru (kosongkan jika tidak diganti)' : 'Kata sandi' ?></label><input class="in" type="password" id="password" name="password" autocomplete="new-password" <?= $eu ? '' : 'required' ?>></div>
  <label style="font-weight:600"><input type="checkbox" name="aktif" value="1" <?= !empty($v['aktif'] ?? 1) ? 'checked' : '' ?>> Akun aktif</label>
  <div class="acts" style="margin-top:18px"><button class="btn btn-red"><?= icon('save', 18) ?> Simpan</button><a class="btn btn-line" href="users.php">Batal</a></div>
</form>
<?php else: $tunggu = rows('SELECT * FROM users WHERE menunggu = 1 ORDER BY id'); $list = rows('SELECT * FROM users WHERE menunggu = 0 ORDER BY role, nama'); ?>
<?php if ($tunggu): ?><div class="card" style="border-left:4px solid #c9921a;margin-bottom:18px"><h3 style="margin:0 0 4px">Menunggu persetujuan (<?= count($tunggu) ?>)</h3><p class="muted" style="margin:0 0 12px">Pegawai yang mendaftar lewat Verifikasi KTP. Tentukan peran lalu setujui.</p>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Nama</th><th>NIK</th><th>Kontak</th><th>Peran &amp; aksi</th></tr></thead><tbody>
<?php foreach ($tunggu as $r): ?><tr><td><span class="t"><?= e($r['nama']) ?></span><span class="sub"><?= e($r['jabatan']) ?> · @<?= e($r['username']) ?></span></td><td><?= e($r['nik_mask']) ?></td><td><?= e($r['telp']) ?><span class="sub"><?= e($r['alamat']) ?></span></td><td>
<form method="post" class="acts"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><select class="in" name="role" style="width:auto"><option value="operator">Operator</option><option value="pimpinan">Pimpinan</option><option value="admin">Admin</option></select><button class="btn btn-red" name="act" value="setujui"><?= icon('check', 16) ?> Setujui</button><button class="btn btn-line" name="act" value="tolak" data-confirm="Tolak dan hapus pendaftaran ini?">Tolak</button></form></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<div class="card-h"><span class="muted"><?= count($list) ?> pengguna</span><a class="btn btn-red" href="?a=baru"><?= icon('plus', 18) ?> Tambah pengguna</a></div>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Terakhir masuk</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><span class="t"><?= e($r['nama']) ?></span><span class="sub"><?= e($r['jabatan']) ?></span></td><td><?= e($r['username']) ?></td><td><?= badge($r['role'], $r['role'] === 'admin' ? 'segera' : 'baru') ?> <?= !empty($r['aktif'] ?? 1) ? '' : badge('nonaktif', 'draft') ?></td><td><?= $r['last_login'] ? e(waktu_lalu($r['last_login'])) : '-' ?></td><td><div class="acts"><a class="btn-ico" href="?id=<?= $r['id'] ?>"><?= icon('edit', 17) ?></a><?php if ($r['id'] != $me): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-ico del" data-confirm="Hapus pengguna ini?"><?= icon('trash', 17) ?></button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; require __DIR__ . '/../includes/admin_footer.php'; ?>
