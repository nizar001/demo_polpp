<?php
declare(strict_types=1);
require __DIR__ . '/portal/akun.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$sekarang = akun_sekarang();
if ($sekarang) { header('Location: ' . purl($sekarang['role'] === 'admin' ? 'admin/' : 'index.php')); exit; }

$mode = (($_GET['mode'] ?? '') === 'daftar') ? 'register' : 'login';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = p_in('aksi');
    $mode = $aksi === 'daftar' ? 'register' : 'login';
    if (!p_csrf_ok()) {
        $err = 'Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.';
    } else {
        $pwd = (string)($_POST['pwd'] ?? '');
        [$ok, $err] = $aksi === 'daftar'
            ? akun_daftar(p_in('usr'), p_in('idn'), p_in('unit'), $pwd)
            : akun_login(p_in('usr'), p_in('idn'), $pwd);
        if ($ok) { $s = akun_sekarang(); header('Location: ' . purl(($s['role'] ?? '') === 'admin' ? 'admin/' : 'index.php')); exit; }
    }
}
$v = '9-akun-terpadu';
$ic = static fn(string $d): string => '<svg class="fi" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$iUser = $ic('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>');
$iId   = $ic('<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.8-2.4 3-2.4s2.4.8 3 2.4M15 10h3M15 14h3"/>');
$iLock = $ic('<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>');
$iUnit = $ic('<path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3z"/>');
$eye   = '<button type="button" class="eye" data-eye aria-label="Tampilkan kata sandi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>';
$errHtml = static fn(string $m): string => $m !== '' ? '<div class="msg" role="alert">' . e($m) . '</div>' : '';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#050d1c">
<title><?= $mode === 'register' ? 'Buat akun' : 'Masuk' ?> · Satpol PP, Damkar, dan Aslinmas Majalengka</title>
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('assets/masuk.css')) ?>?v=<?= $v ?>">
</head>
<body class="masuk">
<a class="kembali" href="<?= e(purl('index.php')) ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg> Kembali ke beranda</a>

<main class="stage">
<div class="auth" id="auth" data-mode="<?= $mode ?>">

  <!-- Panel diagonal yang menyapu antara Masuk dan Daftar -->
  <div class="pn-edge" aria-hidden="true"></div>
  <aside class="pn" aria-live="polite">
    <div class="pn-copy pn-login">
      <span class="badge">Portal terpadu</span>
      <div class="logos3"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="" width="44" height="44"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="" width="44" height="44"><img src="<?= e(purl('assets/img/logo-aslinmas.png')) ?>" alt="" width="44" height="44"></div>
      <h2>Selamat datang <em>kembali!</em></h2>
      <p>Satu akun untuk Satpol PP, Damkar, dan Aslinmas Kabupaten Majalengka.</p>
    </div>
    <div class="pn-copy pn-reg">
      <span class="badge">Akun baru</span>
      <div class="logos3"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="" width="44" height="44"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="" width="44" height="44"><img src="<?= e(purl('assets/img/logo-aslinmas.png')) ?>" alt="" width="44" height="44"></div>
      <h2>Bergabung <em>bersama kami!</em></h2>
      <p>Daftar memakai NIP atau NIS agar akun Anda terhubung dengan satuan Anda.</p>
    </div>
  </aside>

  <!-- MASUK -->
  <section class="fp fp-login" id="paneLogin" aria-labelledby="tLogin">
    <form method="post" action="<?= e(purl('masuk.php')) ?>" autocomplete="off" spellcheck="false">
      <?= p_csrf_field() ?><input type="hidden" name="aksi" value="masuk">
      <input type="text" name="dc_u" tabindex="-1" autocomplete="username" class="dc" aria-hidden="true"><input type="password" name="dc_p" tabindex="-1" autocomplete="current-password" class="dc" aria-hidden="true">
      <span class="eye-b">Akses anggota</span>
      <h1 id="tLogin">Masuk</h1>
      <?= $mode === 'login' ? $errHtml($err) : '' ?>
      <label class="fld"><span>Username</span><input name="usr" type="text" required maxlength="60" autocomplete="off" autocapitalize="none" readonly data-fresh><?= $iUser ?></label>
      <label class="fld"><span>NIP / NIS <small>(kosongkan bila Anda administrator website)</small></span><input name="idn" type="text" maxlength="30" autocomplete="off" autocapitalize="none" inputmode="text" readonly data-fresh><?= $iId ?></label>
      <label class="fld"><span>Kata sandi</span><input name="pwd" type="password" required maxlength="120" autocomplete="new-password" readonly data-fresh><?= $iLock ?><?= $eye ?></label>
      <button class="go" type="submit">Masuk</button>
      <p class="sw">Belum punya akun? <a href="<?= e(purl('masuk.php?mode=daftar')) ?>" data-to="register">Daftar</a></p>
    </form>
  </section>

  <!-- DAFTAR -->
  <section class="fp fp-reg" id="paneReg" aria-labelledby="tReg">
    <form method="post" action="<?= e(purl('masuk.php')) ?>" autocomplete="off" spellcheck="false">
      <?= p_csrf_field() ?><input type="hidden" name="aksi" value="daftar">
      <input type="text" name="dc_u2" tabindex="-1" autocomplete="username" class="dc" aria-hidden="true"><input type="password" name="dc_p2" tabindex="-1" autocomplete="current-password" class="dc" aria-hidden="true">
      <span class="eye-b">Anggota baru</span>
      <h1 id="tReg">Buat akun</h1>
      <?= $mode === 'register' ? $errHtml($err) : '' ?>
      <label class="fld"><span>Username</span><input name="usr" type="text" required minlength="3" maxlength="40" autocomplete="off" autocapitalize="none" readonly data-fresh><?= $iUser ?></label>
      <label class="fld"><span>NIP / NIS</span><input name="idn" type="text" required minlength="5" maxlength="30" pattern="[A-Za-z0-9 .\-]{5,30}" title="5–25 huruf atau angka" autocomplete="off" autocapitalize="none" readonly data-fresh><?= $iId ?></label>
      <label class="fld"><span>Satuan</span><select name="unit" required><option value="" selected disabled>Pilih satuan</option><?php foreach (AKUN_UNIT as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endforeach; ?></select><?= $iUnit ?></label>
      <label class="fld"><span>Kata sandi (min. 8 karakter)</span><input name="pwd" type="password" required minlength="8" maxlength="120" autocomplete="new-password" readonly data-fresh><?= $iLock ?><?= $eye ?></label>
      <button class="go" type="submit">Buat akun</button>
      <p class="sw">Sudah punya akun? <a href="<?= e(purl('masuk.php')) ?>" data-to="login">Masuk</a></p>
    </form>
  </section>

</div>
</main>
<script src="<?= e(purl('assets/masuk.js')) ?>?v=<?= $v ?>" defer></script>
</body>
</html>
