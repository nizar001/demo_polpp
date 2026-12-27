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
$luar = static function (string $k, string $label): void {
    echo '<p><a class="bt-luar" href="' . e(PPID_SUMBER[$k]) . '" target="_blank" rel="noopener noreferrer">' . e($label) . ' (situs Kemendagri, tab baru)</a></p>';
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
        <h2>Lambang <?= e($nama) ?></h2>
        <img src="<?= e(purl('assets/img/logo-' . $img . '.png')) ?>" alt="Lambang <?= e($nama) ?>" width="220" height="220">
        <?php if ($teks($kunci) !== ''): $daftar($teks($kunci)); else: ?>
        <p class="kosong-ppid">Penjelasan resmi lambang ini belum diisi.</p>
        <?php endif; ?>
        <?php if ($img === 'damkar'): ?><h3>Makna warna</h3><?php $daftar($teks('warna')); endif; ?>
      </section>
      <?php endforeach; ?>
      <?php $luar('logo', 'Lambang Pol PP dan Linmas'); ?>
    <?php elseif ($h === 'sejarah'): ?>
      <?php $baris = p_lines($teks('sejarah'));
      // Format "Waktu: peristiwa" jadi daftar bernomor, teks biasa jadi paragraf.
      if ($baris && !array_filter($baris, static fn($x) => !preg_match('/^[^:]{0,30}\d{4}\s*:/', $x))): ?>
        <ol class="riwayat"><?php foreach ($baris as $x): [$a, $b] = explode(':', $x, 2); ?><li><strong><?= e(trim($a)) ?></strong><p><?= e(trim($b)) ?></p></li><?php endforeach; ?></ol>
      <?php else: $paragraf($teks('sejarah')); endif; ?>
      <?php if (trim((string)($sp['ppid_sejarah'] ?? '')) === ''): $luar('sejarah', 'Diringkas dari Sejarah Satpol PP'); endif; ?>
    <?php elseif ($h === 'tugas'): ?>
      <h3>Satpol PP</h3><ul><?php foreach (p_lines((string)($sp['tupoksi'] ?? '')) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
      <?php if (trim((string)($sp['tupoksi'] ?? '')) === ''): ?><p class="kosong-ppid">Tugas dan fungsi resmi Satpol PP belum diisi.</p><?php endif; ?>
      <h3>Pemadam Kebakaran</h3><?php $tg = $dk['tugas'] ?? ''; $tg = is_array($tg) ? $tg : p_lines((string)$tg); ?>
      <ul><?php foreach ($tg as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
      <?php if (!$tg): ?><p class="kosong-ppid">Tugas dan fungsi resmi Damkar belum diisi.</p><?php endif; ?>
      <?php $luar('tugas', 'Acuan nasional tugas dan fungsi'); ?>
    <?php endif; ?>
  </article>
  <aside class="profil-sisi">
    <h2>Menu Profil</h2>
    <nav class="menu-nomor" aria-label="Bagian profil">
      <?php $no = 0; foreach (PPID_HAL as $k => $n): ?><a href="<?= e(purl('tentang.php?h=' . $k)) ?>"<?= $k === $h ? ' aria-current="page"' : '' ?>><span><?= sprintf('%02d', ++$no) ?></span><?= e($n) ?></a><?php endforeach; ?>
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
