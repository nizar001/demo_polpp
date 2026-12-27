<?php
declare(strict_types=1);
// Pembuatan administrator pertama. Hanya berjalan bila belum ada akun admin
// dan pemilik server menaruh berkas portal/data/SETUP-TOKEN.txt (bukti akses server).
require __DIR__ . '/auth.php';

$pdo = portal_admin_accounts_init() ? portal_settings_pdo() : null;
$ada = 0;
if ($pdo) { try { $ada = (int)$pdo->query('SELECT COUNT(*) FROM portal_admin_accounts')->fetchColumn(); } catch (Throwable $e) { $ada = 1; } }
if (!$pdo || $ada > 0) { header('Location: ' . purl('masuk.php')); exit; }

$tokFile = PORTAL_ROOT . '/portal/data/SETUP-TOKEN.txt';
$token = is_file($tokFile) ? trim((string)file_get_contents($tokFile)) : '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token !== '') {
    $nama = trim((string)($_POST['nama'] ?? '')); $user = trim((string)($_POST['username'] ?? ''));
    $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (!p_csrf_ok()) $err = 'Sesi formulir berakhir. Muat ulang halaman.';
    elseif (!p_rate_ok('setup_try', 5)) $err = 'Terlalu banyak percobaan. Coba lagi nanti.';
    elseif (!hash_equals($token, trim((string)($_POST['token'] ?? '')))) { p_rate_hit('setup_try'); $err = 'Kode setup tidak cocok dengan isi berkas di server.'; }
    elseif ($nama === '' || $user === '') $err = 'Nama dan username wajib diisi.';
    elseif (mb_strlen($pw) < 12) $err = 'Kata sandi minimal 12 karakter.';
    elseif (in_array($pw, PORTAL_SANDI_DILARANG, true) || mb_strtolower($pw) === mb_strtolower($user)) $err = 'Kata sandi terlalu mudah ditebak.';
    elseif ($pw !== $pw2) $err = 'Ulangi kata sandi dengan sama persis.';
    else {
        $st = $pdo->prepare('INSERT INTO portal_admin_accounts (nama,username,username_norm,password,aktif,gagal,terkunci_sampai,created_at,peran) VALUES (?,?,?,?,1,0,0,?,\'super\')');
        $st->execute([mb_substr($nama, 0, 120), mb_substr($user, 0, 80), mb_strtolower(mb_substr($user, 0, 80)), password_hash($pw, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
        @unlink($tokFile);
        header('Location: ' . purl('masuk.php')); exit;
    }
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Administrator pertama · Majalengka</title>
<style>
:root{--navy:#0c2347;--accent:#0071e3;--paper:#f5f5f7;--text:#1d1d1f;--muted:#6e6e73;--red:#d12b20}
*{box-sizing:border-box}body{margin:0;font:17px/1.55 Inter,system-ui,sans-serif;background:var(--paper);color:var(--text);display:grid;place-items:center;min-height:100vh;padding:16px}
.card{background:#fff;border-radius:22px;max-width:480px;width:100%;overflow:hidden;box-shadow:0 8px 30px var(--k300)}
.card header{background:var(--navy);color:var(--k12);padding:22px 28px}.card h1{margin:0;font-size:1.3rem}
.card .in{padding:24px 28px 28px}label{display:block;font-weight:600;margin:14px 0 4px}
input{width:100%;padding:12px 14px;border:1.5px solid var(--k301);border-radius:12px;font:inherit}
input:focus{outline:3px solid var(--k84);border-color:var(--navy)}
button{margin-top:20px;width:100%;padding:13px;border:0;border-radius:999px;background:var(--accent);color:var(--k12);font:600 1rem inherit;cursor:pointer}
.err{background:var(--k302);color:var(--k303);padding:10px 14px;border-radius:12px;margin-bottom:8px}
code{background:var(--k304);padding:2px 6px;border-radius:6px;word-break:break-all}small{color:var(--muted)}
</style></head><body><main class="card">
<header><h1>Buat administrator pertama</h1></header>
<div class="in">
<?php if ($token === ''): ?>
  <p>Belum ada akun administrator. Untuk membuat yang pertama, petugas server harus membuktikan akses dengan langkah ini:</p>
  <ol><li>Buat berkas <code>portal/data/SETUP-TOKEN.txt</code> di server.</li><li>Isi dengan satu kode acak panjang (minimal 20 karakter).</li><li>Muat ulang halaman ini dan masukkan kode yang sama.</li></ol>
  <p><small>Berkas dihapus otomatis setelah akun dibuat.</small></p>
<?php else: ?>
  <?php if ($err !== ''): ?><div class="err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off"><?= p_csrf_field() ?>
    <label for="t">Kode setup (isi berkas SETUP-TOKEN.txt)</label><input id="t" name="token" type="password" required>
    <label for="n">Nama lengkap</label><input id="n" name="nama" required maxlength="120">
    <label for="u">Username</label><input id="u" name="username" required maxlength="80">
    <label for="p">Kata sandi <small>(minimal 12 karakter)</small></label><input id="p" name="password" type="password" minlength="12" required autocomplete="new-password">
    <label for="p2">Ulangi kata sandi</label><input id="p2" name="password2" type="password" minlength="12" required autocomplete="new-password">
    <button type="submit">Buat administrator</button>
  </form>
<?php endif; ?>
</div></main></body></html>
