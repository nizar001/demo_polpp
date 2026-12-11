<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin', 'operator');
$page_title = 'Template surat'; $active = 'template';
$id = (int) get('id'); $new = get('a') === 'baru';
if (is_post()) {
    csrf_check();
    if (post('act') === 'hapus') { q('DELETE FROM template_surat WHERE id = ?', [(int) post('id')]); flash('Template dihapus.'); redirect('template.php'); }
    $d = ['nama' => post('nama'), 'kategori' => nullable(post('kategori')), 'perihal' => nullable(post('perihal')), 'isi' => bersihkan_html($_POST['isi'] ?? '')];
    if ($d['nama'] === '' || trim(strip_tags($d['isi'])) === '') { flash('Nama dan isi template wajib diisi.', 'err'); }
    else { if ($id) update('template_surat', $d, 'id = ?', [$id]); else $id = insert('template_surat', $d); log_act('template', $d['nama']); flash('Template tersimpan.'); redirect('template.php'); }
}
$t = $id ? row('SELECT * FROM template_surat WHERE id = ?', [$id]) : null;
require __DIR__ . '/../includes/admin_header.php';
if ($new || $t): $v = $t ?: ['nama' => '', 'kategori' => '', 'perihal' => '', 'isi' => '']; ?>
<form class="card" method="post" style="max-width:980px"><?= csrf_field() ?>
  <div class="row3"><div class="fg"><label class="req" for="nama">Nama template</label><input class="in" id="nama" name="nama" required value="<?= e($v['nama']) ?>"></div>
  <div class="fg"><label for="kategori">Kategori</label><input class="in" id="kategori" name="kategori" value="<?= e($v['kategori']) ?>" placeholder="Undangan, Pemberitahuan..."></div>
  <div class="fg"><label for="perihal">Perihal bawaan</label><input class="in" id="perihal" name="perihal" value="<?= e($v['perihal']) ?>"></div></div>
  <div class="fg"><label class="req" for="isi">Isi template (HTML)</label><textarea class="in" id="isi" name="isi" style="min-height:380px;font-family:monospace;font-size:13px" required><?= e($v['isi']) ?></textarea>
    <div class="hint">Gunakan kolom dalam kurung kurawal ganda, mis. <code>{{nama}}</code>, <code>{{jabatan}}</code>, <code>{{instansi}}</code>, <code>{{alamat}}</code>, <code>{{acara}}</code>, <code>{{hari_tanggal}}</code>, <code>{{waktu}}</code>, <code>{{tempat}}</code>. Kolom tetap: <code>{{nomor}} {{tanggal}} {{kota}} {{sifat}} {{lampiran}} {{perihal}} {{penandatangan}} {{jabatan_ttd}} {{pangkat_ttd}} {{nip_ttd}}</code>. Cara termudah: susun surat di halaman Buat Surat lalu klik "Simpan sebagai template".</div></div>
  <div class="acts"><button class="btn btn-red"><?= icon('save', 18) ?> Simpan</button><a class="btn btn-line" href="template.php">Batal</a></div>
</form>
<?php else: $list = rows('SELECT id, nama, kategori, perihal FROM template_surat ORDER BY kategori, nama'); ?>
<div class="card-h"><p class="muted" style="margin:0">Template dipakai di halaman Buat Surat. Kolom {{...}} diganti otomatis dari data Excel.</p><a class="btn btn-red" href="?a=baru"><?= icon('plus', 18) ?> Template baru</a></div>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Nama</th><th>Kategori</th><th>Perihal bawaan</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td class="t"><?= e($r['nama']) ?></td><td><?= e($r['kategori']) ?></td><td><?= e($r['perihal']) ?></td><td><div class="acts"><a class="btn-ico" href="buat_surat.php" title="Pakai"><?= icon('edit', 17) ?></a><a class="btn-ico" href="?id=<?= $r['id'] ?>" title="Ubah isi"><?= icon('layers', 17) ?></a><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-ico del" data-confirm="Hapus template ini?"><?= icon('trash', 17) ?></button></form></div></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; require __DIR__ . '/../includes/admin_footer.php'; ?>
