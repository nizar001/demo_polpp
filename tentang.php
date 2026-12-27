<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
require __DIR__ . '/portal/ppid-data.php';

$h = p_in('h', 'get');
if (!isset(PPID_HAL[$h])) $h = 'logo';
$d = p_data(); $sp = $d['sp']; $dk = $d['dk'];
$teks = static fn(string $k): string => trim((string)($sp['ppid_' . $k] ?? '')) ?: (PPID_BAKU[$k] ?? '');
$paragraf = static function (string $t): void {
    foreach (preg_split('/\R\s*\R/', trim($t)) ?: [] as $p) echo '<p>' . nl2br(e($p)) . '</p>';
};

portal_header(PPID_HAL[$h], 'profil', ['css' => ['assets/baru.css'], 'js' => ['assets/baru.js']]);
$judulHal = ['logo' => 'Logo Satpol PP, Linmas, dan Damkar', 'sejarah' => 'Sejarah Satuan Polisi Pamong Praja'][$h] ?? PPID_HAL[$h];
$daftar = static function (string $t): void {
    echo '<dl class="makna">';
    foreach (p_lines($t) as $baris) { [$a, $b] = array_pad(explode(':', $baris, 2), 2, ''); echo '<div><dt>' . e(trim($a)) . '</dt><dd>' . e(trim($b)) . '</dd></div>'; }
    echo '</dl>';
};
?>
<section class="phero"><div class="wrap">
  <h1><?= e($judulHal) ?></h1>
  <nav class="remah" aria-label="Jejak halaman"><a href="<?= e(purl('index.php')) ?>">Beranda</a> / <span aria-current="page"><?= e(PPID_HAL[$h]) ?></span></nav>
</div></section>
<section class="sec"><div class="wrap profil2">
  <article class="ppid-isi">
    <?php if ($h === 'logo'): ?>
      <?php foreach (['satpolpp' => ['Satpol PP', 'makna_pp'], 'satlinmas' => ['Satlinmas', 'makna_linmas'], 'damkar' => ['Pemadam Kebakaran', 'makna']] as $img => [$nama, $kunci]): ?>
      <section class="lambang-blok">
        <div class="emblem">
        <img src="<?= e(purl('assets/img/logo-' . $img . '.png')) ?>" alt="Lambang <?= e($nama) ?>" width="220" height="220">
        </div>
        <div class="arti">
        <h2><?= e($nama) ?></h2>
        <?php if ($teks($kunci) !== ''): $daftar($teks($kunci)); else: ?>
        <p class="kosong-ppid">Penjelasan resmi lambang ini belum diisi.</p>
        <?php endif; ?>
        </div>
      </section>
      <?php endforeach; ?>
    <?php elseif ($h === 'sejarah'): ?>
      <?php $baris = p_lines($teks('sejarah'));
      // Format "Waktu: peristiwa" jadi daftar bernomor, teks biasa jadi paragraf.
      if ($baris && !array_filter($baris, static fn($x) => !preg_match('/^[^:]{0,30}\d{4}\s*:/', $x))): ?>
        <ol class="riwayat"><?php foreach ($baris as $x): [$a, $b] = explode(':', $x, 2); ?><li><strong><?= e(substr(trim($a), -4)) ?><small><?= e(trim(substr(trim($a), 0, -4))) ?></small></strong><p><?= e(trim($b)) ?></p></li><?php endforeach; ?></ol>
      <?php else: $paragraf($teks('sejarah')); endif; ?>
    <?php elseif ($h === 'tugas'): $tg = $dk['tugas'] ?? ''; ?>
      <?php foreach (['Satpol PP' => p_lines((string)($sp['tupoksi'] ?? '')), 'Pemadam Kebakaran' => is_array($tg) ? $tg : p_lines((string)$tg)] as $nama => $butir): ?>
      <section class="satuan">
        <h2><?= e($nama) ?></h2>
        <?php if ($butir): ?><ol class="tugas-daftar"><?php foreach ($butir as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ol>
        <?php else: ?><p class="kosong-ppid">Tugas dan fungsi resmi <?= e($nama) ?> belum diisi.</p><?php endif; ?>
      </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </article>
  <aside class="profil-sisi">
    <h2>Menu Profil</h2>
    <nav class="menu-nomor" aria-label="Bagian profil">
      <?php foreach (PPID_HAL as $k => $n): ?><a href="<?= e(purl('tentang.php?h=' . $k)) ?>"<?= $k === $h ? ' aria-current="page"' : '' ?>><?= e($n) ?></a><?php endforeach; ?>
    </nav>
    <?php $berita = array_slice(berita_gabungan(5), 0, 5); if ($berita): ?>
    <h2>Berita Terbaru</h2>
    <ul class="berita-sisi"><?php foreach ($berita as $b): ?>
      <li><a href="<?= e($b['url']) ?>"><?php if ($b['img']): ?><img src="<?= e($b['img']) ?>" alt="" width="72" height="56" loading="lazy"><?php endif; ?><span><?= e($b['judul']) ?><time><?= e(p_tgl($b['tgl'])) ?></time></span></a></li>
    <?php endforeach; ?></ul>
    <?php endif; ?>
  </aside>
</div></section>
<?php portal_footer();
