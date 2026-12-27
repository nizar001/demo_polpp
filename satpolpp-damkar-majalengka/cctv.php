<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

$titik = array_map(static function (array $c): array {
    $c['aktif'] = trim((string)$c['stream']) !== '';
    return $c;
}, require __DIR__ . '/portal/cctv_data.php');
$kec = array_values(array_unique(array_column($titik, 'kec'))); sort($kec);
$nAktif = count(array_filter($titik, static fn($c) => $c['aktif']));

portal_header('CCTV ATCS', 'cctv', ['body' => 'page-cctv']);
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<link rel="stylesheet" href="<?= e(purl('assets/cctv.css')) ?>?v=2">
<section class="cv" aria-label="Peta CCTV ATCS Kabupaten Majalengka">
  <aside class="cv-side" id="cvSide">
    <header class="cv-sh"><h1><?= pic('img', 18) ?>CCTV ATCS Kabupaten Majalengka</h1>
      <button type="button" class="cv-fold" id="cvFold" aria-label="Sembunyikan daftar"><?= pic('left', 18) ?></button></header>
    <div class="cv-ctl">
      <label class="sr" for="cvKec">Kecamatan</label>
      <select id="cvKec"><option value="">Semua kecamatan</option><?php foreach ($kec as $k): ?><option><?= e($k) ?></option><?php endforeach; ?></select>
      <label class="cv-q"><?= pic('search', 16) ?><span class="sr">Cari</span><input id="cvQ" type="search" placeholder="Cari nama jalan atau simpang"></label>
      <div class="cv-tabs" role="tablist">
        <button type="button" data-f="" class="on">Semua (<?= count($titik) ?>)</button>
        <button type="button" data-f="1">Aktif (<?= $nAktif ?>)</button>
        <button type="button" data-f="0">Belum aktif (<?= count($titik) - $nAktif ?>)</button>
      </div>
    </div>
    <ul class="cv-list" id="cvList"></ul>
    <footer class="cv-sf" id="cvCount"></footer>
  </aside>
  <div class="cv-map" id="cvMap"></div>
  <a class="cv-back" id="cvBack" href="<?= e(purl('index.php')) ?>"><?= pic('left', 18) ?><span>Kembali</span></a>
  <div class="cv-leg">
    <b>Legenda</b>
    <span><i class="dot on"></i>CCTV aktif</span><span><i class="dot"></i>Belum terhubung</span>
    <div class="cv-style"><button type="button" data-s="peta" class="on">Peta</button><button type="button" data-s="satelit">Satelit</button></div>
  </div>
</section>
<dialog class="cv-dlg" id="cvDlg">
  <header><div><b id="cvT"></b><small id="cvK"></small></div><button type="button" id="cvX" aria-label="Tutup"><?= pic('close', 18) ?></button></header>
  <div class="cv-view" id="cvView"></div>
</dialog>
<script type="application/json" id="cvData"><?= json_encode($titik, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<?php portal_footer(['js' => ['assets/cctv.js']]);
