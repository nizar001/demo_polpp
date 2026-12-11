<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_nav.php';
require_once __DIR__ . '/../portal/fitur.php';
$d = p_data();
$spLokal = !$d['sp_ok'] && portal_local_pdo() !== null;
$spNews   = unit_val('satpolpp', 'SELECT COUNT(*) FROM berita WHERE publish=1');
$dkNews   = unit_val('damkar', "SELECT COUNT(*) FROM berita WHERE status='terbit'");
$dkBaru   = unit_val('damkar', "SELECT COUNT(*) FROM laporan WHERE status='baru'");
$dkGaleri = unit_val('damkar', 'SELECT COUNT(*) FROM galeri');
$agendaMendatang = 0;
foreach (p_fitur_rows("SELECT COUNT(*) AS n FROM portal_agenda WHERE tanggal >= ?", [date('Y-m-d')]) as $r) $agendaMendatang = (int)$r['n'];
$flash = $_SESSION['portal_admin_flash'] ?? null;
unset($_SESSION['portal_admin_flash']);
$masalah = (!$d['sp_ok'] ? 1 : 0) + (!$d['dk_ok'] ? 1 : 0);
$hour = (int)date('G');
$sapa = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

/* Ikon garis sederhana (SVG) supaya tombol mudah dikenali. */
$ic = [
  'news'  => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
  'photo' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M4 18l5-5 4 4 3-3 4 4"/>',
  'inbox' => '<path d="M4 13l2-8h12l2 8v6H4v-6z"/><path d="M4 13h5l1 2h4l1-2h5"/>',
  'cal'   => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
  'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 6"/>',
  'org'   => '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
  'shield'=> '<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
  'pin'   => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
  'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
  'star'  => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/>',
  'key'   => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
  'build' => '<path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6M9 11h.01M15 11h.01"/>',
];
$svg = static fn(string $k): string => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($GLOBALS['ic'][$k] ?? '') . '</svg>';

