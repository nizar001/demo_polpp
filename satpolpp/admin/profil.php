<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator');

if (is_post()) {
    csrf_check();
    try {
        if (post('do') === 'profil') {
            foreach (['pemda', 'instansi_nama', 'singkatan', 'motto', 'kota', 'alamat', 'telp', 'email', 'website', 'wa', 'jam_layanan', 'kop_alamat', 'kop_kontak', 'maps_query', 'visi', 'misi', 'tupoksi', 'sejarah', 'instagram', 'facebook', 'youtube', 'twitter'] as $k) {
                if (isset($_POST[$k])) set_setting($k, trim((string)$_POST[$k]));
            }
            if (post('email') !== '' && !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Format email tidak valid.');
            log_act('Ubah profil instansi'); flash('success', 'Profil instansi disimpan. Untuk surat yang sudah ada, kop bisa diperbarui lewat tombol “Kop” di editor.');
        } elseif (post('do') === 'logo_hapus') {
            $r = row('SELECT * FROM logos WHERE id=?', [(int)post('id')]);
            if ($r && $r['file'] !== 'assets/img/logo.png') { delete_file($r['file']); q('DELETE FROM logos WHERE id=?', [$r['id']]); flash('success', 'Logo dihapus.'); }
            else flash('error', 'Logo bawaan tidak bisa dihapus.');
        } elseif (post('do') === 'logo_tambah') {
            $up = save_upload('file', 'logo', ['png', 'jpg', 'jpeg', 'webp', 'gif'], 2);
            if (!$up) throw new RuntimeException('Pilih berkas logo.');
            insert('logos', ['nama' => post('nama') ?: 'Logo', 'file' => $up['path'], 'created_at' => now()]);
            flash('success', 'Logo ditambahkan ke pustaka. Bisa dipakai lewat tombol + Logo di editor surat.');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect('admin/profil.php');
}
$S = settings(true);
$logos = rows('SELECT * FROM logos ORDER BY id');
$visiDraft = 'Terwujudnya Kabupaten Majalengka yang tertib, tenteram, aman, dan terlindungi melalui penyelenggaraan ketertiban umum serta penegakan peraturan daerah yang profesional, humanis, dan bertanggung jawab.';
$misiDraft = implode("\n", [
    'Meningkatkan penegakan Peraturan Daerah dan Peraturan Kepala Daerah secara tegas, terukur, humanis, serta mengedepankan pembinaan dan kepatuhan masyarakat.',
    'Menyelenggarakan ketertiban umum dan ketenteraman masyarakat melalui langkah pencegahan, pengawasan, pengendalian, serta penanganan gangguan secara terpadu.',
    'Memperkuat pelindungan masyarakat dan meningkatkan kesiapsiagaan aparatur serta partisipasi masyarakat dalam menjaga lingkungan yang tertib dan aman.',
    'Membangun koordinasi dan kerja sama yang efektif dengan perangkat daerah, instansi vertikal, pemerintah desa/kelurahan, serta unsur masyarakat.',
    'Meningkatkan profesionalisme, integritas, disiplin, dan kualitas pelayanan aparatur Satpol PP Kabupaten Majalengka.',
]);
$f = fn(string $k, string $fallback = '') => e($S[$k] ?? $fallback);
admin_header('Profil Instansi', 'profil.php');
page_head('Profil instansi', 'Identitas, kontak, dan profil yang tampil di website serta kop surat.', '<a class="btn btn-ghost" target="_blank" href="' . e(url('profil.php')) . '">' . icon('external', 16) . ' Lihat di website</a>');
?>
<div class="grid g-main">
<form method="post" class="card form"><?= csrf_field() ?><input type="hidden" name="do" value="profil">
  <h3 style="margin-bottom:12px">Identitas &amp; kop surat</h3>
  <div class="grid2"><div class="field"><label class="lbl">Nama pemerintah daerah</label><input class="inp" name="pemda" value="<?= $f('pemda') ?>"></div><div class="field"><label class="lbl">Nama instansi</label><input class="inp" name="instansi_nama" value="<?= $f('instansi_nama') ?>"></div>
    <div class="field"><label class="lbl">Singkatan</label><input class="inp" name="singkatan" value="<?= $f('singkatan') ?>"></div><div class="field"><label class="lbl">Motto</label><input class="inp" name="motto" value="<?= $f('motto') ?>"></div>
    <div class="field"><label class="lbl">Baris alamat pada kop</label><input class="inp" name="kop_alamat" value="<?= $f('kop_alamat') ?>" placeholder="Jl. ... Majalengka 45411"></div><div class="field"><label class="lbl">Baris kontak pada kop</label><input class="inp" name="kop_kontak" value="<?= $f('kop_kontak') ?>" placeholder="Telp. (0233) ... | email ..."></div></div>
  <h3 style="margin:18px 0 12px">Kontak untuk website</h3>
  <div class="grid2"><div class="field span2"><label class="lbl">Alamat kantor</label><input class="inp" name="alamat" value="<?= $f('alamat') ?>"></div>
    <div class="field"><label class="lbl">Kota (untuk tanggal surat)</label><input class="inp" name="kota" value="<?= $f('kota') ?>"></div><div class="field"><label class="lbl">Jam layanan</label><input class="inp" name="jam_layanan" value="<?= $f('jam_layanan') ?>"></div>
    <div class="field"><label class="lbl">Telepon</label><input class="inp" name="telp" value="<?= $f('telp') ?>"></div><div class="field"><label class="lbl">Email</label><input class="inp" name="email" value="<?= $f('email') ?>"></div>
    <div class="field"><label class="lbl">WhatsApp layanan</label><input class="inp" name="wa" value="<?= $f('wa') ?>" placeholder="0812…"></div><div class="field"><label class="lbl">Website resmi</label><input class="inp" name="website" value="<?= $f('website') ?>" placeholder="https://..."></div>
    <div class="field span2"><label class="lbl">Kata kunci lokasi peta <small>(nama kantor / alamat untuk Google Maps)</small></label><input class="inp" name="maps_query" value="<?= $f('maps_query') ?>" placeholder="Kantor Satpol PP Kabupaten Majalengka"></div></div>
  <h3 style="margin:18px 0 12px">Media sosial resmi</h3><div class="grid2"><div class="field"><label class="lbl">Instagram</label><input class="inp" name="instagram" value="<?= $f('instagram') ?>" placeholder="https://instagram.com/..."></div><div class="field"><label class="lbl">Facebook</label><input class="inp" name="facebook" value="<?= $f('facebook') ?>" placeholder="https://facebook.com/..."></div><div class="field"><label class="lbl">YouTube</label><input class="inp" name="youtube" value="<?= $f('youtube') ?>" placeholder="https://youtube.com/@..."></div><div class="field"><label class="lbl">Twitter / X</label><input class="inp" name="twitter" value="<?= $f('twitter') ?>" placeholder="https://x.com/..."></div></div>
  <h3 style="margin:18px 0 12px">Profil</h3>
  <div class="field"><label class="lbl">Visi</label><textarea class="inp" name="visi" rows="3"><?= $f('visi', $visiDraft) ?></textarea><p class="hint">Teks awal merupakan usulan redaksional. Verifikasi dengan visi resmi instansi sebelum dipublikasikan.</p></div>
  <div class="field"><label class="lbl">Misi <small>(satu butir per baris)</small></label><textarea class="inp" name="misi" rows="8"><?= $f('misi', $misiDraft) ?></textarea><p class="hint">Teks awal merupakan usulan redaksional. Silakan sesuaikan dengan dokumen resmi instansi.</p></div>
  <div class="field"><label class="lbl">Tugas pokok &amp; fungsi <small>(satu butir per baris)</small></label><textarea class="inp" name="tupoksi" rows="4"><?= $f('tupoksi') ?></textarea></div>
  <div class="field"><label class="lbl">Sejarah singkat <small>(pisahkan paragraf dengan baris kosong)</small></label><textarea class="inp" name="sejarah" rows="8"><?= $f('sejarah') ?></textarea></div>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('save', 16) ?> Simpan profil</button></div>
</form>
<div class="grid" style="align-content:start">
  <div class="card"><div class="card-h"><h3>Pustaka logo</h3></div><p class="muted" style="margin-top:0">Logo yang tersimpan di sini bisa dipasang pada kop surat lewat tombol <b>+ Logo</b> di editor surat.</p>
    <div class="grid" style="gap:10px"><?php foreach ($logos as $l): ?><div class="logo-tile"><img src="<?= e(url($l['file'])) ?>" alt=""><div style="flex:1"><b><?= e($l['nama']) ?></b><div class="t-sub"><?= $l['file'] === 'assets/img/logo.png' ? 'Bawaan' : 'Unggahan' ?></div></div>
      <?php if ($l['file'] !== 'assets/img/logo.png'): ?><form method="post" data-confirm="Hapus logo ini dari pustaka?" data-cyes="Ya, hapus"><?= csrf_field() ?><input type="hidden" name="do" value="logo_hapus"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="ibtn danger"><?= icon('trash', 15) ?></button></form><?php endif; ?></div><?php endforeach; ?></div>
    <form method="post" enctype="multipart/form-data" class="form" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="do" value="logo_tambah">
      <div class="field"><label class="lbl">Tambah logo baru</label><input class="inp" name="nama" placeholder="Nama logo" style="margin-bottom:8px"><input class="inp" type="file" name="file" accept="image/png,image/jpeg,image/webp,image/gif" required><p class="hint">PNG latar transparan paling bagus. Maks 2 MB.</p></div>
      <button class="btn btn-ghost block"><?= icon('upload', 16) ?> Unggah logo</button></form></div>
  <div class="card"><div class="card-h"><h3>Pratinjau kop</h3></div><div style="background:#fff;color:#000;padding:10px;border-radius:10px;border:1px solid var(--line);font-family:'Times New Roman',serif;zoom:.62"><?= paper_in(kop_html($S)) ?></div></div>
</div></div>
<?php admin_footer();
