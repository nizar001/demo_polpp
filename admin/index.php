<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_nav.php';
require_once __DIR__ . '/../portal/fitur.php';
require_once __DIR__ . '/../portal/libur.php';
$d = p_data();
$spLokal = !$d['sp_ok'] && portal_local_pdo() !== null;
$spNews   = unit_val('satpolpp', 'SELECT COUNT(*) FROM berita WHERE publish=1');
$dkNews   = unit_val('damkar', "SELECT COUNT(*) FROM berita WHERE status='terbit'");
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
/* ---- Data grafik: aktivitas admin 14 hari (dari log), dibanding minggu lalu. ---- */
$hariS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$hariP = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$perHari = ['semua' => [], 'login' => [], 'ubah' => []];
$logTerbaru = []; $komposisi = []; $perJam = array_fill(0, 24, 0); $n30 = 0;
if ($lp = adm_tabel()) {
    try {
        $st = $lp->prepare('SELECT waktu, aksi FROM portal_log WHERE waktu >= ? ORDER BY id DESC LIMIT 20000');
        $st->execute([date('Y-m-d', strtotime('-13 days')) . ' 00:00:00']);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $tg = substr((string)$r['waktu'], 0, 10); $aksi = (string)$r['aksi'];
            $perHari['semua'][$tg] = ($perHari['semua'][$tg] ?? 0) + 1;
            $jenis = $aksi === 'masuk' ? 'login' : (str_starts_with($aksi, 'masuk') ? null : 'ubah');
            if ($jenis) $perHari[$jenis][$tg] = ($perHari[$jenis][$tg] ?? 0) + 1;
        }
        $s30 = $lp->prepare('SELECT waktu, aksi FROM portal_log WHERE waktu >= ? ORDER BY id DESC LIMIT 20000');
        $s30->execute([date('Y-m-d', strtotime('-29 days')) . ' 00:00:00']);
        foreach ($s30->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $n30++; $a = (string)$r['aksi'];
            $kat = str_contains($a, 'gagal') ? 'Login gagal' : ($a === 'masuk' ? 'Login berhasil' : (preg_match('/^(berita|agenda|galeri|struktur|personel|pos|kartu|linmas|beranda|survei)/', $a, $mm) ? ucfirst($mm[1]) : 'Lainnya'));
            $komposisi[$kat] = ($komposisi[$kat] ?? 0) + 1;
            $perJam[(int)substr((string)$r['waktu'], 11, 2)]++;
        }
        arsort($komposisi);
        $logTerbaru = $lp->query('SELECT waktu, nama, aksi, detail FROM portal_log ORDER BY id DESC LIMIT 6')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
}
$setGrafik = [];
foreach ($perHari as $k => $m) {
    $o = ['label' => [], 'full' => [], 'now' => [], 'prev' => []];
    for ($i = 6; $i >= 0; $i--) {
        $t = strtotime("-$i days"); $w = (int)date('w', $t);
        $o['label'][] = $hariS[$w]; $o['full'][] = $hariP[$w] . ', ' . date('j', $t) . ' ' . mb_substr(BULAN_ID[(int)date('n', $t)], 0, 3);
        $o['now'][] = (int)($m[date('Y-m-d', $t)] ?? 0);
        $o['prev'][] = (int)($m[date('Y-m-d', strtotime('-7 days', $t))] ?? 0);
    }
    $setGrafik[$k] = $o;
}
$mini = []; for ($i = 13; $i >= 0; $i--) $mini[] = (int)($perHari['semua'][date('Y-m-d', strtotime("-$i days"))] ?? 0);
$miniTotal = array_sum($mini); $miniMax = max(1, ...$mini);
/* ---- Agenda terdekat + hari libur/peringatan 45 hari ke depan ---- */
$mendatang = [];
foreach (p_fitur_rows('SELECT tanggal,jam,judul,unit FROM portal_agenda WHERE tanggal >= ? ORDER BY tanggal, jam, id LIMIT 5', [date('Y-m-d')]) as $a) $mendatang[] = ['t' => $a['tanggal'], 'n' => $a['judul'], 'k' => 'agenda', 'x' => $a['jam']];
$batas = date('Y-m-d', strtotime('+45 days'));
foreach ([date('Y-m'), date('Y-m', strtotime('first day of +1 month')), date('Y-m', strtotime('first day of +2 month'))] as $ym) {
    foreach (libur_bulan($ym) as $h) if ($h['t'] >= date('Y-m-d') && $h['t'] <= $batas) $mendatang[] = ['t' => $h['t'], 'n' => $h['n'], 'k' => $h['k'], 'x' => ''];
}
usort($mendatang, static fn($a, $b) => strcmp($a['t'] . ($a['k'] === 'agenda' ? '0' : '1'), $b['t'] . ($b['k'] === 'agenda' ? '0' : '1')));
$mendatang = array_slice($mendatang, 0, 6);
$menunggu = 0;
try { if ($pp = portal_settings_pdo()) $menunggu = (int)$pp->query("SELECT COUNT(*) FROM portal_akun WHERE role='anggota' AND aktif=0 AND last_login IS NULL")->fetchColumn(); } catch (Throwable $e) {}
$namaDepan = explode(' ', trim((string)$admin['nama']))[0];
$GLOBALS['adm_top'] = ['judul' => $sapa . ', ' . $namaDepan . ' 👋', 'sub' => 'Pantau isi website dan kegiatan admin dalam satu layar.'];