/* Tugas harian: bahasa sehari-hari, satu klik langsung ke halaman yang tepat. */
$tugas = [
  ['Tulis berita Satpol PP', 'Buat atau ubah berita dari ruang redaksi portal.', 'admin/berita.php?unit=satpolpp', 'news', 'berita pengumuman artikel tulis satpol', $d['sp_ok'], $spNews . ' tayang'],
  ['Tulis berita Damkar', 'Buat atau ubah berita dari ruang redaksi portal.', 'admin/berita.php?unit=damkar', 'news', 'berita pengumuman artikel tulis damkar pemadam', $d['dk_ok'], $dkNews . ' tayang'],
  ['Tambah foto galeri', 'Unggah foto dokumentasi kegiatan.', 'damkar/admin/galeri.php', 'photo', 'foto galeri gambar dokumentasi unggah', $d['dk_ok'], $dkGaleri . ' foto'],
  ['Laporan kejadian Damkar', 'Lihat laporan kebakaran dan darurat.', 'damkar/admin/laporan.php', 'inbox', 'laporan kejadian kebakaran darurat damkar', $d['dk_ok'], $dkBaru > 0 ? $dkBaru . ' baru' : 'tidak ada yang baru'],
  ['Atur agenda kegiatan', 'Tambah jadwal yang tampil di kalender Beranda.', 'admin/agenda.php', 'cal', 'agenda kalender jadwal kegiatan acara', $d['sp_ok'] || $spLokal, $agendaMendatang . ' akan datang'],
];
/* Data & tampilan: dikelompokkan per satuan. */
$grup = [
  ['Satpol PP', 'sp', 'assets/img/logo-satpolpp.png', $d['sp_ok'], [
    ['Data personel', 'admin/personel.php?unit=satpolpp', 'users', 'Tambah, ubah foto, nama lengkap, jabatan, dan biodata anggota.', 'personel pegawai anggota nama foto edit tambah'],
    ['Struktur organisasi', 'admin/struktur.php', 'org', 'Bagan gabungan: atur letak, nama, dan jabatan tiap kotak.', 'struktur organisasi bagan jabatan'],
    ['Profil dan kontak', 'admin/pengaturan.php?unit=satpolpp', 'build', 'Ubah profil, alamat, telepon, email, dan WhatsApp.', 'profil visi misi kontak telepon email alamat'],
  ]],
  ['Pemadam Kebakaran', 'dk', 'assets/img/logo-damkar.png', $d['dk_ok'], [
    ['Data personel', 'admin/personel.php?unit=damkar', 'users', 'Tambah, ubah foto, nama lengkap, jabatan, dan biodata anggota.', 'personel pegawai anggota nama foto edit tambah damkar'],
    ['Struktur organisasi', 'admin/struktur.php', 'org', 'Bagan gabungan bersama Satpol PP: atur letak, nama, dan jabatan.', 'struktur organisasi bagan jabatan damkar'],
    ['Profil dan kontak', 'admin/pengaturan.php?unit=damkar', 'gear', 'Ubah alamat, telepon, email, WhatsApp, dan profil Damkar.', 'pengaturan identitas kontak statistik damkar'],
  ]],
];
$panduan = [
  ['Mau mengganti nomor telepon, email, atau alamat yang tampil di website?', 'Buka Pengaturan Terpadu, lalu pilih tab Satpol PP atau Pemadam Kebakaran. Nomor telepon, WhatsApp, email, alamat, dan jam layanan bisa diganti langsung dari sana.'],
  ['Bagaimana mengganti tautan media sosial resmi?', 'Buka Pengaturan Terpadu → Media Sosial. Ubah tautan Instagram, Facebook, YouTube, atau X lalu tekan Simpan pengaturan.'],
  ['Foto saya gagal diunggah. Kenapa?', 'Buka Cek & Perbaiki. Biasanya folder penyimpanan belum bisa ditulis. Gunakan foto JPG/PNG maksimal 3 MB, lalu pastikan folder unggahan dapat ditulis.'],
  ['Berita sudah disimpan tetapi belum muncul di website.', 'Pastikan statusnya “Terbit” (Damkar) atau “Tayang” (Satpol PP), lalu muat ulang halaman Beranda.'],
  ['Bagaimana menghapus atau menyembunyikan berita?', 'Buka menu berita satuan terkait. Ubah statusnya menjadi draf untuk menyembunyikan, atau tekan hapus untuk membuang permanen.'],
  ['Saya lupa kata sandi admin.', 'Admin lain bisa mengubahnya di Akun administrator. Akun terkunci 5 menit setelah 5 kali salah, tunggu lalu coba lagi.'],
];
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title>Pengelolaan Website · Majalengka</title>
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
</head><body class="portal-admin">
<?php adm_topbar($admin, 'dasbor'); ?>
<main class="admin-main">
  <section class="admin-welcome dash-hello">
    <div>
      <span class="eyebrow">Pengelolaan website</span>
      <h1><?= e($sapa) ?>, <?= e(explode(' ', trim((string)$admin['nama']))[0]) ?>.</h1>
      <p>Mau mengubah apa hari ini? Ketik kata kunci seperti “berita”, “foto”, atau “personel”, atau pilih tugas di bawah.</p>
      <label class="dash-search" for="cari"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/></svg><input id="cari" type="search" placeholder="Cari menu, contoh: berita, foto, agenda" autocomplete="off"><span class="dash-search-hint">Tekan / untuk mencari</span></label>
    </div>
    <a class="visit-site" href="<?= e(purl('index.php')) ?>" target="_blank" rel="noopener">Lihat website <span aria-hidden="true">↗</span></a>
  </section>

  <?php if ($flash): ?><div class="admin-alert <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= e($flash['message'] ?? '') ?></div><?php endif; ?>

  <?php if ($masalah): ?>
  <a class="health-banner" href="<?= e(purl('admin/perbaiki.php')) ?>">
    <span class="health-mark" aria-hidden="true">!</span>
    <span><b><?= $masalah === 2 ? 'Dua database belum tersambung' : ($d['sp_ok'] ? 'Database Damkar belum tersambung' : 'Database Satpol PP belum tersambung') ?>.</b><small>Menu yang bergantung padanya belum bisa dipakai. Tekan di sini untuk melihat sebabnya dan memperbaikinya, biasanya hanya satu klik.</small></span>
    <span class="health-cta">Perbaiki sekarang <span aria-hidden="true">→</span></span>
  </a>
  <?php endif; ?>

  <div class="section-heading"><div><h2>Tugas yang paling sering dilakukan</h2></div><p id="hasil-cari" role="status" aria-live="polite"></p></div>
  <section class="task-grid" id="tugas">
    <?php foreach ($tugas as [$label, $desc, $href, $icon, $kw, $ok, $badge]): ?>
      <a class="task-card<?= $ok ? '' : ' off' ?>" href="<?= e(purl($ok ? $href : 'admin/perbaiki.php')) ?>" data-kw="<?= e(mb_strtolower($label . ' ' . $kw)) ?>">
        <span class="task-ico"><?= $svg($icon) ?></span>
        <span class="task-txt"><b><?= e($label) ?></b><small><?= $ok ? e($desc) : 'Belum bisa dipakai. Tekan untuk memperbaiki.' ?></small></span>
        <?php if ($ok): ?><span class="task-badge"><?= e($badge) ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </section>

  <div class="section-heading"><div><h2>Data dan tampilan website</h2></div><p>Dikelompokkan per satuan. Semua perubahan langsung tampil di website.</p></div>
  <section class="unit-management" id="grup">
    <?php foreach ($grup as [$nama, $kelas, $logo, $ok, $links]): ?>
      <article class="unit-admin-card <?= e($kelas) ?>">
        <header class="unit-admin-head"><img src="<?= e(purl($logo)) ?>" alt=""><div><h3><?= e($nama) ?></h3>
          <p class="unit-state <?= $ok ? 'on' : 'off' ?>"><span class="status-dot <?= $ok ? 'on' : 'off' ?>"></span><?= $ok ? 'Siap dipakai' : 'Belum tersambung' ?></p></div></header>
        <div class="unit-admin-links">
          <?php foreach ($links as [$label, $href, $icon, $desc, $kw]): ?>
            <a href="<?= e(purl($ok ? $href : 'admin/perbaiki.php')) ?>" class="manage-link" data-kw="<?= e(mb_strtolower($label . ' ' . $kw)) ?>"><span class="manage-icon"><?= $svg($icon) ?></span><span><b><?= e($label) ?></b><small><?= e($desc) ?></small></span><i aria-hidden="true">→</i></a>
          <?php endforeach; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
  <div class="section-heading"><div><h2>Pengaturan bersama</h2></div><p>Kontrol situs yang dipakai oleh kedua unit.</p></div>
  <section class="unit-management shared-management">
    <article class="unit-admin-card pt">
      <header class="unit-admin-head"><img src="<?= e(purl('assets/img/favicon.png')) ?>" alt=""><div><h3>Portal Terpadu</h3><p class="unit-state on"><span class="status-dot on"></span>Pengaturan bersama</p></div></header>
      <div class="unit-admin-links">
        <a href="<?= e(purl('admin/pengaturan.php?unit=sosmed')) ?>" class="manage-link" data-kw="media sosial instagram facebook youtube twitter x tautan"><span class="manage-icon"><?= $svg('gear') ?></span><span><b>Media sosial resmi</b><small>Ganti tautan Instagram, Facebook, YouTube, dan X.</small></span><i aria-hidden="true">→</i></a>
        <a href="<?= e(purl('admin/survei.php')) ?>" class="manage-link" data-kw="survei kepuasan penilaian saran"><span class="manage-icon"><?= $svg('star') ?></span><span><b>Survei kepuasan</b><small>Lihat penilaian dari pengunjung website.</small></span><i aria-hidden="true">→</i></a>
        <a href="<?= e(purl('admin/beranda.php')) ?>" class="manage-link" data-kw="angka jumlah personel satpol damkar satlinmas video sambutan beranda"><span class="manage-icon"><?= $svg('build') ?></span><span><b>Angka dan video beranda</b><small>Ubah jumlah personel Satpol PP, Damkar, Satlinmas, dan video sambutan.</small></span><i aria-hidden="true">→</i></a>
        <a href="<?= e(purl('admin/setting.php')) ?>" class="manage-link" data-kw="setting pengaturan profil admin daftar siapa masuk"><span class="manage-icon"><?= $svg('gear') ?></span><span><b>Profil dan daftar admin</b><small>Ubah profil Anda dan lihat siapa saja yang menjadi admin.</small></span><i aria-hidden="true">→</i></a>
        <a href="<?= e(purl('admin/akun.php')) ?>" class="manage-link" data-kw="akun administrator kata sandi password pengguna"><span class="manage-icon"><?= $svg('key') ?></span><span><b>Akun administrator</b><small>Tambah admin, ganti kata sandi, dan nonaktifkan akun.</small></span><i aria-hidden="true">→</i></a>
      </div>
    </article>
  </section>
  <p class="no-result" id="kosong" hidden>Tidak ada menu yang cocok. Coba kata lain, misalnya “berita”, “foto”, “personel”, atau “agenda”.</p>

  <div class="section-heading"><div><h2>Pertanyaan yang sering muncul</h2></div><p>Klik pertanyaan untuk melihat jawabannya.</p></div>
  <section class="faq">
    <?php foreach ($panduan as [$q, $a]): ?>
      <details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
    <?php endforeach; ?>
  </section>

  <footer class="admin-footer">© <?= date('Y') ?> Pemerintah Kabupaten Majalengka · Panel Pengelolaan Website Terpadu</footer>
