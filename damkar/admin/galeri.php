<?php
require __DIR__ . '/../includes/bootstrap.php';
const GALERI_KATEGORI = ['SDA/Linmas', 'Gakda', 'Tibumtranmas', 'Damkar'];
require_role('admin', 'operator');
$page_title = 'Galeri'; $active = 'galeri';
if (is_post()) {
    csrf_check();
    if (post('act') === 'ubah') { if (in_array(post('kategori'), GALERI_KATEGORI, true)) { q('UPDATE galeri SET kategori = ? WHERE id = ?', [post('kategori'), (int) post('id')]); flash('Kategori diperbarui.'); } }
    elseif (post('act') === 'hapus') { if ($r = row('SELECT gambar FROM galeri WHERE id = ?', [(int) post('id')])) hapus_file($r['gambar']); q('DELETE FROM galeri WHERE id = ?', [(int) post('id')]); flash('Foto dihapus.'); }
    else {
        $err = null; $g = upload_file('gambar', 'galeri', ['jpg', 'jpeg', 'png', 'webp'], $err);
        if (post('judul') === '') $err = 'Judul wajib diisi.'; elseif (!$g && !$err) $err = 'Pilih foto terlebih dahulu.';
        if ($err) flash($err, 'err'); else { insert('galeri', ['judul' => post('judul'), 'kategori' => in_array(post('kategori'), GALERI_KATEGORI, true) ? post('kategori') : GALERI_KATEGORI[0], 'deskripsi' => nullable(post('deskripsi')), 'gambar' => $g]); flash('Foto ditambahkan.'); }
    }
    redirect('galeri.php');
}
$list = rows('SELECT * FROM galeri ORDER BY created_at DESC, id DESC');
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="grid g-main">
<div><?php if (!$list): ?><div class="empty">Belum ada foto.</div><?php else: ?><div class="grid g3"><?php foreach ($list as $g): ?>
  <div class="card" style="padding:12px;margin:0"><?php if ($g['gambar']): ?><img src="<?= e(upload_url($g['gambar'])) ?>" alt="" style="aspect-ratio:4/3;object-fit:cover;width:100%;border-radius:6px"><?php else: ?><div style="aspect-ratio:4/3;background:var(--navy);border-radius:6px;display:grid;place-items:center;color:var(--lime)"><?= icon('image', 36) ?></div><?php endif; ?>
  <b style="display:block;margin-top:8px"><?= e($g['judul']) ?></b><form method="post" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="act" value="ubah"><input type="hidden" name="id" value="<?= $g['id'] ?>"><select class="in" name="kategori" onchange="this.form.submit()" aria-label="Kategori foto"><?php foreach (array_unique(array_merge(GALERI_KATEGORI, [$g['kategori']])) as $kk): ?><option<?= $kk === $g['kategori'] ? ' selected' : '' ?>><?= e($kk) ?></option><?php endforeach; ?></select></form>
  <form method="post" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $g['id'] ?>"><button class="btn btn-line btn-sm" data-confirm="Hapus foto ini?"><?= icon('trash', 15) ?> Hapus</button></form></div><?php endforeach; ?></div><?php endif; ?></div>
<form class="card" method="post" enctype="multipart/form-data"><h3>Tambah foto</h3><?= csrf_field() ?>
  <div class="fg"><label class="req" for="judul">Judul</label><input class="in" id="judul" name="judul" required></div>
  <div class="fg"><label for="kategori">Kategori</label><select class="in" id="kategori" name="kategori"><?php foreach (GALERI_KATEGORI as $kk): ?><option><?= e($kk) ?></option><?php endforeach; ?></select></div>
  <div class="fg"><label for="deskripsi">Deskripsi</label><input class="in" id="deskripsi" name="deskripsi"></div>
  <div class="fg"><label class="req" for="gambar">Foto</label><input class="in" type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp" required></div>
  <button class="btn btn-red"><?= icon('upload', 18) ?> Unggah</button></form>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
