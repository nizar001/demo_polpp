<?php
/** Variabel: $page_title, $active, $page_desc (opsional) */
$nm = setting('nama_singkat', 'Damkar Majalengka');
$menu = ['index' => ['Beranda', 'index.php'], 'profil' => ['Profil', 'profil.php'], 'biodata' => ['Biodata', 'biodata.php'], 'layanan' => ['Layanan', 'layanan.php'],
         'berita' => ['Berita', 'berita.php'], 'galeri' => ['Galeri', 'galeri.php'], 'kontak' => ['Kontak', 'kontak.php']];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(($page_title ?? '') ? $page_title . ' | ' . $nm : $nm . ' - Cepat, Tanggap, Profesional') ?></title>
<meta name="description" content="<?= e($page_desc ?? 'Layanan pemadam kebakaran, penyelamatan, dan evakuasi Kabupaten Majalengka. Siaga 24 jam. Darurat: ' . setting('darurat', '113')) ?>">
<meta name="theme-color" content="#0F1A2E">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=1">
<link rel="stylesheet" href="<?= e(url('assets/css/formal.css')) ?>?v=2">
<link rel="stylesheet" href="<?= e(url('assets/css/official.css')) ?>?v=1">
</head>
<body>
<a class="skip" href="#isi">Lewati ke konten</a>
<div class="topbar"><div class="wrap">
  <div class="tb-l"><span class="pulse"></span><?= e(setting('jam_operasional')) ?></div>
  <div class="tb-r">
    <span>Darurat kebakaran: <a href="tel:<?= e(setting('darurat', '113')) ?>"><b><?= e(setting('darurat', '113')) ?></b></a></span>
    <span>Layanan terpadu: <a href="tel:<?= e(setting('darurat_2', '112')) ?>"><b><?= e(setting('darurat_2', '112')) ?></b></a></span>
    <a class="panel-entry" href="<?= e(portal_home()) ?>">Portal Terpadu</a>
    <a class="panel-entry" href="<?= e(url('admin/index.php')) ?>">Panel Admin</a>
  </div>
</div></div>
<header class="site-head"><div class="wrap">
  <a class="brand" href="<?= e(url('index.php')) ?>">
    <img src="<?= e(logo_url()) ?>" alt="" width="46" height="46">
    <span><b><?= e($nm) ?></b><small>Kabupaten Majalengka, Jawa Barat</small></span>
  </a>
  <button class="burger" aria-label="Buka menu" aria-expanded="false"><span></span></button>
  <nav class="nav" aria-label="Menu utama">
    <?php foreach ($menu as $k => [$lbl, $href]): ?>
      <a href="<?= e(url($href)) ?>" class="<?= ($active ?? '') === $k ? 'on' : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
    <a class="btn btn-navy btn-sm nav-admin" href="<?= e(url('admin/index.php')) ?>">Panel Admin</a>
  </nav>
</div></header>
<main id="isi">
<?php
function page_head(string $t, string $d = '', array $crumb = []): void {
    echo '<section class="page-head"><div class="wrap"><div class="crumb"><a href="' . e(url('index.php')) . '">Beranda</a>';
    foreach ($crumb as $l => $h) echo ' / ' . ($h ? '<a href="' . e(url($h)) . '">' . e($l) . '</a>' : e($l));
    echo ' / ' . e($t) . '</div><h1>' . e($t) . '</h1>' . ($d ? '<p>' . e($d) . '</p>' : '') . '</div></section><div class="tape-thin"></div>';
}
