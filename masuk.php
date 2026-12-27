<?php
declare(strict_types=1);
require __DIR__ . '/portal/akun.php';
require_once __DIR__ . '/portal/keamanan.php';
require_once __DIR__ . '/portal/konten.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Permissions-Policy: camera=(self)');

$sekarang = akun_sekarang();
if ($sekarang) { header('Location: ' . purl($sekarang['role'] === 'admin' ? 'admin/' : 'index.php')); exit; }

$mode = (($_GET['mode'] ?? '') === 'daftar') ? 'register' : 'login';
$err = ''; $info = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = p_in('aksi');
    $mode = $aksi === 'daftar' ? 'register' : 'login';
    if (!p_csrf_ok()) {
        $err = 'Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.';
    } else {
        // Gerbang: batas laju per IP dan captcha. Logika NIP/NIS di akun_login/akun_daftar tidak berubah.
        [$gerbang, $err] = $aksi === 'daftar' ? kmn_gerbang_daftar() : kmn_gerbang_login();
        if ($gerbang) {
        $pwd = (string)($_POST['pwd'] ?? '');
        $wajah = null; $err = '';
        if ($aksi === 'daftar') {
            [$ok, $err] = verif_daftar();
        } else {
            // Foto wajah diperiksa dulu, disimpan hanya bila kata sandi benar.
            try { $wajah = foto_baca('foto_login', 'Foto wajah'); foto_kunci(); } catch (RuntimeException $x) { $err = $x->getMessage(); }
            $ok = false;
            if ($err === '') {
                $usr = verif_username(p_in('usr'));
                [$ok, $err] = akun_login($usr, p_in('idn'), $pwd);
                if ($ok) {
                    $tipe = p_in('idn') === '' ? 'admin' : 'anggota';
                    if (!foto_login_catat($tipe, $usr, (string)$wajah)) {
                        require_once __DIR__ . '/admin/auth.php';
                        portal_log('foto-gagal', $usr);
                    }
                } else kmn_gagal_login();
            }
        }
        if ($ok && $aksi === 'daftar') { $info = 'Akun sudah dibuat. Admin akan memeriksa data dan foto Anda sebelum akun bisa dipakai.'; $mode = 'login'; $err = ''; }
        elseif ($ok && !empty($_SESSION['portal_admin_tunggu'])) { header('Location: ' . purl('admin/tunggu.php')); exit; }
        elseif ($ok) { $s = akun_sekarang(); header('Location: ' . purl(($s['role'] ?? '') === 'admin' ? 'admin/' : 'index.php')); exit; }
        }
    }
}
$v = '16-contoh';

