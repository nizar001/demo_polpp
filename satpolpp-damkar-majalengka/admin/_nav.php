<?php
declare(strict_types=1);
/** Sidebar admin bersama: menu utama, satuan, beranda, dan Pengaturan (profil admin + daftar admin). */
function adm_icon(string $k, int $w = 19): string {
    static $p = [
        'home'  => '<path d="M4 11l8-7 8 7v9H4z"/><path d="M10 20v-6h4v6"/>',
        'news'  => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'cal'   => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'org'   => '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 6"/>',
        'num'   => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'star'  => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/>',
        'wrench'=> '<path d="M14.5 6.5a4 4 0 0 0-5 5L4 17l3 3 5.5-5.5a4 4 0 0 0 5-5l-2.5 2.5-2-.5-.5-2z"/>',
        'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
        'user'  => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
        'shield'=> '<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'photo' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M4 18l5-5 4 4 3-3 4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/>',
        'log'   => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
        'pos'   => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'join'  => '<circle cx="10" cy="8" r="3.2"/><path d="M4 20a6 6 0 0 1 12 0M18 8v6M15 11h6"/>',
        'out'   => '<path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/>',
        'sun'   => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/>',
        'moon'  => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
        'bell'  => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
        'chev'  => '<path d="M15 5l-7 7 7 7"/>',
        'search'=> '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/>',
        'ext'   => '<path d="M7 17L17 7M9 7h8v8"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="' . $w . '" height="' . $w . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$k] ?? '') . '</svg>';
}


/** Judul dan keterangan header per halaman. Halaman bisa menimpa lewat $GLOBALS['adm_top'] = ['judul' => , 'sub' => ]. */
function adm_top_meta(string $active, string $label): array {
    $o = $GLOBALS['adm_top'] ?? [];
    return [
        'judul' => (string)($o['judul'] ?? ($label !== '' ? $label : 'Administrator Website')),
        'sub'   => (string)($o['sub'] ?? 'Panel pengelolaan website terpadu Satpol PP, Damkar, dan Satlinmas Majalengka.'),
    ];
}

