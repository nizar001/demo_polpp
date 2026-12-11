<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
http_response_code(410);
portal_header('Layanan tidak tersedia', 'layanan');
portal_hero('Layanan tidak tersedia', 'Pengajuan surat online tidak lagi menjadi bagian dari layanan publik portal ini. Untuk kebutuhan administrasi, silakan hubungi kantor terkait melalui halaman Kontak.');
?>
<section class="sec"><div class="wrap" style="text-align:center"><a class="btn btn-navy" href="<?= e(purl('kontak.php')) ?>">Lihat kontak instansi</a></div></section>
<?php portal_footer();
