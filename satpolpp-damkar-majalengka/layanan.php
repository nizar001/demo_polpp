<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

$layanan = [
  ['r', 'flame', 'Pemadaman kebakaran', 'Penanganan kebakaran bangunan, kendaraan, lingkungan usaha, dan lahan.', ['Chat CS Damkar lewat WhatsApp', 'Kirim alamat, patokan lokasi, dan foto bila ada', 'Ikuti arahan petugas sampai bantuan tiba'], ['Hubungi CS Damkar', 'damkar']],
  ['r', 'shield', 'Penyelamatan dan evakuasi', 'Bantuan penyelamatan pada keadaan darurat, kecelakaan, banjir, dan kondisi yang membutuhkan petugas.', ['Jelaskan kondisi dan lokasi kejadian', 'Pastikan area sekitar tetap aman', 'Ikuti instruksi petugas yang berwenang'], ['Hubungi CS Damkar', 'damkar']],
  ['', 'users', 'Penegakan Perda dan pembinaan', 'Pelaksanaan penegakan peraturan daerah secara humanis serta pembinaan kepada masyarakat.', ['Sampaikan informasi kejadian secara jelas', 'Petugas melakukan verifikasi laporan', 'Tindak lanjut dilakukan sesuai kewenangan'], ['Hubungi CS Satpol PP', 'satpolpp']],
  ['r', 'check', 'Edukasi dan kesiapsiagaan kebakaran', 'Informasi pencegahan kebakaran, kesiapsiagaan lingkungan, dan pengenalan keselamatan dasar.', ['Kenali jalur evakuasi di lingkungan Anda', 'Pastikan akses keluar tidak terhalang', 'Hubungi Damkar untuk informasi kegiatan edukasi'], ['Hubungi CS Damkar', 'damkar']],
];

portal_header('Layanan', 'layanan');
portal_hero('Layanan Publik', 'Informasi layanan Satpol PP dan Damkar Kabupaten Majalengka untuk membantu masyarakat memperoleh penanganan yang tepat.');
?>
<section class="cc-band"><div class="wrap"><?php portal_cs_band(); ?></div></section>
<section class="sec service-page"><div class="wrap">
  <div class="service-intro"><h2>Layanan yang tersedia</h2><p>Pilih layanan sesuai kebutuhan. Untuk keadaan darurat, chat CS lewat WhatsApp agar petugas segera menerima informasi.</p></div>
  <div class="svcs"><?php foreach ($layanan as [$c, $ic, $t, $ds, $st, $cta]): ?>
    <article class="svc <?= $c ?>"><span class="bi"><?= pic($ic, 26) ?></span><h3><?= e($t) ?></h3><p><?= e($ds) ?></p>
      <ul><?php foreach ($st as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
      <p class="svc-action"><a class="btn btn-ghost btn-sm" href="<?= e(p_cs_wa($cta[1])) ?>" target="_blank" rel="noopener"><?= e($cta[0]) ?></a></p></article>
  <?php endforeach; ?></div>
</div></section>
<?php portal_footer();