$tugas = [
  ['Tulis berita Satpol PP', 'Buat atau ubah berita dari ruang redaksi portal.', 'admin/berita.php?unit=satpolpp', 'news', 'berita pengumuman artikel tulis satpol', $d['sp_ok'], $spNews . ' tayang'],
  ['Tulis berita Damkar', 'Buat atau ubah berita dari ruang redaksi portal.', 'admin/berita.php?unit=damkar', 'news', 'berita pengumuman artikel tulis damkar pemadam', $d['dk_ok'], $dkNews . ' tayang'],
  ['Tambah foto galeri', 'Unggah foto dokumentasi kegiatan.', 'admin/galeri.php', 'photo', 'foto galeri gambar dokumentasi unggah', $d['dk_ok'], $dkGaleri . ' foto'],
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
<html lang="id" data-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#f4f5f7">
<title>Dasbor · Administrator Majalengka</title>
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=9">
</head><body class="portal-admin">
<?php adm_topbar($admin, 'dasbor'); ?>
<main class="admin-main dash">
  <?php if ($flash): ?><div class="admin-alert <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= e($flash['message'] ?? '') ?></div><?php endif; ?>

  <?php if ($masalah): ?>
  <a class="health-banner" href="<?= e(purl('admin/perbaiki.php')) ?>" data-rise>
    <span class="health-mark" aria-hidden="true">!</span>
    <span><b><?= $masalah === 2 ? 'Dua database belum tersambung' : ($d['sp_ok'] ? 'Database Damkar belum tersambung' : 'Database Satpol PP belum tersambung') ?>.</b><small>Menu yang bergantung padanya belum bisa dipakai. Tekan di sini untuk melihat sebabnya dan memperbaikinya, biasanya hanya satu klik.</small></span>
    <span class="health-cta">Perbaiki sekarang <span aria-hidden="true">→</span></span>
  </a>
  <?php endif; ?>

  <div class="db-grid">
    <section class="db-card db-hero" data-rise style="--i:0" aria-label="Berita tayang">
      <span class="hero-tag">Berita tayang</span>
      <b class="hero-num" data-count="<?= (int)($spNews + $dkNews) ?>">0</b>
      <p>Satpol PP <?= (int)$spNews ?> · Damkar <?= (int)$dkNews ?></p>
      <div class="hero-act"><a class="pill solid" href="<?= e(purl('admin/berita.php?unit=satpolpp')) ?>">Tulis berita</a><a class="pill glass" href="<?= e(purl('admin/agenda.php')) ?>">Agenda</a></div>
    </section>

    <section class="db-card db-stats" data-rise style="--i:1" aria-label="Ringkasan">
      <header><h3>Ringkasan website</h3><a class="db-link" href="<?= e(purl('admin/perbaiki.php')) ?>">Cek sistem</a></header>
      <div class="stat-row">
        <div class="stat"><span class="stat-k"><?= $svg('photo') ?>Foto galeri</span><b data-count="<?= (int)$dkGaleri ?>">0</b><i class="chip <?= $d['dk_ok'] ? 'ok' : 'bad' ?>"><?= $d['dk_ok'] ? 'Damkar siap' : 'Damkar putus' ?></i></div>
        <div class="stat"><span class="stat-k"><?= $svg('cal') ?>Agenda mendatang</span><b data-count="<?= (int)$agendaMendatang ?>">0</b><i class="chip <?= $agendaMendatang ? 'ok' : 'mute' ?>"><?= $agendaMendatang ? 'Tampil di kalender' : 'Belum ada' ?></i></div>
        <div class="stat"><span class="stat-k"><?= $svg('users') ?>Pendaftar menunggu</span><b data-count="<?= (int)$menunggu ?>">0</b><i class="chip <?= $menunggu ? 'warn' : 'mute' ?>"><?= $menunggu ? 'Perlu disetujui' : 'Tidak ada' ?></i></div>
      </div>
    </section>

    <section class="db-card db-score" data-rise style="--i:2" aria-label="Aktivitas 14 hari">
      <header><h3>Aktivitas 14 hari</h3><b class="score-num" data-count="<?= (int)$miniTotal ?>">0</b></header>
      <div class="mini-bars" role="img" aria-label="Grafik batang aktivitas 14 hari terakhir, total <?= (int)$miniTotal ?>">
        <?php foreach ($mini as $i => $v): ?><span class="mb<?= $i >= 7 ? ' recent' : '' ?>" style="--i:<?= $i ?>"><i style="height:<?= $v ? max(10, (int)round($v / $miniMax * 100)) : 4 ?>%"></i></span><?php endforeach; ?>
      </div>
      <p class="mini-leg"><span class="dot a"></span>Minggu ini <span class="dot b"></span>Minggu lalu</p>
    </section>

    <section class="db-card db-chart" data-rise style="--i:3" data-sets="<?= e(json_encode($setGrafik, JSON_UNESCAPED_UNICODE)) ?>" aria-label="Grafik aktivitas 7 hari">
      <header>
        <div><h3>Aktivitas Admin 7 Hari</h3><p><b class="dc-total">0</b> aktivitas tercatat <span class="dc-delta same"></span></p></div>
        <div class="seg" role="group" aria-label="Jenis aktivitas"><button type="button" data-set="semua" aria-pressed="true">Semua</button><button type="button" data-set="ubah" aria-pressed="false">Perubahan</button><button type="button" data-set="login" aria-pressed="false">Login</button></div>
      </header>
      <div class="dc-wrap"><div class="dc-axis" aria-hidden="true"></div><div class="dc-plot"></div><div class="dc-tip" hidden></div></div>
      <p class="dc-note"><i class="dot a"></i>Minggu ini <i class="dot ghost"></i>Minggu lalu pada hari yang sama. Aktivitas dihitung dari log aktivitas admin.</p>
    </section>

    <section class="db-card db-assist" data-rise style="--i:4" aria-label="Pencarian cepat">
      <div class="sphere" aria-hidden="true"></div>
      <h3>Mau mengubah apa hari ini?</h3>
      <div class="chips-q"><a href="<?= e(purl('admin/berita.php?unit=satpolpp')) ?>">Tulis berita</a><a href="<?= e(purl('admin/galeri.php')) ?>">Tambah foto</a><a href="<?= e(purl('admin/agenda.php')) ?>">Atur agenda</a></div>
      <label class="dash-search" for="cari"><?= adm_icon('search', 18) ?><input id="cari" type="search" placeholder="Cari menu, contoh: berita" autocomplete="off"><kbd>/</kbd></label>
    </section>

    <section class="db-card db-table" data-rise style="--i:5" aria-label="Aktivitas terbaru">
      <header><h3>Aktivitas terbaru</h3><?php if (adm_boleh('log.php')): ?><a class="db-link" href="<?= e(purl('admin/log.php')) ?>">Lihat semua</a><?php endif; ?></header>
      <?php if (!$logTerbaru): ?><p class="db-empty">Belum ada aktivitas tercatat. Perubahan dan login admin akan muncul di sini.</p><?php else: ?>
      <div class="tb-wrap"><table><thead><tr><th>Pengguna</th><th>Aksi</th><th>Waktu</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($logTerbaru as $r): $gagal = str_contains((string)$r['aksi'], 'gagal'); ?>
        <tr><td><b><?= e($r['nama']) ?></b></td><td><?= e($r['aksi']) ?><small><?= e(mb_strimwidth((string)$r['detail'], 0, 46, '…')) ?></small></td><td><?= e(p_tgl(substr((string)$r['waktu'], 0, 10))) ?><small><?= e(substr((string)$r['waktu'], 11, 5)) ?> WIB</small></td><td><span class="chip <?= $gagal ? 'bad' : 'ok' ?>"><?= $gagal ? 'Gagal' : 'Berhasil' ?></span></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>

    <section class="db-card db-agenda" data-rise style="--i:6" aria-label="Agenda dan hari penting">
      <header><h3>Agenda dan hari penting</h3><a class="db-link" href="<?= e(purl('admin/agenda.php')) ?>">Kelola</a></header>
      <?php if (!$mendatang): ?><p class="db-empty">Tidak ada agenda atau hari penting dalam 45 hari ke depan.</p><?php else: ?>
      <ul class="ag-mini"><?php foreach ($mendatang as $m): $tt = strtotime($m['t']); ?>
        <li class="k-<?= e($m['k']) ?>"><span class="ag-date"><b><?= (int)date('j', $tt) ?></b><small><?= e(mb_substr(BULAN_ID[(int)date('n', $tt)], 0, 3)) ?></small></span><span class="ag-t"><b><?= e($m['n']) ?></b><small><?= e(['agenda' => 'Agenda' . ($m['x'] !== '' ? ', ' . $m['x'] : ''), 'libur' => 'Libur nasional', 'cuti' => 'Cuti bersama', 'ingat' => 'Hari peringatan'][$m['k']] ?? '') ?></small></span></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>

  <div class="db-extra">
    <section class="db-card" data-rise style="--i:7" aria-label="Komposisi aktivitas 30 hari">
      <header><h3>Komposisi aktivitas</h3><small class="db-sub">30 hari terakhir · <?= (int)$n30 ?> catatan</small></header>
      <?php if (!$komposisi): ?><p class="db-empty">Belum ada data untuk dihitung.</p><?php else: $mx = max($komposisi); ?>
      <ul class="hbar"><?php foreach (array_slice($komposisi, 0, 6, true) as $k => $v): ?>
        <li><span class="hb-l"><?= e($k) ?></span><span class="hb-t"><i style="--w:<?= round($v / $mx * 100) ?>%"></i></span><b><?= (int)$v ?></b></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="db-card" data-rise style="--i:8" aria-label="Jam tersibuk">
      <header><h3>Jam tersibuk admin</h3><small class="db-sub">30 hari terakhir</small></header>
      <?php $mj = max($perJam) ?: 0; if ($mj === 0): ?><p class="db-empty">Belum ada data untuk dihitung.</p><?php else: $puncak = array_search($mj, $perJam); ?>
      <div class="jam" role="img" aria-label="Paling ramai sekitar pukul <?= (int)$puncak ?>.00"><?php foreach ($perJam as $h => $v): ?><i style="--h:<?= round($v / $mj * 100) ?>%" title="Pukul <?= sprintf('%02d', $h) ?>.00: <?= (int)$v ?> aktivitas"></i><?php endforeach; ?></div>
      <div class="jam-ax"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
      <p class="db-sub">Paling ramai sekitar pukul <b><?= sprintf('%02d', $puncak) ?>.00</b>.</p><?php endif; ?>
    </section>
  </div>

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
    if(t&&n>0){var h=document.getElementById('tugas');if(h&&!h.hidden&&h.previousElementSibling)h.previousElementSibling.scrollIntoView({behavior:'smooth',block:'start'});}
  }
  q.addEventListener('input',saring);
  document.addEventListener('keydown',function(e){
    if(e.key==='/'&&document.activeElement!==q&&!/input|textarea/i.test(document.activeElement.tagName)){e.preventDefault();q.focus();}
    if(e.key==='Escape'&&document.activeElement===q){q.value='';saring();q.blur();}
  });
})();
</script>
</body></html>
