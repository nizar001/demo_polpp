<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
require_once __DIR__ . '/portal/konten.php';

/* Album = kategori galeri yang sudah ada (diisi lewat Admin > Galeri foto). */
$album = [];
foreach (unit_rows('damkar', 'SELECT judul, kategori, gambar, created_at FROM galeri ORDER BY created_at DESC, id DESC') as $g) {
    $src = p_img('damkar', $g['gambar'] ?? '');
    if ($src === '') continue;
    $album[(string)$g['kategori']][] = ['judul' => (string)$g['judul'], 'src' => $src, 'tgl' => (string)($g['created_at'] ?? '')];
}
$kat = p_in('k', 'get');
$buka = $kat !== '' && isset($album[$kat]);
if ($kat !== '' && !$buka) http_response_code(404);

portal_header($buka ? $kat : 'Galeri Foto', 'galeri', ['css' => ['assets/baru.css'], 'js' => ['assets/baru.js']]);
portal_hero($buka ? $kat : 'Galeri Foto', 'Dokumentasi kegiatan lapangan Satpol PP dan Damkar Kabupaten Majalengka.');
?>
<section class="sec"><div class="wrap">
<?php if ($buka): $foto = $album[$kat]; ?>
  <p class="meta"><a href="<?= e(purl('galeri.php')) ?>">Kembali ke semua album</a>. <?= count($foto) ?> foto, diperbarui <?= e(p_tgl($foto[0]['tgl'])) ?>.</p>
  <div class="kisi" data-stagger><?php foreach ($foto as $i => $f): ?>
    <a class="kartu" href="<?= e($f['src']) ?>" data-foto><img src="<?= e($f['src']) ?>" alt="<?= e($f['judul']) ?>" loading="lazy"<?= $i === 0 ? vt('album' . $kat) : '' ?>><b><?= e($f['judul']) ?></b></a>
  <?php endforeach; ?></div>
  <dialog class="lb" id="lb" aria-label="Pratinjau foto"><img alt=""><p></p><form method="dialog"><button>Tutup</button></form></dialog>
<?php elseif (!$album): ?>
  <div class="empty">Belum ada foto di galeri.</div>
<?php else: ?>
  <div class="urut" role="group" aria-label="Urutkan album"><button type="button" data-urut="tgl" aria-pressed="true">Terbaru</button><button type="button" data-urut="nama" aria-pressed="false">Nama A–Z</button></div>
  <div class="kisi" data-stagger data-flip><?php foreach ($album as $nama => $foto): ?>
    <a class="kartu album" href="<?= e(purl('galeri.php?k=' . rawurlencode((string)$nama))) ?>" data-nama="<?= e($nama) ?>" data-tgl="<?= e($foto[0]['tgl']) ?>">
      <img src="<?= e($foto[0]['src']) ?>" alt="" loading="lazy"<?= vt('album' . $nama) ?>><b><?= e($nama) ?></b><small><?= count($foto) ?> foto, <?= e(p_tgl($foto[0]['tgl'])) ?></small></a>
  <?php endforeach; ?></div>
<?php endif; ?>
</div></section>
<?php portal_footer();
