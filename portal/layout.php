<?php
declare(strict_types=1);
require_once __DIR__ . '/akun.php';
require_once __DIR__ . '/fitur.php';
require_once __DIR__ . '/sosmed.php';

function pic(string $n, int $s = 20): string {
    static $p = [
        'shield' => '<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
        'flame'  => '<path d="M12 3c1 3 4 4.5 4 8.5a4 4 0 0 1-8 0c0-1.6.7-2.6 1.6-3.6C10 9 11 7 12 3z"/><path d="M12 21a3 3 0 0 0 3-3c0-1.6-1.4-2.4-3-4-1.6 1.6-3 2.4-3 4a3 3 0 0 0 3 3z"/>',
        'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'msg'    => '<path d="M4 5h16v11H9l-5 4V5z"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'news'   => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'pin'    => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users'  => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 6"/>',
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'img'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M4 18l5-5 4 4 3-3 4 4"/>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'check'  => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'wa'     => '<path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 18.9L4 20z"/>',
        'lock'   => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'play'   => '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
        'pause'  => '<path d="M8.5 5v14M15.5 5v14" stroke-width="2.6"/>',
        'vol'    => '<path d="M4 9.5v5h4l5 4v-13l-5 4z"/><path d="M16.5 9a4 4 0 0 1 0 6M19 6.5a8 8 0 0 1 0 11"/>',
        'mute'   => '<path d="M4 9.5v5h4l5 4v-13l-5 4z"/><path d="M17 9.5l4 5M21 9.5l-4 5"/>',
        'left'   => '<path d="M15 5l-7 7 7 7"/>',
        'right'  => '<path d="M9 5l7 7-7 7"/>',
        'down'   => '<path d="M6 9l6 6 6-6"/>',
        'drop'   => '<path d="M12 3s6 6.2 6 10.5a6 6 0 0 1-12 0C6 9.2 12 3 12 3z"/>',
        'wind'   => '<path d="M3 9h11a3 3 0 1 0-3-3M3 15h15a3 3 0 1 1-3 3M3 12h7"/>',
        'compass'=> '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
        'close'  => '<path d="M6 6l12 12M18 6L6 18"/>',
        'send'   => '<path d="M21 3L10 14M21 3l-7 18-4-7-7-4 18-7z"/>',
        'alert'  => '<path d="M12 4l9 16H3L12 4z"/><path d="M12 10v4M12 17.5v.5"/>',
        'file'   => '<path d="M6 3h8l4 4v14H6V3z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'truck'  => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

/**
 * Kepala halaman + navigasi.
 * $opt['css']  : daftar CSS tambahan (path relatif), mis. ['assets/home.css']
 * $opt['body'] : kelas tambahan untuk <body>
 */
function portal_header(string $title, string $active = 'home', array $opt = []): void {
    $d = p_data();
    $darurat = PORTAL_CALL_CENTER['damkar']['nomor'];
    $menu = [
      'home' => ['label' => 'Beranda', 'href' => 'index.php'],
      'ppid' => ['label' => 'PPID', 'sub' => [
        ['Beranda PPID', 'ppid.php', 'Cari dokumen informasi publik', false],
        ['Informasi publik', 'ppid.php?h=informasi', 'Berkala, setiap saat, serta-merta', false],
        ['Permohonan informasi', 'ppid.php?h=permohonan', 'Cara meminta informasi', false],
        ['Keberatan', 'ppid.php?h=keberatan', 'Bila permohonan tidak dipenuhi', false],
        ['Regulasi', 'ppid.php?h=regulasi', 'Dasar hukum keterbukaan informasi', false],
        ['Tanya jawab', 'ppid.php?h=faq', 'Pertanyaan yang sering diajukan', false]]],
      'profil' => ['label' => 'Profil', 'sub_active' => ['struktur', 'satlinmas'], 'sub' => [
        ['Profil organisasi', 'profil.php', 'Visi, misi, dan tugas tiga satuan', false],
        ['Struktur organisasi', 'struktur.php', 'Bagan gabungan Satpol PP dan Damkar', false],
        ['Satlinmas', 'satlinmas.php', 'Logo, tugas, dan informasi Satlinmas', false],
        ['Logo', 'tentang.php?h=logo', 'Lambang dan maknanya', false],
        ['Sejarah', 'tentang.php?h=sejarah', 'Riwayat instansi', false],
        ['Tugas dan Fungsi', 'tentang.php?h=tugas', 'Satpol PP dan Damkar', false]]],
      'layanan' => ['label' => 'Layanan', 'sub_active' => ['cctv', 'survei'], 'sub' => [
        ['Layanan publik', 'layanan.php', 'Pemadaman, penyelamatan, dan ketertiban', false],
        ['CCTV ATCS', 'cctv.php', 'Pantau lalu lintas Majalengka', false],
        ['Survei kepuasan', 'survei.php', 'Survei Kepuasan Masyarakat (Google Form)', false]]],
      'berita' => ['label' => 'Informasi', 'sub_active' => ['galeri', 'video'], 'sub' => [
        ['Berita', 'berita.php', 'Kabar kegiatan dan pengumuman', false],
        ['Galeri', 'galeri.php', 'Dokumentasi kegiatan lapangan', false],
        ['Publikasi video', 'video.php', 'Video kegiatan dan prosedur', false],
        ['Agenda kegiatan', 'index.php#agenda', 'Kalender kegiatan tiga satuan', false]]],
      'kontak' => ['label' => 'Kontak', 'sub' => [
        ['Kontak instansi', 'kontak.php', 'Alamat, email, dan peta kantor', false],
        ['Hubungi CS Damkar', p_cs_wa('damkar'), 'Chat WhatsApp, siaga 24 jam', true],
        ['Hubungi CS Satpol PP', p_cs_wa('satpolpp'), 'Chat WhatsApp, siaga 24 jam', true]]],
    ];
    $full = $title === '' ? p_nama_gabungan() : $title . ' · ' . p_nama_gabungan();
    $v = '25-ppid';
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($full) ?></title>
<meta name="description" content="Situs resmi Satpol PP, Pemadam Kebakaran, dan Perlindungan Masyarakat Kabupaten Majalengka: informasi resmi dan layanan masyarakat.">
<meta name="theme-color" content="#f5f5f7">
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('assets/portal.css')) ?>?v=<?= $v ?>">
<link rel="stylesheet" href="<?= e(purl('assets/pages.css')) ?>?v=<?= $v ?>">
<?php foreach (($opt['css'] ?? []) as $css): ?><link rel="stylesheet" href="<?= e(purl($css)) ?>?v=<?= $v ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(purl('assets/site-refresh.css')) ?>?v=<?= $v ?>">
<link rel="stylesheet" href="<?= e(purl('assets/chrome.css')) ?>?v=<?= $v ?>">
<link rel="stylesheet" href="<?= e(purl('assets/ax-premium.css')) ?>?v=<?= $v ?>">
<link rel="stylesheet" href="<?= e(purl('assets/fab-premium.css')) ?>?v=<?= $v ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script>try{var A=JSON.parse(localStorage.getItem('ax-majalengka')||'{}');if(A.c)document.documentElement.classList.add('ax-'+A.c)}catch(e){}</script>
<link rel="stylesheet" href="<?= e(purl('assets/vendor/lenis.css')) ?>"><link rel="stylesheet" href="<?= e(purl('assets/motion.css')) ?>?v=1">
<script>document.documentElement.className+=' js';window.__csT=setTimeout(function(){document.documentElement.className+=' cs-show'},2500)</script>
</head>
<body class="page-<?= e(preg_replace('/[^a-z0-9_-]/i', '', $active)) ?> <?= e($opt['body'] ?? '') ?>" data-wx="<?= e(purl('cuaca.php')) ?>">
<a class="skip" href="#isi">Lewati ke konten</a>
<header class="hd" id="gnav">
<div class="hd-bar">
  <a class="hd-brand" href="<?= e(purl('index.php')) ?>" aria-label="Beranda Satpol PP, Damkar, dan Satlinmas Kabupaten Majalengka">
    <span class="hd-logos"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="" width="34" height="34"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="" width="34" height="34"><img src="<?= e(purl('assets/img/logo-satlinmas.png')) ?>" alt="" width="34" height="34"></span>
    <span class="hd-name"><b>Satuan Polisi Pamong Praja &amp; Pemadam Kebakaran</b><small>Kabupaten Majalengka</small></span>
  </a>
  <nav class="hd-nav" id="hdNav" aria-label="Menu utama">
    <?php foreach ($menu as $k => $m): $on = $active === $k || in_array($active, $m['sub_active'] ?? [], true); ?>
      <?php if (empty($m['sub'])): ?>
      <a class="hd-top<?= $on ? ' on' : '' ?>" href="<?= e(purl($m['href'])) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($m['label']) ?></a>
      <?php else: ?>
      <div class="hd-item">
        <button type="button" class="hd-top<?= $on ? ' on' : '' ?>" aria-expanded="false" aria-controls="hdm-<?= e($k) ?>"><?= e($m['label']) ?><?= pic('down', 16) ?></button>
        <div class="hd-menu" id="hdm-<?= e($k) ?>">
          <?php foreach ($m['sub'] as [$l, $h, $ds, $ext]): ?>
          <a href="<?= e($ext ? $h : purl($h)) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><b><?= e($l) ?></b><small><?= e($ds) ?></small></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <div class="hd-r">
    <button type="button" class="wx-chip" id="wxBtn" aria-expanded="false" aria-controls="wxPanel" aria-label="Lihat cuaca" hidden><span class="wx-chip-ic" id="wxChipIc"></span><span id="wxChipT">--°</span></button>
    <button type="button" class="hd-burger" id="hdBurger" aria-expanded="false" aria-controls="hdNav" aria-label="Buka menu"><span></span><span></span></button>
  </div>
</div>
</header>

<div class="wx-panel" id="wxPanel" role="dialog" aria-label="Cuaca Majalengka" hidden>
  <button type="button" class="wx-close" id="wxClose" aria-label="Tutup"><?= pic('close', 18) ?></button>
  <div class="wx-card">
    <div class="wx-top"><b>Hari Ini</b><span id="wxDate"></span></div>
    <div class="wx-hero">
      <div><div class="wx-temp"><span id="wxTemp">--</span><sup>°C</sup></div><div class="wx-desc" id="wxDesc">Memuat…</div></div>
      <div class="wx-ic" id="wxIc"></div>
    </div>
    <div class="wx-loc"><?= pic('pin', 17) ?><span id="wxLoc">Majalengka</span></div>
  </div>
  <div class="wx-stats">
    <div><?= pic('drop', 20) ?><span><small>Kelembapan</small><b id="wxHu">--%</b></span></div>
    <div><?= pic('wind', 20) ?><span><small>Kecepatan</small><b id="wxWs">-- km/jam</b></span></div>
    <div><?= pic('compass', 20) ?><span><small>Arah Angin</small><b id="wxWd">--</b></span></div>
  </div>
  <ul class="wx-list" id="wxList"></ul>
  <div class="wx-src" id="wxSrc"></div>
</div>
<main id="isi">
<?php
}


/* ===== Pohon hierarki anggota: pimpinan -> pejabat -> pelaksana, dikelompokkan per bidang ===== */
function p_tier(array $p): int {
    $j = mb_strtolower((string)($p['jabatan'] ?? ''));
    if (preg_match('/kepala satuan|kepala satpol|kepala dinas|kepala pemadam|kasatpol|komandan satuan/u', $j)) return 0;
    if (preg_match('/sekretaris|kepala bidang|kabid|kepala bagian|kabag/u', $j)) return 1;
    if (preg_match('/kepala seksi|kasi\b|kasubag|kasubbag|kepala sub|komandan regu|danru|komandan peleton|danton|koordinator/u', $j)) return 2;
    return 3;
}
function p_tree(array $people, string $cls, ?callable $attr = null): void {
    if (!$people) { echo '<div class="empty">Belum ada personel yang ditampilkan.</div>'; return; }
    $kartu = static function (array $p, string $k) use ($attr): string {
        $ph = $p['foto'] !== '' ? '<img src="' . e($p['foto']) . '" alt="" loading="lazy" decoding="async">' : '<b>' . e(p_inisial($p['nama'])) . '</b>';
        $in = '<span class="tn-av">' . $ph . '</span><span class="tn-tx"><b>' . e($p['nama']) . '</b><em>' . e($p['jabatan'] !== '' ? $p['jabatan'] : 'Personel') . '</em>'
            . ($p['pangkat'] !== '' ? '<small>' . e($p['pangkat']) . '</small>' : '') . '</span>';
        return $attr ? '<button type="button" class="tn ' . $k . '"' . $attr($p, '') . '>' . $in . '</button>' : '<div class="tn ' . $k . '">' . $in . '</div>';
    };
    $t = [0 => [], 1 => [], 2 => [], 3 => []];
    foreach ($people as $p) $t[p_tier($p)][] = $p;
    echo '<div class="tree ' . e($cls) . '">';
    $ada = false;
    foreach ([0, 1, 2] as $n) {
        if (!$t[$n]) continue;
        echo '<div class="tr-row t' . $n . '">';
        foreach ($t[$n] as $p) echo '<div class="tr-i">' . $kartu($p, 'lv' . $n) . '</div>';
        echo '</div>'; $ada = true;
    }
    if ($t[3]) {
        $g = [];
        foreach ($t[3] as $p) $g[$p['bidang'] !== '' ? $p['bidang'] : 'Anggota'][] = $p;
        echo '<div class="tr-staf' . ($ada ? ' has-up' : '') . '">';
        foreach ($g as $bd => $arr) {
            echo '<section class="tr-grp"><h4>' . e((string)$bd) . '<span>' . count($arr) . ' orang</span></h4><div class="tr-list">';
            foreach ($arr as $p) echo $kartu($p, 'lv3');
            echo '</div></section>';
        }
        echo '</div>';
    }
    echo '</div>';
}

/**
 * Dua tombol besar "Hubungi CS" yang langsung membuka WhatsApp CS Damkar / Satpol PP.
 * Nomor sengaja tidak ditampilkan. Dipakai di Beranda dan halaman Layanan.
 */
function portal_cs_band(): void {
    $wa = '<svg class="ic" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 18.9L4 20z"/><path d="M9.2 8.6c-.4 0-.9.5-.9 1.2 0 2.3 2.6 5 5.2 5.2.7 0 1.2-.5 1.2-.9l-1.6-.9-.8.7c-1-.4-1.9-1.3-2.3-2.3l.7-.8-.9-1.6z" fill="currentColor" stroke-width="1"/></svg>';
    echo '<div class="cs-band" id="hubungi" data-cs>';
    foreach (['damkar' => 'dk', 'satpolpp' => 'sp'] as $u => $k) {
        $c = PORTAL_CALL_CENTER[$u];
        echo '<a class="cs-card ' . $k . '" href="' . e(p_cs_wa($u)) . '" target="_blank" rel="noopener" aria-label="' . e($c['cs'] . ' Majalengka lewat WhatsApp') . '">'
           . '<span class="cs-tx"><small>' . e($c['instansi']) . '</small><b><span class="cs-ln">' . e($c['cs']) . '</span></b><em>Chat WhatsApp, siaga 24 jam</em></span>'
           . '<span class="cs-ic"><i class="cs-ring" aria-hidden="true"></i>' . $wa . '</span></a>';
    }
    echo '</div>';
}

function portal_hero(string $title, string $desc = '', string $eyebrow = ''): void {
    echo '<section class="phero"><div class="wrap">'
        . ($eyebrow !== '' ? '<span class="eyebrow">' . e($eyebrow) . '</span>' : '')
        . '<h1>' . e($title) . '</h1>' . ($desc !== '' ? '<p>' . e($desc) . '</p>' : '') . '</div></section>';
}

function portal_footer(array $opt = []): void {
    $d = p_data();
    $sp = $d['sp']; $dk = $d['dk'];
    $akun = akun_sekarang();
    $v = '25-ppid';
    ?>
</main>
<footer class="foot"><div class="wrap">
  <div class="fgrid">
    <div>
      <div class="fbrand"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="Logo Satpol PP" width="40" height="40"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="Logo Damkar" width="40" height="40"><img src="<?= e(purl('assets/img/logo-satlinmas.png')) ?>" alt="Logo Linmas" width="40" height="40"></div>
      <h4><?= e(p_nama_gabungan()) ?></h4>
      <p>Melindungi, menertibkan, dan melayani masyarakat Majalengka.</p>
    </div>
    <div>
      <h5>Layanan</h5>
      <a href="<?= e(p_cs_wa('damkar')) ?>" target="_blank" rel="noopener">Hubungi CS Damkar</a>
      <a href="<?= e(p_cs_wa('satpolpp')) ?>" target="_blank" rel="noopener">Hubungi CS Satpol PP</a>
      <a href="<?= e(purl('survei.php')) ?>">Survei kepuasan</a>
      <a href="<?= e(purl('cctv.php')) ?>">CCTV ATCS</a>
    </div>
    <div>
      <h5>Informasi</h5>
      <a href="<?= e(purl('profil.php')) ?>">Profil &amp; struktur organisasi</a>
      <a href="<?= e(purl('satlinmas.php')) ?>">Profil Linmas</a>
      <a href="<?= e(purl('layanan.php')) ?>">Layanan publik</a>
      <a href="<?= e(purl('berita.php')) ?>">Berita</a>
      <a href="<?= e(purl('galeri.php')) ?>">Galeri</a>
      <a href="<?= e(purl('video.php')) ?>">Video</a>
      <a href="<?= e(purl('ppid.php')) ?>">PPID</a>
      <a href="<?= e(purl('kontak.php')) ?>">Kontak</a>
    </div>
  </div>
  <div class="fcopy">
    <span>© <?= date('Y') ?> <?= e(p_nama_gabungan()) ?>.</span>
    <span class="fadmin">
    <?php if ($akun): ?>
      <a href="<?= e(purl($akun['role'] === 'admin' ? 'admin/' : 'index.php')) ?>"><?= pic('lock', 15) ?><?= e($akun['role'] === 'admin' ? 'Panel admin' : 'Akun ' . strtok($akun['nama'], ' ')) ?></a>
      <a href="<?= e(purl('keluar.php')) ?>">Keluar</a>
    <?php else: ?>
      <a href="<?= e(purl('masuk.php')) ?>"><?= pic('lock', 15) ?>Masuk admin</a>
    <?php endif; ?>
    </span>
  </div>
</div></footer>
<script src="<?= e(purl('assets/vendor/gsap.min.js')) ?>"></script>
<script src="<?= e(purl('assets/vendor/ScrollTrigger.min.js')) ?>"></script>
<script src="<?= e(purl('assets/vendor/lenis.min.js')) ?>"></script>
<script src="<?= e(purl('assets/vendor/motion.js')) ?>"></script>
<?php require __DIR__ . '/aksesibilitas.php'; ?>
<script src="<?= e(purl('assets/portal.js')) ?>?v=<?= $v ?>" defer></script>
<script src="<?= e(purl('assets/motion.js')) ?>?v=1" defer></script>
<script src="<?= e(purl('assets/chrome.js')) ?>?v=<?= $v ?>" defer></script>
<?php foreach (($opt['js'] ?? []) as $js): ?><script src="<?= e(purl($js)) ?>?v=<?= $v ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
