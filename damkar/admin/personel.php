<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin', 'operator');
$page_title = 'Personel dan biodata'; $active = 'personel';
$id = (int) get('id'); $new = get('a') === 'baru';
if (is_post()) {
    csrf_check();
    if (post('act') === 'hapus') { if ($r = row('SELECT foto FROM personel WHERE id = ?', [(int) post('id')])) hapus_file($r['foto']); q('DELETE FROM personel WHERE id = ?', [(int) post('id')]); flash('Data personel dihapus.'); redirect('personel.php'); }
    $old = $id ? row('SELECT * FROM personel WHERE id = ?', [$id]) : null; $err = null;
    $d = ['nip' => nullable(post('nip')), 'nama' => post('nama'), 'jabatan' => post('jabatan'), 'kategori' => in_array(post('kategori'), ['pimpinan', 'struktural', 'regu'], true) ? post('kategori') : 'regu',
        'pangkat' => nullable(post('pangkat')), 'tempat_lahir' => nullable(post('tempat_lahir')), 'tgl_lahir' => nullable(post('tgl_lahir')), 'jk' => in_array(post('jk'), ['L', 'P'], true) ? post('jk') : null,
        'agama' => nullable(post('agama')), 'pendidikan' => nullable(post('pendidikan')), 'alamat' => nullable(post('alamat')), 'telepon' => nullable(post('telepon')), 'email' => nullable(post('email')),
        'tmt' => nullable(post('tmt')), 'sertifikasi' => nullable(post('sertifikasi')), 'bio' => nullable(post('bio')), 'urut' => (int) post('urut', '99'), 'tampil' => post('tampil') ? 1 : 0];
    if ($d['nama'] === '' || $d['jabatan'] === '') $err = 'Nama dan jabatan wajib diisi.';
    if (!$err && ($f = upload_file('foto', 'personel', ['jpg', 'jpeg', 'png', 'webp'], $err))) { if ($old) hapus_file($old['foto']); $d['foto'] = $f; }
    if (!$err) { if ($old) update('personel', $d, 'id = ?', [$id]); else insert('personel', $d); log_act('personel', $d['nama']); flash('Data personel tersimpan.'); redirect('personel.php'); }
    flash($err, 'err');
}
$p = $id ? row('SELECT * FROM personel WHERE id = ?', [$id]) : null;
require __DIR__ . '/../includes/admin_header.php';
if ($new || $p): $v = $p ?: array_fill_keys(['nip', 'nama', 'jabatan', 'pangkat', 'tempat_lahir', 'tgl_lahir', 'agama', 'pendidikan', 'alamat', 'telepon', 'email', 'tmt', 'sertifikasi', 'bio', 'foto'], '') + ['kategori' => 'regu', 'jk' => 'L', 'urut' => 99, 'tampil' => 1]; ?>
<form class="card" method="post" enctype="multipart/form-data" style="max-width:980px"><?= csrf_field() ?>
  <div class="row2"><div class="fg"><label class="req" for="nama">Nama lengkap (dengan gelar)</label><input class="in" id="nama" name="nama" required value="<?= e($v['nama']) ?>"></div><div class="fg"><label for="nip">NIP / NRP</label><input class="in" id="nip" name="nip" value="<?= e($v['nip']) ?>"></div></div>
  <div class="row3"><div class="fg"><label class="req" for="jabatan">Jabatan</label><input class="in" id="jabatan" name="jabatan" required value="<?= e($v['jabatan']) ?>"></div>
  <div class="fg"><label for="kategori">Kelompok</label><select class="in" id="kategori" name="kategori"><?php foreach (['pimpinan' => 'Pimpinan', 'struktural' => 'Struktural', 'regu' => 'Regu jaga'] as $k => $l): ?><option value="<?= $k ?>" <?= $v['kategori'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="fg"><label for="pangkat">Pangkat / golongan</label><input class="in" id="pangkat" name="pangkat" value="<?= e($v['pangkat']) ?>"></div></div>
  <div class="row3"><div class="fg"><label for="tempat_lahir">Tempat lahir</label><input class="in" id="tempat_lahir" name="tempat_lahir" value="<?= e($v['tempat_lahir']) ?>"></div><div class="fg"><label for="tgl_lahir">Tanggal lahir</label><input class="in" type="date" id="tgl_lahir" name="tgl_lahir" value="<?= e($v['tgl_lahir']) ?>"></div>
  <div class="fg"><label for="jk">Jenis kelamin</label><select class="in" id="jk" name="jk"><option value="L" <?= $v['jk'] === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $v['jk'] === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div></div>
  <div class="row3"><div class="fg"><label for="agama">Agama</label><input class="in" id="agama" name="agama" value="<?= e($v['agama']) ?>"></div><div class="fg"><label for="pendidikan">Pendidikan terakhir</label><input class="in" id="pendidikan" name="pendidikan" value="<?= e($v['pendidikan']) ?>"></div><div class="fg"><label for="tmt">Mulai bertugas (TMT)</label><input class="in" type="date" id="tmt" name="tmt" value="<?= e($v['tmt']) ?>"></div></div>
  <div class="fg"><label for="sertifikasi">Sertifikasi / diklat</label><input class="in" id="sertifikasi" name="sertifikasi" value="<?= e($v['sertifikasi']) ?>"></div>
  <div class="row3"><div class="fg"><label for="alamat">Alamat (tidak ditampilkan publik)</label><input class="in" id="alamat" name="alamat" value="<?= e($v['alamat']) ?>"></div><div class="fg"><label for="telepon">Telepon (tidak ditampilkan publik)</label><input class="in" id="telepon" name="telepon" value="<?= e($v['telepon']) ?>"></div><div class="fg"><label for="email">Email (tidak ditampilkan publik)</label><input class="in" id="email" name="email" value="<?= e($v['email']) ?>"></div></div>
  <div class="fg"><label for="bio">Profil singkat</label><textarea class="in" id="bio" name="bio"><?= e($v['bio']) ?></textarea></div>
  <div class="row3"><div class="fg"><label for="foto">Foto</label><input class="in" type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp"></div><div class="fg"><label for="urut">Urutan tampil</label><input class="in" type="number" id="urut" name="urut" value="<?= (int) $v['urut'] ?>"></div>
  <div class="fg"><label>&nbsp;</label><label style="font-weight:600"><input type="checkbox" name="tampil" value="1" <?= $v['tampil'] ? 'checked' : '' ?>> Tampilkan di website</label></div></div>
  <div class="acts"><button class="btn btn-red"><?= icon('save', 18) ?> Simpan</button><a class="btn btn-line" href="personel.php">Batal</a></div>
</form>
<?php else: $list = rows('SELECT id, nip, nama, jabatan, kategori, tampil, foto FROM personel ORDER BY urut, id'); ?>
<div class="card-h"><span class="muted"><?= count($list) ?> personel</span><div class="acts"><a class="btn btn-line" href="export.php?type=personel"><?= icon('excel', 18) ?> Ekspor Excel</a><a class="btn btn-red" href="?a=baru"><?= icon('plus', 18) ?> Tambah personel</a></div></div>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Personel</th><th>Jabatan</th><th>Kelompok</th><th>Web</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><span class="t"><?= e($r['nama']) ?></span><span class="sub"><?= e($r['nip']) ?></span></td><td><?= e($r['jabatan']) ?></td><td><?= e(ucfirst($r['kategori'])) ?></td><td><?= $r['tampil'] ? badge('tampil', 'selesai') : badge('sembunyi', 'draft') ?></td><td><div class="acts"><a class="btn-ico" href="?id=<?= $r['id'] ?>" title="Ubah"><?= icon('edit', 17) ?></a><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-ico del" data-confirm="Hapus data personel ini?"><?= icon('trash', 17) ?></button></form></div></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; require __DIR__ . '/../includes/admin_footer.php'; ?>