/* Gambar contoh: sketsa sederhana, sengaja tidak meniru KTP asli. */
$orang = '<circle cx="48" cy="28" r="14" fill="#8a9ab8"/><path d="M22 66c2-17 13-23 26-23s24 6 26 23z" fill="#8a9ab8"/>';
$kartu = static fn(int $x): string => '<g transform="translate(' . $x . ' 0)"><rect x="10" y="12" width="76" height="48" rx="5" fill="#fff" stroke="#8a9ab8" stroke-width="2"/><rect x="62" y="22" width="17" height="22" rx="2" fill="#c3cde0"/><path d="M18 24h36M18 32h28M18 40h34M18 48h22" stroke="#8a9ab8" stroke-width="3"/></g>';
$contoh = static function (string $judul, array $butir): string {
    $h = '<div class="contoh"><p>' . e($judul) . '</p><div>';
    foreach ($butir as [$gambar, $ket, $benar]) $h .= '<figure class="' . ($benar ? 'benar' : 'salah') . '"><svg viewBox="0 0 96 72" aria-hidden="true">' . $gambar . '</svg><figcaption>' . ($benar ? 'Benar: ' : 'Salah: ') . e($ket) . '</figcaption></figure>';
    return $h . '</div></div>';
};
$contohWajah = $contoh('Contoh foto wajah', [
    [$orang, 'menghadap depan', true],
    [$orang . '<rect x="37" y="30" width="22" height="13" rx="4" fill="#fff" stroke="#c2261b" stroke-width="2"/>', 'pakai masker', false],
    ['<g transform="translate(46 8)">' . $orang . '</g>', 'wajah terpotong', false],
]);
$contohKtp = $contoh('Contoh foto KTP', [
    [$kartu(0), 'utuh dan terbaca', true],
    [$kartu(40), 'terpotong', false],
    ['<g opacity=".3">' . $kartu(0) . '</g>', 'buram atau silau', false],
]);
$contohId = '<p class="contoh-id">Contoh NIP: <b>199001012020011001</b> (18 angka tanpa spasi). NIS: tulis sesuai kartu Anda.</p>';
$ic = static fn(string $d): string => '<svg class="fi" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$iUser = $ic('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>');
$iId   = $ic('<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.8-2.4 3-2.4s2.4.8 3 2.4M15 10h3M15 14h3"/>');
$iLock = $ic('<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>');
$iUnit = $ic('<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/>');
$eye   = '<button type="button" class="eye" data-eye aria-label="Tampilkan kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>';
$errHtml = static fn(string $m): string => $m !== '' ? '<div class="msg" role="alert">' . e($m) . '</div>' : '';
?><!doctype html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#2447d6">
<title><?= $mode === 'register' ? 'Buat akun' : 'Masuk' ?> · Satpol PP, Damkar, dan Aslinmas Majalengka</title>
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<script>(function(){try{var t=localStorage.getItem('adm-theme')||'light';document.documentElement.setAttribute('data-theme',t==='dark'?'dark':'light')}catch(e){}})()</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('assets/masuk.css')) ?>?v=<?= $v ?>">
</head>
<body class="masuk">
<div class="split" id="auth" data-mode="<?= $mode ?>">

  <aside class="hero" id="hero" aria-label="Portal Satpol PP, Damkar, dan Aslinmas Majalengka">
    <div class="dots" aria-hidden="true"></div>
    <div class="hero-in">
      <div class="logos2"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="Logo Satpol PP" width="56" height="56"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="Logo Damkar" width="56" height="56"></div>
      <h2>Satpol PP, Damkar, dan Aslinmas <em>Majalengka</em></h2>
      <div class="slides" aria-live="polite">
        <p class="on">Kelola berita dan agenda kegiatan dalam satu tempat.</p>
        <p>Data personel dan unit tersimpan rapi dan terkini.</p>
        <p>Galeri dan dokumen kegiatan mudah diperbarui.</p>
      </div>
      <div class="sdots" role="presentation"><i class="on"></i><i></i><i></i></div>
      <ul class="feat">
        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/></svg>Agenda</li>
        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></svg>Personel</li>
        <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 16l5-5 4 4 3-3 4 4"/></svg>Galeri</li>
      </ul>
    </div>
    <svg class="waves" viewBox="0 0 600 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0 70c80-40 160 40 300 0s220-40 300 0v50H0z" opacity=".12"/><path d="M0 90c90-30 170 30 300 0s210-30 300 0v30H0z" opacity=".16"/></svg>
  </aside>

  <main class="side">
    <div class="top">
      <a class="kembali" href="<?= e(purl('index.php')) ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg> Kembali ke beranda</a>
      <button type="button" class="tm" id="tm" aria-label="Ganti mode siang atau malam"><svg class="s" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="m" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg></button>
    </div>

    <div class="card">
      <!-- MASUK -->
      <section class="fp fp-login" id="paneLogin" aria-labelledby="tLogin">
        <form method="post" action="<?= e(purl('masuk.php')) ?>" enctype="multipart/form-data" autocomplete="off" spellcheck="false" data-tahap>
          <?= p_csrf_field() ?><input type="hidden" name="aksi" value="masuk">
          <input type="text" name="dc_u" tabindex="-1" autocomplete="username" class="dc" aria-hidden="true"><input type="password" name="dc_p" tabindex="-1" autocomplete="current-password" class="dc" aria-hidden="true">
          <p class="hi">Selamat datang kembali</p>
          <h1 id="tLogin">Masuk ke portal</h1>
          <?= $info !== '' ? '<div class="msg ok" role="status">' . e($info) . '</div>' : '' ?><?= $mode === 'login' ? $errHtml($err) : '' ?>
          <ol class="tahap" aria-label="Tahap masuk"><li>Akun</li><li>Foto wajah</li></ol>
          <fieldset class="langkah"><legend>Akun</legend>
            <label class="fld"><span>Username atau email</span><input name="usr" type="text" required maxlength="120" autocomplete="off" autocapitalize="none" readonly data-fresh><?= $iUser ?></label>
            <label class="fld"><span>NIP / NIS <small>(kosongkan bila Anda admin website)</small></span><input name="idn" type="text" maxlength="30" autocomplete="off" autocapitalize="none" readonly data-fresh><?= $iId ?></label>
            <?= $contohId ?>
            <label class="fld"><span>Kata sandi</span><input name="pwd" type="password" required maxlength="120" autocomplete="new-password" readonly data-fresh><?= $iLock ?><?= $eye ?></label>
            <a class="lupa" href="<?= e(purl('kontak.php')) ?>">Lupa kata sandi atau email? Hubungi Admin Utama</a>
          </fieldset>
          <fieldset class="langkah"><legend>Foto wajah</legend>
            <?= $contohWajah ?>
            <div class="kamera" data-kamera="user">
              <label class="fld-foto"><span>Foto wajah</span><input type="file" name="foto_login" accept="image/jpeg,image/png,image/webp" capture="user" required></label>
              <p class="bantu">Wajah menghadap depan, cahaya cukup. Foto disimpan 30 hari sebagai catatan keamanan dan hanya dapat dibuka Admin Utama.</p><img class="pratinjau" alt="Pratinjau foto" hidden>
              <video playsinline muted hidden></video><button type="button" class="alt kam-buka" hidden>Pakai kamera</button><button type="button" class="alt kam-ambil" hidden>Ambil foto</button>
            </div>
            <?= kmn_widget() ?>
          </fieldset>
          <button class="go" type="submit">Masuk</button>
          <div class="or"><span>atau</span></div>
          <a class="alt" href="<?= e(purl('masuk.php?mode=daftar')) ?>" data-to="register">Belum punya akun? Daftar</a>
        </form>
      </section>

      <!-- DAFTAR -->
      <section class="fp fp-reg" id="paneReg" aria-labelledby="tReg">
        <form method="post" action="<?= e(purl('masuk.php')) ?>" enctype="multipart/form-data" autocomplete="off" spellcheck="false" data-tahap>
          <?= p_csrf_field() ?><input type="hidden" name="aksi" value="daftar">
          <input type="text" name="dc_u2" tabindex="-1" autocomplete="username" class="dc" aria-hidden="true"><input type="password" name="dc_p2" tabindex="-1" autocomplete="current-password" class="dc" aria-hidden="true">
          <p class="hi">Akun baru</p>
          <h1 id="tReg">Buat akun</h1>
          <?= $mode === 'register' ? $errHtml($err) : '' ?>
          <ol class="tahap" aria-label="Tahap daftar"><li>Data diri</li><li>Akun</li><li>KTP</li><li>Wajah</li></ol>
          <fieldset class="langkah"><legend>Data diri</legend>
            <label class="fld"><span>Nama lengkap</span><input name="nama" required minlength="3" maxlength="120" value="<?= e($mode === 'register' ? p_in('nama') : '') ?>"><?= $iUser ?></label>
            <label class="fld"><span>Tempat lahir</span><input name="tempat" required maxlength="80" value="<?= e($mode === 'register' ? p_in('tempat') : '') ?>"><?= $iId ?></label>
            <label class="fld"><span>Tanggal lahir</span><input name="tgl" type="date" required min="1920-01-01" max="<?= date('Y-m-d') ?>" value="<?= e($mode === 'register' ? p_in('tgl') : '') ?>"><?= $iId ?></label>
          </fieldset>
          <fieldset class="langkah"><legend>Akun</legend>
            <label class="fld"><span>Username</span><input name="usr" type="text" required minlength="3" maxlength="40" autocapitalize="none" value="<?= e($mode === 'register' ? p_in('usr') : '') ?>"><?= $iUser ?></label>
            <label class="fld"><span>Email</span><input name="email" type="email" required maxlength="120" value="<?= e($mode === 'register' ? p_in('email') : '') ?>"><?= $iId ?></label>
            <label class="fld"><span>NIP / NIS</span><input name="idn" type="text" required minlength="5" maxlength="30" pattern="[A-Za-z0-9 .\-]{5,30}" autocapitalize="none" value="<?= e($mode === 'register' ? p_in('idn') : '') ?>"><?= $iId ?></label>
            <?= $contohId ?>
            <label class="fld"><span>Kata sandi (minimal 8 karakter)</span><input name="pwd" type="password" required minlength="8" maxlength="120" autocomplete="new-password"><?= $iLock ?><?= $eye ?></label>
          </fieldset>
          <fieldset class="langkah"><legend>Foto KTP (verifikasi 1)</legend>
            <?= $contohKtp ?>
            <div class="kamera" data-kamera="environment">
              <label class="fld-foto"><span>Foto KTP</span><input type="file" name="foto_ktp" accept="image/jpeg,image/png,image/webp" capture="environment" required></label>
              <p class="bantu">Seluruh KTP terlihat dan tulisannya terbaca.</p><img class="pratinjau" alt="Pratinjau foto" hidden>
              <video playsinline muted hidden></video><button type="button" class="alt kam-buka" hidden>Pakai kamera</button><button type="button" class="alt kam-ambil" hidden>Ambil foto</button>
            </div>
          </fieldset>
          <fieldset class="langkah"><legend>Foto wajah (verifikasi 2)</legend>
            <?= $contohWajah ?>
            <div class="kamera" data-kamera="user">
              <label class="fld-foto"><span>Foto wajah</span><input type="file" name="foto_wajah" accept="image/jpeg,image/png,image/webp" capture="user" required></label>
              <p class="bantu">Wajah menghadap depan tanpa masker. Admin akan mencocokkannya dengan KTP.</p><img class="pratinjau" alt="Pratinjau foto" hidden>
              <video playsinline muted hidden></video><button type="button" class="alt kam-buka" hidden>Pakai kamera</button><button type="button" class="alt kam-ambil" hidden>Ambil foto</button>
            </div>
            <label class="setuju"><input type="checkbox" name="setuju" value="1" required> Saya setuju data, foto KTP, dan foto wajah saya disimpan untuk verifikasi akun. Data disimpan terenkripsi, hanya dibuka Admin Utama, dan dihapus bila pendaftaran ditolak.</label>
            <?= kmn_widget() ?>
          </fieldset>
          <button class="go" type="submit">Buat akun</button>
          <div class="or"><span>atau</span></div>
          <a class="alt" href="<?= e(purl('masuk.php')) ?>" data-to="login">Sudah punya akun? Masuk</a>
        </form>
      </section>
    </div>
  </main>
</div>
<script src="<?= e(purl('assets/wajah.js')) ?>?v=<?= $v ?>" defer></script>
<script src="<?= e(purl('assets/masuk.js')) ?>?v=<?= $v ?>" defer></script>
</body>
</html>
