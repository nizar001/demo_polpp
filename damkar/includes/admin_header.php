<?php
/** Variabel: $page_title, $active, $body_class (opsional), $extra_head (opsional), $own_head (true bila halaman membuat judulnya sendiri) */
require_login();
$u = current_user();
$portalAdmin = !empty($_SESSION['portal_admin']);
$badge_masuk = $portalAdmin ? 0 : (int) val("SELECT COUNT(*) FROM surat_masuk WHERE status = 'baru'");
try { $badge_tunggu = has_role('admin') ? (int) val('SELECT COUNT(*) FROM users WHERE menunggu = 1') : 0; } catch (Throwable $e) { $badge_tunggu = 0; }
$badge_lap = (int) val("SELECT COUNT(*) FROM laporan WHERE status = 'baru'");
$tabmap = [
    'dasbor' => 'hitung', 'terima' => 'terima', 'buat_surat' => 'buat',
    'agenda' => 'agenda', 'arsip' => 'arsip',
    'statistik' => 'lain', 'surat_masuk' => 'lain', 'surat_keluar' => 'lain',
    'template' => 'lain', 'laporan' => 'lain', 'berita' => 'lain', 'galeri' => 'lain',
    'personel' => 'lain', 'pos' => 'lain', 'pengaturan' => 'lain',
    'users' => 'lain', 'log' => 'lain', 'akun' => 'lain'
];
$tab = $tabmap[$active ?? ''] ?? 'lain';
function nav_tab(string $key, string $href, string $label, ?int $count = null): string {
    global $tab;
    return '<a class="tab' . ($tab === $key ? ' on' : '') . '" href="' . e(url('admin/' . $href)) . '"' . ($tab === $key ? ' aria-current="page"' : '') . '>' . e($label) . ($count ? '<span class="count">' . $count . '</span>' : '') . '</a>';
}
function menu_link(string $href, string $ico, string $label, ?int $count = null, bool $abs = false, bool $blank = false, string $desc = ''): string {
    global $active;
    $h = $abs ? $href : url('admin/' . $href);
    $current = !$abs && in_array($active ?? '', [
        'surat_masuk' => 'surat_masuk', 'surat_keluar' => 'surat_keluar', 'template' => 'template',
        'statistik' => 'statistik', 'laporan' => 'laporan', 'berita' => 'berita', 'galeri' => 'galeri',
        'personel' => 'personel', 'pos' => 'pos', 'pengaturan' => 'pengaturan', 'users' => 'users',
        'log' => 'log', 'akun' => 'akun'
    ], true);
    $classes = 'menu-item' . ($current ? ' is-current' : '');
    $aria = $current ? ' aria-current="page"' : '';
    $detail = $desc !== '' ? '<small class="menu-desc">' . e($desc) . '</small>' : '';
    $counter = $count ? '<span class="count">' . $count . '</span>' : '';
    return '<a class="' . $classes . '" href="' . e($h) . '"' . $aria . ($blank ? ' target="_blank" rel="noopener"' : '') . '>'
        . icon($ico, 18) . '<span class="menu-copy"><b>' . e($label) . '</b>' . $detail . '</span>' . $counter . '</a>';
}
$canEdit = has_role('admin', 'operator');
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? 'Admin') ?> | Admin <?= e(setting('nama_singkat')) ?></title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>?v=3">
<link rel="stylesheet" href="<?= e(url('assets/css/workspace.css')) ?>?v=5">
<link rel="stylesheet" href="<?= e(url('assets/css/official-admin.css')) ?>?v=1">
<?= $extra_head ?? '' ?>
</head>
<body class="admin ws <?= e($body_class ?? '') ?>">
<div class="topstrip no-print"></div>
<header class="wsnav no-print"><div class="wsnav-in">
  <a class="wsbrand" href="<?= e(url('admin/')) ?>"><img src="<?= e(logo_url()) ?>" alt="" width="36" height="36"><span><b><?= e(setting('nama_singkat')) ?></b><small><?= $portalAdmin ? 'Pusat pengelolaan website' : 'Sistem persuratan' ?></small></span></a>
  <nav class="tabs" aria-label="Menu utama">
    <?php if ($portalAdmin): ?>
      <a class="tab" href="<?= e(portal_home() . 'admin/') ?>">Dashboard utama</a>
      <?php foreach ([['berita','berita.php','Berita'],['galeri','galeri.php','Galeri'],['personel','personel.php','Personel'],['laporan','laporan.php','Laporan warga'],['pengaturan','pengaturan.php','Pengaturan']] as [$key,$file,$label]): ?>
        <a class="tab<?= ($active ?? '') === $key ? ' on' : '' ?>" href="<?= e(url('admin/' . $file)) ?>"<?= ($active ?? '') === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="tab" href="<?= e(portal_home() . 'admin/logout.php') ?>">Keluar</a>
    <?php else: ?>
      <?= nav_tab('hitung', 'index.php', 'Penghitungan') ?>
      <?php if ($canEdit): ?><?= nav_tab('terima', 'surat_masuk_form.php', 'Terima surat', $badge_masuk) ?>
      <?= nav_tab('buat', 'buat_surat.php', 'Buat surat') ?><?php endif; ?>
      <?= nav_tab('agenda', 'agenda.php', 'Buku agenda') ?>
      <?= nav_tab('arsip', 'arsip.php', 'Arsip') ?>
      <details class="more">
        <summary class="tab<?= $tab === 'lain' ? ' on' : '' ?>">Lainnya <?= icon('chevron', 14) ?></summary>
        <div class="menu" aria-label="Menu pengelolaan lainnya">
          <div class="menu-intro"><b>Pusat Pengelolaan</b><span>Akses cepat untuk administrasi persuratan dan website</span></div>
          <div class="mg">Persuratan dan rekap</div>
          <?= menu_link('surat_masuk.php', 'inbox', 'Daftar surat masuk', $badge_masuk, false, false, 'Cari, periksa, dan tindak lanjuti surat diterima') ?>
          <?= menu_link('surat_keluar.php', 'send', 'Daftar surat keluar', null, false, false, 'Pantau surat yang sudah dibuat dan diterbitkan') ?>
          <?php if ($canEdit): ?><?= menu_link('template.php', 'layers', 'Template surat', null, false, false, 'Kelola format surat yang sering digunakan') ?><?php endif; ?>
          <?= menu_link('statistik.php', 'chart', 'Rekap dan penghitungan', null, false, false, 'Lihat statistik bulanan, tahunan, dan cetak rekap') ?>
          <div class="mg">Layanan dan komunikasi</div>
          <?= menu_link('laporan.php', 'bell', 'Laporan dan pesan warga', $badge_lap, false, false, 'Tinjau aduan dan pesan yang masuk') ?>
          <?php if ($canEdit): ?><div class="mg">Pengelolaan website</div>
          <?= menu_link('berita.php', 'news', 'Berita dan informasi', null, false, false, 'Perbarui informasi kegiatan dan pengumuman') ?>
          <?= menu_link('galeri.php', 'image', 'Galeri kegiatan', null, false, false, 'Kelola dokumentasi foto kegiatan') ?>
          <?= menu_link('personel.php', 'users', 'Personel dan biodata', null, false, false, 'Perbarui data personel dan profil') ?>
          <?php endif; ?>
          <?php if (has_role('admin')): ?><div class="mg">Administrasi sistem</div>
          <?= menu_link('pengaturan.php', 'settings', 'Pengaturan website', null, false, false, 'Identitas instansi, informasi layanan, dan konfigurasi') ?>
          <?= menu_link('users.php', 'lock', 'Pengguna dan akses', $badge_tunggu ?: null, false, false, 'Kelola akun serta tingkat kewenangan') ?>
          <?= menu_link('log.php', 'clock', 'Log aktivitas', null, false, false, 'Telusuri riwayat perubahan dalam sistem') ?><?php endif; ?>
          <div class="mg">Akun dan tampilan publik</div>
          <?= menu_link(portal_home(), 'home', 'Beranda Satpol PP · Damkar · Aslinmas', null, true, true, 'Buka halaman awal portal terpadu') ?>
          <?= menu_link('akun.php', 'user', 'Akun saya', null, false, false, 'Periksa informasi akun administrator') ?>
          <?php if (!auto_login_aktif()): ?><?= menu_link('logout.php', 'logout', 'Keluar dari sistem', null, false, false, 'Akhiri sesi pengelolaan') ?><?php endif; ?>
        </div>
      </details>
    <?php endif; ?>
  </nav>
  <a class="ws-site-link" href="<?= e(portal_home()) ?>" target="_blank" rel="noopener" aria-label="Buka website utama pada tab baru"><?= icon('home', 17) ?><span>Website Utama</span></a>
  <div class="wsuser"><div class="av"><?= e(inisial($u['nama'])) ?></div><div><b><?= e($u['nama']) ?></b><small><?= e(ucfirst($u['role'])) ?></small></div></div>
</div></header>
<main class="wsmain">
<?php if ($f = flash()): ?><div class="alert <?= e($f['t']) ?>" role="status"><?= icon($f['t'] === 'ok' ? 'check' : 'alert', 20) ?><?= e($f['m']) ?></div><?php endif; ?>
<?php if (empty($own_head) && !empty($page_title)): ?><div class="pagehead"><h1><?= e($page_title) ?></h1></div><?php endif; ?>
