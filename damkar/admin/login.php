<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../../portal/keamanan.php';
if (!empty($_SESSION['portal_admin'])) { header('Location: ' . portal_home() . 'admin/'); exit; }
if (is_logged() || auto_login_aktif()) redirect(url('admin/'));
ensure_schema();

$err = ''; $info = '';
$tab = get('tab') === 'daftar' ? 'daftar' : 'masuk';
$reg = $_SESSION['reg'] ?? null;
if (is_array($reg) && time() - (int)$reg['at'] > 1800) { unset($_SESSION['reg']); $reg = null; }
$do = post('do');

/* ---------- Verifikasi KTP -> pendaftaran akun pegawai ---------- */
if (is_post() && in_array($do, ['nik', 'daftar', 'batal'], true)) {
    csrf_check(); $tab = 'daftar';
    if ($do === 'batal') { unset($_SESSION['reg']); redirect(url('admin/login.php?tab=daftar')); }
    if ($do === 'nik') {
        [$okN, $res] = nik_verify(post('nik'));
        if ($okN) {
            $ocrNik = nik_clean(post('ktp_ocr_nik'));
            if ($ocrNik !== '' && !hash_equals($res['nik'], $ocrNik)) {
                $err = 'NIK yang terbaca dari foto berbeda dengan NIK yang diverifikasi. Periksa foto atau nomor NIK.';
            } elseif (val('SELECT 1 FROM users WHERE nik_hash = ?', [$res['hash']])) {
                $err = 'NIK ini sudah terdaftar. Silakan masuk dengan nama pengguna dan kata sandi Anda.';
            } else {
                foreach (['nama' => ['ktp_nama', 120], 'tempat_lahir' => ['ktp_tempat_lahir', 80], 'alamat' => ['ktp_alamat', 255]] as $k => [$f, $max]) {
                    if ($res['via'] !== 'dukcapil' || $res[$k] === '') $res[$k] = mb_substr(trim(post($f)), 0, $max);
                }
                $res['at'] = time(); $_SESSION['reg'] = $reg = $res; unset($_SESSION['reg']['nik']); $reg = $_SESSION['reg'];
            }
        } else $err = $res;
    }
    if ($do === 'daftar' && $reg) {
        try {
            $nama = trim(post('nama')); $user = strtolower(post('username')); $pw = (string)($_POST['password'] ?? '');
            if ($reg['via'] === 'dukcapil' && $reg['nama'] !== '') $nama = $reg['nama'];
            if (mb_strlen($nama) < 3 || !preg_match("/^[\p{L}][\p{L}\s.,'\-]+$/u", $nama)) throw new RuntimeException('Nama lengkap wajib diisi sesuai KTP (huruf saja).');
            if (!preg_match('/^[a-z0-9_.]{3,30}$/', $user)) throw new RuntimeException('Nama pengguna 3–30 karakter (huruf kecil, angka, titik, garis bawah).');
            if (val('SELECT 1 FROM users WHERE username = ?', [$user])) throw new RuntimeException('Nama pengguna sudah dipakai.');
            if (strlen($pw) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
            if ($pw !== (string)($_POST['password2'] ?? '')) throw new RuntimeException('Ulangi kata sandi tidak sama.');
            if (val('SELECT 1 FROM users WHERE nik_hash = ?', [$reg['hash']])) throw new RuntimeException('NIK ini sudah terdaftar.');
            if ((int)val("SELECT COUNT(*) FROM log_aktivitas WHERE aksi = 'Pendaftaran pegawai' AND ip = ? AND created_at > ?", [client_ip(), date('Y-m-d H:i:s', time() - 3600)]) >= 3) throw new RuntimeException('Terlalu banyak pendaftaran dari perangkat ini. Coba lagi nanti.');
            $lahir = post('tgl_lahir'); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $lahir)) $lahir = $reg['lahir'];
            insert('users', ['nama' => mb_convert_case(mb_strtolower($nama), MB_CASE_TITLE, 'UTF-8'), 'username' => $user, 'password' => password_hash($pw, PASSWORD_DEFAULT),
                'role' => 'operator', 'jabatan' => nullable(post('jabatan')), 'telp' => nullable(post('telp')), 'aktif' => 0, 'menunggu' => 1,
                'nik_hash' => $reg['hash'], 'nik_mask' => $reg['mask'], 'tempat_lahir' => nullable(post('tempat_lahir')), 'tgl_lahir' => $lahir,
                'jk' => in_array(post('jk'), ['Laki-laki', 'Perempuan'], true) ? post('jk') : $reg['jk'], 'alamat' => nullable(post('alamat'))]);
            log_act('Pendaftaran pegawai', $user . ' · ' . $reg['mask']);
            unset($_SESSION['reg']); $reg = null; $tab = 'masuk';
            $info = 'Pendaftaran berhasil. Akun Anda akan aktif setelah disetujui administrator.';
        } catch (Throwable $e) { $err = $e->getMessage(); }
    }
}
/* ---------- Masuk ---------- */
if (is_post() && !in_array($do, ['nik', 'daftar', 'batal'], true)) {
    csrf_check(); $tab = 'masuk';
    // Gerbang: batas laju per IP dan captcha (portal/keamanan.php). Cabang NIK dan pendaftaran tidak diubah.
    [$gerbang, $err] = kmn_gerbang_login();
    if ($gerbang) {
        if (attempt_login(post('username'), $_POST['password'] ?? '')) {
            redirect(url('admin/'));
        }
        kmn_gagal_login();
        $err = login_error();
    }
}
$fl = flash(); if ($fl && !$info && !$err) { if ($fl['t'] === 'ok') $info = $fl['m']; else $err = $fl['m']; }
$nm = setting('nama_singkat', 'Damkar Majalengka');
$pv = fn(string $k, string $d = '') => e($_POST[$k] ?? $d);
$isDaftar = $tab === 'daftar'; $wide = $isDaftar && $reg;
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk · <?= e($nm) ?></title><meta name="robots" content="noindex">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/login.css')) ?>?v=1"></head>
<body class="dk-auth">
<section class="hero">
  <a class="home" href="<?= e(portal_home()) ?>"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></i><span>Kembali ke Beranda</span></a>
  <div class="hero-main">
    <div class="badge"><img src="<?= e(url('assets/img/logo.png')) ?>" alt="Logo Damkar Majalengka"></div>
    <h1>SI-<span>DAMKAR</span></h1>
    <p class="sub">Sistem Informasi Persuratan &amp; Pelayanan Damkar</p>
    <p class="inst">PEMADAM KEBAKARAN<br><?= e(mb_strtoupper(setting('pemda', 'Pemerintah Kabupaten Majalengka'))) ?></p>
    <ul class="feat">
      <li><i><?= icon('inbox', 18) ?></i>Surat masuk, disposisi &amp; arsip digital</li>
      <li><i><?= icon('edit', 18) ?></i>Buat surat, cetak, dan bagikan lewat WhatsApp</li>
      <li><i><?= icon('table', 18) ?></i>Mail merge Word &times; Excel sekali klik</li>
    </ul>
  </div>
  <div class="foot"><div class="motto">YUDHA BRAMA JAYA</div><small>&copy; <?= date('Y') ?> <?= e(setting('pemda', 'Pemerintah Kabupaten Majalengka')) ?></small></div>
