<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
$page_title = 'Pengaturan'; $active = 'pengaturan';
$groups = [
 'Identitas instansi' => ['nama_instansi' => 'Nama instansi (kop surat)', 'nama_singkat' => 'Nama singkat / populer', 'pemda' => 'Baris pemerintah daerah (kop)', 'nama_bidang' => 'Nama bidang / unit (kop, boleh kosong)', 'kota' => 'Kota (untuk tanggal surat)', 'alamat' => 'Alamat kantor', 'telepon' => 'Telepon kantor', 'email' => 'Email', 'wa' => 'Nomor WhatsApp instansi', 'instagram' => 'Instagram (tanpa @)', 'darurat' => 'Nomor darurat utama', 'darurat_2' => 'Nomor darurat terpadu', 'jam_operasional' => 'Jam siaga', 'maps_query' => 'Kata kunci peta Google Maps'],
 'Penomoran surat' => ['kode_unit' => 'Kode unit pada nomor surat', 'format_nomor' => 'Format nomor surat keluar'],
 'Angka di beranda' => ['stat_personel' => 'Jumlah personel', 'stat_armada' => 'Jumlah armada', 'stat_pos' => 'Jumlah pos (cadangan)', 'stat_respon' => 'Target waktu tiba rata-rata (menit)'],
];
$long = ['visi' => 'Visi', 'misi' => 'Misi (satu baris per butir)', 'tugas' => 'Tugas dan fungsi (satu baris per butir)', 'sejarah' => 'Sejarah singkat (pisahkan paragraf dengan baris kosong)', 'dasar_hukum' => 'Dasar hukum'];
if (is_post()) {
    csrf_check();
    if (post('act') === 'klas_add') { if (post('kode') !== '' && post('nama') !== '') { insert('klasifikasi', ['kode' => post('kode'), 'nama' => post('nama')]); flash('Klasifikasi ditambahkan.'); } else flash('Kode dan nama wajib diisi.', 'err'); redirect('pengaturan.php#klas'); }
    if (post('act') === 'klas_del') { q('DELETE FROM klasifikasi WHERE id = ?', [(int) post('id')]); flash('Klasifikasi dihapus.'); redirect('pengaturan.php#klas'); }
    foreach ($groups as $g) foreach ($g as $k => $_) set_setting($k, post($k));
    foreach ($long as $k => $_) set_setting($k, trim($_POST[$k] ?? ''));
    $err = null; if ($lg = upload_file('logo', 'logo', ['png', 'jpg', 'jpeg', 'webp'], $err)) { hapus_file(setting('logo')); set_setting('logo', $lg); }
    if ($err) flash($err, 'err'); else { log_act('pengaturan', 'Memperbarui pengaturan'); flash('Pengaturan disimpan.'); }
    redirect('pengaturan.php');
}
$klas = rows('SELECT * FROM klasifikasi ORDER BY kode');
require __DIR__ . '/../includes/admin_header.php';
?>
<form method="post" enctype="multipart/form-data" style="max-width:980px"><?= csrf_field() ?>
<?php foreach ($groups as $title => $fields): ?><div class="card"><h3><?= e($title) ?></h3><div class="row2"><?php foreach ($fields as $k => $l): ?><div class="fg"><label for="<?= $k ?>"><?= e($l) ?></label><input class="in" id="<?= $k ?>" name="<?= $k ?>" value="<?= e(setting($k)) ?>"><?php if ($k === 'format_nomor'): ?><div class="hint">Gunakan {urut} {kode} {unit} {romawi} {bulan} {tahun}. Contoh hasil: <?= e(format_nomor_keluar(12, today(), null)) ?></div><?php endif; ?></div><?php endforeach; ?></div></div><?php endforeach; ?>
<div class="card"><h3>Logo (kop surat dan website)</h3><div style="display:flex;gap:18px;align-items:center"><img src="<?= e(logo_url()) ?>" alt="Logo saat ini" width="72" height="72"><div class="fg" style="margin:0;flex:1"><input class="in" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"><div class="hint">Gunakan PNG transparan persegi. Kosongkan untuk mempertahankan logo saat ini.</div></div></div></div>
<div class="card"><h3>Profil instansi</h3><?php foreach ($long as $k => $l): ?><div class="fg"><label for="<?= $k ?>"><?= e($l) ?></label><textarea class="in" id="<?= $k ?>" name="<?= $k ?>" style="min-height:<?= $k === 'sejarah' ? 160 : 90 ?>px"><?= e(setting($k)) ?></textarea></div><?php endforeach; ?></div>
<button class="btn btn-red" style="margin-bottom:24px"><?= icon('save', 18) ?> Simpan pengaturan</button>
</form>
<div class="card" id="klas" style="max-width:980px"><h3>Kode klasifikasi surat</h3><p class="muted small">Kode dipakai pada nomor surat keluar dan pengelompokan arsip.</p>
<div class="table-wrap" style="margin-bottom:14px"><table class="tbl"><thead><tr><th style="width:90px">Kode</th><th>Nama</th><th></th></tr></thead><tbody><?php foreach ($klas as $k): ?><tr><td><b><?= e($k['kode']) ?></b></td><td><?= e($k['nama']) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="klas_del"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="btn-ico del" data-confirm="Hapus klasifikasi ini?"><?= icon('trash', 16) ?></button></form></td></tr><?php endforeach; ?></tbody></table></div>
<form method="post" class="toolbar"><?= csrf_field() ?><input type="hidden" name="act" value="klas_add"><div><label class="small muted" for="kode">Kode</label><input class="in" id="kode" name="kode" style="width:100px" required></div><div class="grow"><label class="small muted" for="knama">Nama</label><input class="in" id="knama" name="nama" style="width:100%" required></div><button class="btn btn-navy"><?= icon('plus', 18) ?> Tambah</button></form></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