function adm_topbar(?array $admin = null, string $active = ''): void {
    /* sengaja tanpa defer: kartu tujuan harus ditandai sebelum halaman digambar */
    echo '<script src="' . e(purl('admin/assets/gerak.js')) . '?v=1"></script>';
    $admin = $admin ?: (portal_admin_user() ?: ['nama' => 'Admin']);
    $bermasalah = unit_pdo('satpolpp') === null || unit_pdo('damkar') === null;
    $menunggu = 0;
    try { $pp = portal_settings_pdo(); if ($pp) $menunggu = (int)$pp->query("SELECT COUNT(*) FROM portal_akun WHERE role='anggota' AND aktif=0 AND last_login IS NULL")->fetchColumn(); } catch (Throwable $e) {}
    $loginTunggu = 0;   // login admin yang menunggu persetujuan (hanya Super Admin yang melihat)
    if (function_exists('adm_minta_jumlah') && adm_boleh('persetujuan.php')) $loginTunggu = adm_minta_jumlah();
    $semua = [
        'Utama' => [
            'dasbor'   => ['Dasbor', 'admin/', 'home'],
            'berita'   => ['Ruang redaksi', 'admin/berita.php', 'news'],
            'agenda'   => ['Agenda kegiatan', 'admin/agenda.php', 'cal'],
            'galeri'   => ['Galeri foto', 'admin/galeri.php', 'photo'],
        ],
        'Satuan' => [
            'struktur' => ['Struktur organisasi', 'admin/struktur.php', 'org'],
            'personel' => ['Data personel', 'admin/personel.php?unit=satpolpp', 'users'],
            'pos'      => ['Pos pemadam', 'admin/pos.php', 'pos'],
            'kartu'    => ['Data kartu biodata', 'admin/kartu.php', 'user'],
            'kta'      => ['Tampilan kartu', 'admin/kta.php', 'photo'],
            'linmas'   => ['Profil Linmas', 'admin/linmas.php', 'shield'],
            'beranda'  => ['Angka dan video beranda', 'admin/beranda.php', 'num'],
            'survei'   => ['Survei kepuasan', 'admin/survei.php', 'star'],
            'konten'   => ['Sosmed, video, profil', 'admin/konten.php', 'news'],
            'ppid'     => ['Dokumen PPID', 'admin/ppid.php', 'log'],
        ],
        'Pengaturan' => [
            'kontak'   => ['Kontak dan media sosial', 'admin/pengaturan.php', 'phone'],
            'setting'  => ['Profil dan daftar admin', 'admin/setting.php', 'user'],
        ],
        'Akses dan keamanan' => [
            'anggota'  => ['Pendaftar anggota', 'admin/anggota.php', 'join'],
            'verifikasi' => ['Lupa sandi dan verifikasi', 'admin/verifikasi.php', 'shield'],
            'captcha'  => ['reCAPTCHA', 'admin/captcha.php', 'shield'],
            'akun'     => ['Kelola akun admin', 'admin/akun.php', 'shield'],
            'persetujuan' => ['Persetujuan login', 'admin/persetujuan.php', 'users'],
            'sampah'   => ['Tempat sampah', 'admin/sampah.php', 'trash'],
            'log'      => ['Log aktivitas', 'admin/log.php', 'log'],
            'perbaiki' => ['Cek dan perbaiki', 'admin/perbaiki.php', 'wrench'],
        ],
    ];
    // Tiap peran hanya melihat menu yang boleh dibuka (server juga memeriksa di tiap halaman).
    $grup = []; $labelAktif = '';
    foreach ($semua as $judul => $items) {
        $ok = array_filter($items, static fn($it) => adm_boleh($it[1]));
        if ($ok) $grup[$judul] = $ok;
        if (isset($items[$active])) $labelAktif = $items[$active][0];
    }
    $meta = adm_top_meta($active, $labelAktif);
    $nama = (string)$admin['nama'];
    $inisial = mb_strtoupper(mb_substr($nama, 0, 1));
    $peran = ADM_PERAN[adm_peran()] ?? 'Administrator';
    $notif = [];
    if ($loginTunggu > 0) $notif[] = [$loginTunggu . ' login admin menunggu persetujuan', 'admin/persetujuan.php', 'shield'];
    if ($menunggu > 0) $notif[] = [$menunggu . ' pendaftar anggota menunggu persetujuan', 'admin/anggota.php', 'join'];
    if ($bermasalah) $notif[] = ['Ada database yang belum tersambung', 'admin/perbaiki.php', 'wrench'];
    $aktif5 = [];
    try { $lp = portal_settings_pdo(); if ($lp) $aktif5 = $lp->query('SELECT waktu, nama, aksi FROM portal_log ORDER BY id DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
    $logoS = purl('assets/img/logo-satpolpp.png'); $logoD = purl('assets/img/logo-damkar.png');
    ?>
<script>(function(){var d=document.documentElement,t='light';try{t=localStorage.getItem('adm-theme')||'light';if(sessionStorage.getItem('adm-intro')==='1')d.classList.add('intro-run')}catch(e){}d.setAttribute('data-theme',t==='dark'?'dark':'light');d.classList.add('has-side','js','side-mini')})()</script>
<div class="adm-intro" id="admIntro" aria-hidden="true"><img src="<?= e($logoS) ?>" alt=""><img src="<?= e($logoD) ?>" alt=""></div>
<div class="adm-scrim" id="admScrim"></div>
<aside class="adm-side" id="admSide" aria-label="Menu admin">
  <div class="side-head">
    <a class="side-brand" href="<?= e(purl('admin/')) ?>"><span class="brand-logos"><img src="<?= e($logoS) ?>" alt=""><img src="<?= e($logoD) ?>" alt=""></span><span class="side-brand-t"><b>Majalengka</b><small>Administrator Website</small></span></a>
  </div>
  <nav class="side-nav">
    <?php foreach ($grup as $judul => $items): ?>
      <p class="side-h"><?= e($judul) ?></p>
      <?php foreach ($items as $k => [$label, $href, $ik]): ?>
        <a href="<?= e(purl($href)) ?>" data-tip="<?= e($label) ?>"<?= $k === $active ? ' class="on" aria-current="page"' : '' ?>><?= adm_icon($ik) ?><span class="t"><?= e($label) ?></span><?php if ($k === 'anggota' && $menunggu > 0): ?><span class="badge-n"><?= (int)$menunggu ?></span><?php endif; ?><?php if ($k === 'persetujuan' && $loginTunggu > 0): ?><span class="badge-n"><?= (int)$loginTunggu ?></span><?php endif; ?><?php if ($k === 'perbaiki' && $bermasalah): ?><i class="nav-badge" title="Ada yang perlu diperbaiki"></i><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <div class="side-user"><span class="admin-avatar"><?= e($inisial) ?></span><span class="side-user-t"><b><?= e($nama) ?></b><small><?= e($peran) ?></small></span><a class="side-out" href="<?= e(purl('admin/logout.php')) ?>" title="Keluar" aria-label="Keluar"><?= adm_icon('out') ?></a></div>
  </div>
</aside>
<header class="adm-top" id="admTop">
  <button type="button" class="side-toggle" id="admBurger" aria-controls="admSide" aria-expanded="false" aria-label="Buka menu"><span></span><span></span><span></span></button>
  <div class="top-title"><h2><?= e($meta['judul']) ?></h2><p><?= e($meta['sub']) ?></p></div>
  <button type="button" class="top-search" id="admCmdk" aria-haspopup="dialog" aria-label="Cari menu dan aksi (Ctrl+K)"><?= adm_icon('search', 16) ?><span>Cari menu atau aksi</span><kbd>Ctrl K</kbd></button>
  <div class="top-act">
    <button type="button" class="theme-sw" id="admTheme" role="switch" aria-checked="false" aria-label="Mode gelap" title="Ganti mode siang atau malam"><span class="ts-i ts-sun"><?= adm_icon('sun', 16) ?></span><span class="ts-i ts-moon"><?= adm_icon('moon', 16) ?></span><i class="ts-knob"></i></button>
    <div class="bell-wrap">
      <button type="button" class="icon-btn" id="admBell" aria-haspopup="true" aria-expanded="false" aria-label="Pemberitahuan<?= $notif ? ', ' . count($notif) . ' baru' : '' ?>"><?= adm_icon('bell', 18) ?><?php if ($notif): ?><i class="bell-dot"></i><?php endif; ?></button>
      <div class="bell-pop" id="admBellPop" hidden>
        <p class="bp-h">Pemberitahuan</p>
        <?php if (!$notif): ?><p class="bp-none">Tidak ada yang perlu ditangani.</p><?php endif; ?>
        <?php foreach ($notif as [$tx, $hr, $ik]): ?><a href="<?= e(purl($hr)) ?>"><?= adm_icon($ik, 17) ?><span><?= e($tx) ?></span></a><?php endforeach; ?>
        <?php if ($aktif5): ?><p class="bp-h bp-h2">Aktivitas terbaru</p>
        <?php foreach ($aktif5 as $r): $g = str_contains((string)$r['aksi'], 'gagal'); ?><a class="bp-log<?= $g ? ' gagal' : '' ?>" href="<?= e(purl('admin/log.php')) ?>"><i></i><span><b><?= e((string)$r['nama']) ?></b> · <?= e((string)$r['aksi']) ?><small><?= e((string)$r['waktu']) ?></small></span></a><?php endforeach; ?>
        <a class="bp-all" href="<?= e(purl('admin/log.php')) ?>">Lihat semua log</a><?php endif; ?>
      </div>
    </div>
    <a class="site-chip" href="<?= e(purl('index.php')) ?>" target="_blank" rel="noopener"><span>Lihat website</span><?= adm_icon('ext', 15) ?></a>
  </div>
</header>
<script src="<?= e(purl('admin/assets/shell.js')) ?>?v=7" defer></script>
<?php }
