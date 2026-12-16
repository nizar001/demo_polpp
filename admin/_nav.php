<?php
declare(strict_types=1);
/** Sidebar admin bersama: menu utama, satuan, beranda, dan Pengaturan (profil admin + daftar admin). */
function adm_icon(string $k): string {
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
    ];
    return '<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$k] ?? '') . '</svg>';
}

function adm_topbar(?array $admin = null, string $active = ''): void {
    $admin = $admin ?: (portal_admin_user() ?: ['nama' => 'Admin']);
    $bermasalah = unit_pdo('satpolpp') === null || unit_pdo('damkar') === null;
    $menunggu = 0;
    try { $pp = portal_settings_pdo(); if ($pp) $menunggu = (int)$pp->query("SELECT COUNT(*) FROM portal_akun WHERE role='anggota' AND aktif=0 AND last_login IS NULL")->fetchColumn(); } catch (Throwable $e) {}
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
            'kta'      => ['Kartu biodata', 'admin/kta.php', 'user'],
            'linmas'   => ['Profil Linmas', 'admin/linmas.php', 'shield'],
            'beranda'  => ['Angka dan video beranda', 'admin/beranda.php', 'num'],
            'survei'   => ['Survei kepuasan', 'admin/survei.php', 'star'],
        ],
        'Pengaturan' => [
            'kontak'   => ['Kontak dan media sosial', 'admin/pengaturan.php', 'phone'],
            'setting'  => ['Profil dan daftar admin', 'admin/setting.php', 'user'],
        ],
        'Akses dan keamanan' => [
            'anggota'  => ['Pendaftar anggota', 'admin/anggota.php', 'join'],
            'akun'     => ['Kelola akun admin', 'admin/akun.php', 'shield'],
            'sampah'   => ['Tempat sampah', 'admin/sampah.php', 'trash'],
            'log'      => ['Log aktivitas', 'admin/log.php', 'log'],
            'perbaiki' => ['Cek dan perbaiki', 'admin/perbaiki.php', 'wrench'],
        ],
    ];
    // Tiap peran hanya melihat menu yang boleh dibuka (server juga memeriksa di tiap halaman).
    $grup = [];
    foreach ($semua as $judul => $items) {
        $ok = array_filter($items, static fn($it) => adm_boleh($it[1]));
        if ($ok) $grup[$judul] = $ok;
    }
    ?>
<script>document.body.classList.add('has-side')</script>
<button type="button" class="side-toggle" aria-controls="admSide" aria-expanded="false" onclick="var s=document.getElementById('admSide');var o=s.classList.toggle('open');this.setAttribute('aria-expanded',o)"><span></span><span></span><span></span><b class="sr">Menu</b></button>
<aside class="adm-side" id="admSide" aria-label="Menu admin">
  <a class="side-brand" href="<?= e(purl('admin/')) ?>"><span class="brand-logos"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt=""><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt=""></span><span><b>Majalengka</b><small>Administrator Website</small></span></a>
  <nav class="side-nav">
    <?php foreach ($grup as $judul => $items): ?>
      <p class="side-h"><?= e($judul) ?></p>
      <?php foreach ($items as $k => [$label, $href, $ik]): ?>
        <a href="<?= e(purl($href)) ?>"<?= $k === $active ? ' class="on" aria-current="page"' : '' ?>><?= adm_icon($ik) ?><span><?= e($label) ?></span><?php if ($k === 'anggota' && $menunggu > 0): ?><span class="badge-n"><?= (int)$menunggu ?></span><?php endif; ?><?php if ($k === 'perbaiki' && $bermasalah): ?><i class="nav-badge" title="Ada yang perlu diperbaiki"></i><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a class="side-site" href="<?= e(purl('index.php')) ?>" target="_blank" rel="noopener">Lihat website ↗</a>
    <div class="side-user"><span class="admin-avatar"><?= e(mb_strtoupper(mb_substr((string)$admin['nama'], 0, 1))) ?></span><span><b><?= e($admin['nama']) ?></b><small><?= e(ADM_PERAN[adm_peran()] ?? 'Administrator') ?></small></span><a class="side-out" href="<?= e(purl('admin/logout.php')) ?>" title="Keluar" aria-label="Keluar"><?= adm_icon('out') ?></a></div>
  </div>
</aside>
<?php }