</main>
<script>
(function(){
  var q=document.getElementById('cari'),out=document.getElementById('hasil-cari'),kosong=document.getElementById('kosong');
  var items=[].slice.call(document.querySelectorAll('[data-kw]'));
  var allCards=[].slice.call(document.querySelectorAll('.unit-admin-card')); 
  function saring(){
    var t=q.value.trim().toLowerCase(),n=0;
    items.forEach(function(el){var ok=!t||el.getAttribute('data-kw').indexOf(t)>-1;el.hidden=!ok;if(ok)n++;});
    allCards.forEach(function(c){c.hidden=!c.querySelector('[data-kw]:not([hidden])');});
    var tg=document.getElementById('tugas');tg.hidden=!tg.querySelector('[data-kw]:not([hidden])');
    var shared=document.querySelector('.shared-management');if(shared)shared.hidden=!shared.querySelector('.unit-admin-card:not([hidden])');
    out.textContent=t?(n+' menu cocok'):'';
    kosong.hidden=!t||n>0;
  }
  q.addEventListener('input',saring);
  document.addEventListener('keydown',function(e){
    if(e.key==='/'&&document.activeElement!==q&&!/input|textarea/i.test(document.activeElement.tagName)){e.preventDefault();q.focus();}
    if(e.key==='Escape'&&document.activeElement===q){q.value='';saring();q.blur();}
  });
})();
</script>
</body></html>
