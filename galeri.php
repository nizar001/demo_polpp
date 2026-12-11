<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

$kat = p_in('k', 'get');
$tetap = ['SDA/Linmas', 'Gakda', 'Tibumtranmas', 'Damkar'];
$ada = array_column(unit_rows('damkar', 'SELECT DISTINCT kategori FROM galeri ORDER BY kategori'), 'kategori');
$cats = array_merge($tetap, array_values(array_diff($ada, $tetap)));
$list = $kat !== ''
    ? unit_rows('damkar', 'SELECT judul, kategori, gambar FROM galeri WHERE kategori = ? ORDER BY created_at DESC, id DESC', [$kat])
    : unit_rows('damkar', 'SELECT judul, kategori, gambar FROM galeri ORDER BY created_at DESC, id DESC');

portal_header('Galeri', 'galeri');
portal_hero('Galeri Kegiatan', 'Dokumentasi apel, simulasi, penyuluhan, dan operasi lapangan Satpol PP dan Damkar Kabupaten Majalengka.', 'Dokumentasi');
?>
<section class="sec"><div class="wrap">
  <?php if ($cats): ?><div class="sec-nav"><a class="chip <?= $kat === '' ? 'on' : '' ?>" href="<?= e(purl('galeri.php')) ?>">Semua</a><?php foreach ($cats as $c): ?><a class="chip <?= $kat === $c ? 'on' : '' ?>" href="<?= e(purl('galeri.php?k=' . rawurlencode((string)$c))) ?>"><?= e($c) ?></a><?php endforeach; ?></div><?php endif; ?>
  <?php
  $tampil = array_values(array_filter($list, static fn($g) => p_img('damkar', $g['gambar'] ?? '') !== ''));
  if (!$tampil): ?><div class="empty">Belum ada foto di galeri.</div>
  <?php else: ?><div class="gal"><?php foreach ($tampil as $g): $src = p_img('damkar', $g['gambar']); ?>
    <figure><a href="<?= e($src) ?>" target="_blank" rel="noopener"><img src="<?= e($src) ?>" alt="<?= e($g['judul']) ?>" loading="lazy"></a><figcaption><b><?= e($g['judul']) ?></b><span><?= e($g['kategori']) ?></span></figcaption></figure>
  <?php endforeach; ?></div><?php endif; ?>
</div></section>
<?php portal_footer();
