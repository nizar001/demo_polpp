<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

/* ---------------- Bagan gabungan (dikelola di admin/struktur.php) ---------------- */
require_once __DIR__ . '/portal/bagan.php';
$bagan = bagan_data();

portal_header('Struktur Organisasi', 'profil', ['css' => ['assets/struktur.css', 'assets/bagan.css', 'assets/kta.css']]);
portal_hero('Struktur Organisasi', 'Satu bagan untuk Satuan Polisi Pamong Praja dan Pemadam Kebakaran Kabupaten Majalengka, dari Kepala Satuan sampai seksi dan pos.');
?>
<!-- ============ BAGAN GABUNGAN ============ -->
<section class="sec alt sx-bagan" id="bagan"><div class="wrap">
  <div class="sh"><h2>Bagan Struktur Organisasi</h2><p>Klik kotak pejabat untuk membuka kartu biodata. Geser bagan untuk melihat seluruhnya, atau pakai tombol perbesar dan layar penuh.</p></div>
  <?php bagan_render($bagan); ?>
</div></section>

<?php portal_footer(['js' => ['assets/kta.js', 'assets/bagan.js']]);