</section>

<main class="panel"><div class="box<?= $wide ? ' wide' : '' ?>">
  <div class="tabs" role="tablist">
    <a href="<?= e(url('admin/login.php')) ?>" class="<?= !$isDaftar ? 'on' : '' ?>" role="tab"><?= icon('logout', 16) ?> Masuk</a>
    <a href="<?= e(url('admin/login.php?tab=daftar')) ?>" class="<?= $isDaftar ? 'on' : '' ?>" role="tab"><?= icon('shield', 16) ?> Verifikasi KTP</a>
  </div>
  <?php if ($info): ?><div class="alert ok"><?= icon('check', 18) ?><span><?= e($info) ?></span></div><?php endif; ?>
  <?php if ($err): ?><div class="alert err"><?= icon('alert', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>

<?php if (!$isDaftar): ?>
  <form method="post" action="<?= e(url('admin/login.php')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <h2>Selamat datang</h2><p class="lead">Masuk dengan nama pengguna atau NIK, lalu kata sandi.</p>
    <label for="username">Nama pengguna / NIK</label>
    <div class="f"><?= icon('user', 18) ?><input id="username" name="username" required autofocus autocomplete="username" value="<?= e(post('username')) ?>"></div>
    <label for="pw">Kata sandi</label>
    <div class="f"><?= icon('lock', 18) ?><input id="pw" type="password" name="password" required autocomplete="current-password"><button type="button" class="eye" data-eye="pw" aria-label="Tampilkan kata sandi"><?= icon('eye', 18) ?></button></div>
    <?= kmn_widget() ?>
    <button class="btn"><?= icon('logout', 18) ?> Masuk</button>
    <p class="note"><a href="<?= e(portal_home()) ?>admin/login.php"><b>Administrator? Masuk ke panel terpadu.</b></a><br>Belum punya akun? <a href="<?= e(url('admin/login.php?tab=daftar')) ?>">Verifikasi KTP</a> untuk mendaftar. Lupa kata sandi? Hubungi administrator.</p>
  </form>

<?php elseif (!$reg): ?>
  <form method="post" autocomplete="off" novalidate>
    <?= csrf_field() ?><input type="hidden" name="do" value="nik"><input type="hidden" name="ktp_ocr_nik" value="">
    <input type="hidden" name="ktp_nama" value=""><input type="hidden" name="ktp_tempat_lahir" value=""><input type="hidden" name="ktp_tgl_lahir" value=""><input type="hidden" name="ktp_jk" value=""><input type="hidden" name="ktp_alamat" value="">
    <h2>Verifikasi KTP</h2><p class="lead">Unggah foto KTP untuk membaca nama, alamat, dan tempat lahir otomatis, lalu periksa NIK.</p>
    <label for="reg-ktp-image">Foto KTP <small>(JPG, PNG, WEBP · maks. 8 MB)</small></label>
    <input class="file" type="file" id="reg-ktp-image" data-ktp-file accept="image/jpeg,image/png,image/webp">
    <p class="hint" data-ktp-status>Foto diproses di browser dan tidak diunggah ke server.</p><p class="hint ok" data-ktp-summary></p>
    <label for="nik">Nomor Induk Kependudukan (16 digit)</label>
    <div class="f"><?= icon('shield', 18) ?><input id="nik" name="nik" inputmode="numeric" maxlength="19" placeholder="3210 •••• •••• ••••" required autofocus value="<?= e(post('nik')) ?>"><span class="cnt" id="nik-c">0/16</span></div>
    <div class="nik-info" id="nik-info" hidden></div>
    <button class="btn"><?= icon('check', 18) ?> Periksa NIK &amp; lanjutkan</button>
    <p class="note">NIK tidak disimpan utuh. Tanpa layanan resmi Dukcapil, ini hanya pemeriksaan format NIK dan pembacaan foto, bukan validasi keaslian KTP. Akun baru perlu disetujui administrator.</p>
  </form>

<?php else: $lock = $reg['via'] === 'dukcapil' && $reg['nama'] !== ''; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="do" value="daftar">
    <h2>Lengkapi profil</h2>
    <div class="who"><span class="av"><?= icon('check', 18) ?></span><div><b>NIK <?= e($reg['mask']) ?> terverifikasi</b><small><?= $reg['via'] === 'dukcapil' ? 'Cocok dengan data kependudukan' : 'Format NIK valid' ?> · <?= e($reg['provinsi']) ?><?= $reg['kab'] ? ' · ' . e($reg['kab']) : '' ?></small></div></div>
    <div class="grid2">
      <div class="span2"><label>Nama lengkap sesuai KTP</label><div class="f plain"><input name="nama" required <?= $lock ? 'readonly' : '' ?> value="<?= $pv('nama', $reg['nama']) ?>"></div></div>
      <div><label>Tempat lahir</label><div class="f plain"><input name="tempat_lahir" value="<?= $pv('tempat_lahir', $reg['tempat_lahir']) ?>"></div></div>
      <div><label>Tanggal lahir <small>(dari NIK)</small></label><div class="f plain"><input type="date" name="tgl_lahir" value="<?= $pv('tgl_lahir', $reg['lahir']) ?>"></div></div>
      <div><label>Jenis kelamin</label><div class="f plain"><select name="jk"><?php foreach (['Laki-laki', 'Perempuan'] as $j): ?><option <?= ($_POST['jk'] ?? $reg['jk']) === $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?></select></div></div>
      <div><label>Telepon / WhatsApp</label><div class="f plain"><input name="telp" inputmode="tel" value="<?= $pv('telp') ?>"></div></div>
      <div class="span2"><label>Alamat</label><div class="f plain"><input name="alamat" placeholder="Jalan, RT/RW, desa, kecamatan" value="<?= $pv('alamat', $reg['alamat']) ?>"></div></div>
      <div class="span2"><label>Jabatan</label><div class="f plain"><input name="jabatan" value="<?= $pv('jabatan') ?>"></div></div>
      <div><label>Nama pengguna</label><div class="f plain"><input name="username" required autocomplete="off" value="<?= $pv('username') ?>"></div></div>
      <div><label>Kata sandi <small>(min. 8)</small></label><div class="f plain"><input type="password" name="password" minlength="8" required autocomplete="new-password"></div></div>
      <div class="span2"><label>Ulangi kata sandi</label><div class="f plain"><input type="password" name="password2" minlength="8" required autocomplete="new-password"></div></div>
    </div>
    <button class="btn"><?= icon('check', 18) ?> Kirim pendaftaran</button>
    <button class="btn ghost" name="do" value="batal" formnovalidate>Ganti NIK</button>
  </form>
<?php endif; ?>
</div></main>
<?php if ($isDaftar && !$reg): ?><script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script><script src="<?= e(url('assets/js/ktp-ocr.js')) ?>?v=1"></script><?php endif; ?>
<script>
(function(){
document.querySelectorAll('[data-eye]').forEach(function(b){b.addEventListener('click',function(){var p=document.getElementById(b.dataset.eye);p.type=p.type==='password'?'text':'password'})});
var i=document.getElementById('nik'),c=document.getElementById('nik-c'),inf=document.getElementById('nik-info');if(!i)return;
var PROV=<?= json_encode(NIK_PROVINSI, JSON_UNESCAPED_UNICODE) ?>;
function dec(d){if(d.length!==16||!PROV[d.substr(0,2)]){inf.hidden=true;return}var dd=+d.substr(6,2),mm=d.substr(8,2),yy=+d.substr(10,2),jk='Laki-laki';if(dd>40){dd-=40;jk='Perempuan'}
var y=yy<=new Date().getFullYear()%100-17?2000+yy:1900+yy;inf.textContent='Terbaca dari NIK: '+jk+' · lahir '+String(dd).padStart(2,'0')+'-'+mm+'-'+y+' · '+PROV[d.substr(0,2)]+(d.substr(0,4)==='3210'?' (Kab. Majalengka)':'');inf.hidden=false}
function f(){var d=i.value.replace(/\D/g,'').slice(0,16);i.value=d.replace(/(\d{4})(?=\d)/g,'$1 ');c.textContent=d.length+'/16';c.classList.toggle('ok',d.length===16);dec(d)}
i.addEventListener('input',f);f();
})();
</script>
</body></html>
