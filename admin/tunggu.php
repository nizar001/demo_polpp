<?php
declare(strict_types=1);
// Halaman tunggu: Admin menunggu Super Admin menyetujui login. Tidak butuh sesi panel.
require __DIR__ . '/auth.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (portal_admin_user()) { header('Location: ' . purl('admin/')); exit; }

if (($_GET['status'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => adm_minta_status()]);
    exit;
}
if (!is_array($_SESSION['portal_admin_tunggu'] ?? null)) { header('Location: ' . purl('masuk.php')); exit; }

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $pesan = 'Sesi formulir berakhir. Muat ulang halaman.';
    } elseif (p_in('do') === 'batal') {
        adm_minta_batal();
        header('Location: ' . purl('masuk.php'));
        exit;
    } elseif (p_in('do') === 'klaim') {
        [$ok, $pesan] = adm_minta_klaim();
        if ($ok) { header('Location: ' . purl('admin/')); exit; }
    }
}
$status = adm_minta_status();
$teks = [
    'menunggu'    => ['Menunggu persetujuan Super Admin', 'Login Anda sudah dikirim. Halaman ini terbuka otomatis begitu disetujui. Permintaan berlaku 5 menit.'],
    'disetujui'   => ['Login disetujui', 'Membuka panel admin. Jika tidak berpindah, tekan Lanjutkan.'],
    'ditolak'     => ['Login ditolak', 'Super Admin tidak menyetujui login ini. Hubungi Super Admin bila Anda merasa ini keliru.'],
    'kedaluwarsa' => ['Permintaan kedaluwarsa', 'Tidak ada keputusan dalam waktu yang ditentukan. Silakan masuk lagi.'],
    'tidak_ada'   => ['Permintaan tidak berlaku', 'Permintaan ini sudah dipakai atau dibatalkan. Silakan masuk lagi.'],
];
[$judul, $isi] = $teks[$status] ?? $teks['tidak_ada'];
$aktif = $status === 'menunggu' || $status === 'disetujui';
?><!doctype html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#2447d6">
<title><?= e($judul) ?> · Satpol PP, Damkar, dan Aslinmas Majalengka</title>
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<?php if ($aktif): ?><noscript><meta http-equiv="refresh" content="5"></noscript><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('assets/masuk.css')) ?>?v=13-premium">
</head>
<body class="masuk">
<div class="split" id="auth" data-mode="login">
  <aside class="hero" aria-label="Portal Satpol PP, Damkar, dan Aslinmas Majalengka">
    <div class="dots" aria-hidden="true"></div>
    <div class="hero-in">
      <div class="logos2"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="Logo Satpol PP" width="56" height="56"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="Logo Damkar" width="56" height="56"></div>
      <h2>Satpol PP, Damkar, dan Aslinmas <em>Majalengka</em></h2>
    </div>
  </aside>
  <main class="side">
    <div class="top"><a class="kembali" href="<?= e(purl('masuk.php')) ?>">&larr; Kembali ke Masuk</a></div>
    <div class="card">
      <section class="fp fp-login" aria-labelledby="tTunggu" aria-live="polite">
        <p class="hi">Login administrator</p>
        <h1 id="tTunggu"><?= e($judul) ?></h1>
        <p><?= e($isi) ?></p>
        <?php if ($pesan !== ''): ?><div class="msg" role="alert"><?= e($pesan) ?></div><?php endif; ?>
        <?php if ($aktif): ?>
        <form method="post" id="klaim" action="<?= e(purl('admin/tunggu.php')) ?>">
          <?= p_csrf_field() ?><input type="hidden" name="do" value="klaim">
          <?php if ($status === 'disetujui'): ?><button class="go" type="submit">Lanjutkan</button><?php endif; ?>
        </form>
        <form method="post" action="<?= e(purl('admin/tunggu.php')) ?>" style="margin-top:14px">
          <?= p_csrf_field() ?><input type="hidden" name="do" value="batal">
          <button class="alt" type="submit" style="width:100%;background:none;border:0;cursor:pointer;font:inherit;color:inherit;text-decoration:underline">Batalkan permintaan</button>
        </form>
        <?php else: ?>
        <a class="go" href="<?= e(purl('masuk.php')) ?>" style="text-align:center;line-height:52px;text-decoration:none">Masuk lagi</a>
        <?php endif; ?>
      </section>
    </div>
  </main>
</div>
<?php if ($aktif): ?>
<script>
(function () {
  var f = document.getElementById('klaim');
  function cek() {
    fetch('?status=1', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.status === 'disetujui') { f.submit(); return; }
        if (d.status === 'menunggu') { setTimeout(cek, 3000); return; }
        location.reload();
      })
      .catch(function () { setTimeout(cek, 5000); });
  }
  setTimeout(cek, <?= $status === 'disetujui' ? '300' : '3000' ?>);
})();
</script>
<?php endif; ?>
</body>
</html>
