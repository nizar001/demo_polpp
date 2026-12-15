<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

$d = p_data(); $sp = $d['sp']; $dk = $d['dk']; $lm = $d['linmas'];
// Jaga agar bagian Tupoksi tetap tampil meskipun pengaturan instansi belum diisi.
if (trim((string)($sp['tupoksi'] ?? '')) === '') {
    $sp['tupoksi'] = "Menegakkan Peraturan Daerah dan Peraturan Kepala Daerah.\nMenyelenggarakan ketertiban umum dan ketenteraman masyarakat.\nMenyelenggarakan pelindungan masyarakat.";
}
if (trim((string)($dk['tugas'] ?? '')) === '') {
    $dk['tugas'] = "Melaksanakan pencegahan dan kesiapsiagaan terhadap bahaya kebakaran.\nMelaksanakan operasi pemadaman dan penanganan kebakaran.\nMelaksanakan penyelamatan, evakuasi, dan penanganan keadaan darurat sesuai kewenangan.";
}

$vmBlok = static function (string $cls, string $judul, string $logo, array $s, string $tugasKey): void {
    $misi = p_lines($s['misi'] ?? ''); $tugasRaw = $s[$tugasKey] ?? ''; $tugas = is_array($tugasRaw) ? $tugasRaw : p_lines((string)$tugasRaw);
    $sej = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim((string)($s['sejarah'] ?? ''))) ?: []), 'strlen'));
    ?>
    <article class="panel <?= $cls ?>" id="<?= $cls === 'sp' ? 'satpolpp' : ($cls === 'dk' ? 'damkar' : 'linmas') ?>">
      <div class="uh"><img src="<?= e(purl($logo)) ?>" alt="" width="60" height="60"><h2 style="margin:0"><?= e($judul) ?></h2></div>
      <?php if (!empty($s['visi'])): ?><h3>Visi</h3><p><?= e($s['visi']) ?></p><?php endif; ?>
      <?php if ($misi): ?><h3>Misi</h3><ol class="prose"><?php foreach ($misi as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ol><?php endif; ?>
      <?php if ($tugas): ?><h3><?= $tugasKey === 'tupoksi' ? 'Tugas Pokok dan Fungsi (Tupoksi)' : 'Tugas dan Fungsi' ?></h3><ul class="prose"><?php foreach ($tugas as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($sej): ?><h3>Sejarah singkat</h3><div class="prose"><?php foreach (array_slice($sej, 0, 3) as $p): ?><p><?= nl2br(e($p)) ?></p><?php endforeach; ?></div><?php endif; ?>
    </article>
    <?php
};

portal_header('Profil', 'profil', ['css' => ['assets/struktur.css'], 'body' => 'page-profile']);
portal_hero('Profil Organisasi', 'Visi, misi, dan tugas pokok Satpol PP, Pemadam Kebakaran, dan Satlinmas Kabupaten Majalengka.');
?>
<section class="sec"><div class="wrap">
  <div class="vm" id="visi">
    <?php $vmBlok('sp', 'Satuan Polisi Pamong Praja', 'assets/img/logo-satpolpp.png', $sp, 'tupoksi'); ?>
    <?php $vmBlok('dk', 'Pemadam Kebakaran', 'assets/img/logo-damkar.png', $dk, 'tugas'); ?>
    <?php $vmBlok('linmas', $lm['nama'], 'assets/img/logo-linmas.png', $lm, 'tugas'); ?>
  </div>
  <div class="sec-nav" style="margin-top:34px" aria-label="Halaman terkait">
    <a class="chip" href="<?= e(purl('struktur.php')) ?>">Lihat struktur organisasi &rarr;</a>
    <a class="chip" href="<?= e(purl('satlinmas.php')) ?>">Selengkapnya tentang Satlinmas &rarr;</a>
  </div>
</div></section>
<?php portal_footer();
