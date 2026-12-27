<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../portal/keamanan.php';

if (current_user()) {
    $cu = current_user();
    if (($cu['role'] ?? '') === 'admin') { header('Location: ' . portal_home() . 'admin/login.php'); exit; }
    redirect('admin/index.php');
}

$err = ''; $info = '';
$tab = get('tab') === 'daftar' ? 'daftar' : 'masuk';
$reg = $_SESSION['reg'] ?? null;
if (is_array($reg) && time() - (int)$reg['at'] > 1800) { unset($_SESSION['reg']); $reg = null; }

/* ---------- Verifikasi KTP -> pendaftaran akun pegawai ---------- */
if (is_post() && in_array(post('do'), ['nik', 'daftar', 'batal'], true)) {
    csrf_check(); $tab = 'daftar';
    if (post('do') === 'batal') { unset($_SESSION['reg']); redirect('login.php?tab=daftar'); }
    if (post('do') === 'nik') {
        [$okN, $res] = nik_verify(post('nik'));
        if ($okN) {
            $ocrNik = nik_clean(post('ktp_ocr_nik'));
            if ($ocrNik !== '' && !hash_equals($res['nik'], $ocrNik)) {
                $err = 'NIK yang terbaca dari foto berbeda dengan NIK yang diverifikasi. Periksa foto atau nomor NIK.';
            } elseif (val('SELECT 1 FROM users WHERE nik_hash=?', [$res['hash']])) {
                $err = 'NIK ini sudah terdaftar. Silakan masuk dengan nama pengguna dan kata sandi Anda.';
            } else {
                if ($res['via'] !== 'dukcapil') {
                    $res['nama'] = trim(post('ktp_nama'));
                    $res['tempat_lahir'] = trim(post('ktp_tempat_lahir'));
                    $res['alamat'] = trim(post('ktp_alamat'));
                } else {
                    if ($res['nama'] === '') $res['nama'] = trim(post('ktp_nama'));
                    if ($res['tempat_lahir'] === '') $res['tempat_lahir'] = trim(post('ktp_tempat_lahir'));
                    if ($res['alamat'] === '') $res['alamat'] = trim(post('ktp_alamat'));
                }
                if (mb_strlen($res['nama']) > 120) $res['nama'] = mb_substr($res['nama'], 0, 120);
                if (mb_strlen($res['tempat_lahir']) > 80) $res['tempat_lahir'] = mb_substr($res['tempat_lahir'], 0, 80);
                if (mb_strlen($res['alamat']) > 255) $res['alamat'] = mb_substr($res['alamat'], 0, 255);
                $res['at'] = time(); $_SESSION['reg'] = $reg = $res; unset($res['nik']);
            }
        } else $err = $res;
    }
    if (post('do') === 'daftar' && $reg) {
        try {
            $nama = trim(post('nama')); $user = strtolower(post('username')); $pw = (string)($_POST['password'] ?? '');
            if ($reg['via'] === 'dukcapil' && $reg['nama'] !== '') $nama = $reg['nama'];
            if (mb_strlen($nama) < 3 || !preg_match("/^[\p{L}][\p{L}\s.,'\-]+$/u", $nama)) throw new RuntimeException('Nama lengkap wajib diisi sesuai KTP (huruf saja).');
            if (!preg_match('/^[a-z0-9._-]{3,30}$/', $user)) throw new RuntimeException('Nama pengguna 3–30 karakter (huruf kecil, angka, titik, strip).');
            if (val('SELECT 1 FROM users WHERE username=?', [$user])) throw new RuntimeException('Nama pengguna sudah dipakai.');
            if (strlen($pw) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
            if ($pw !== (string)($_POST['password2'] ?? '')) throw new RuntimeException('Ulangi kata sandi tidak sama.');
            if (val('SELECT 1 FROM users WHERE nik_hash=?', [$reg['hash']])) throw new RuntimeException('NIK ini sudah terdaftar.');
            if ((int)val("SELECT COUNT(*) FROM log_aktivitas WHERE aksi='Pendaftaran pegawai' AND ip=? AND created_at>?", [client_ip(), date('Y-m-d H:i:s', time() - 3600)]) >= 3) throw new RuntimeException('Terlalu banyak pendaftaran dari perangkat ini. Coba lagi nanti.');
            $lahir = post('tgl_lahir'); if ($lahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $lahir)) $lahir = $reg['lahir'];
            insert('users', ['nama' => mb_convert_case(mb_strtolower($nama), MB_CASE_TITLE, 'UTF-8'), 'username' => $user, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'staf',
                'jabatan' => post('jabatan'), 'telp' => post('telp'), 'aktif' => 0, 'menunggu' => 1, 'nik_hash' => $reg['hash'], 'nik_mask' => $reg['mask'],
                'tempat_lahir' => post('tempat_lahir'), 'tgl_lahir' => $lahir ?: $reg['lahir'], 'jk' => in_array(post('jk'), ['Laki-laki', 'Perempuan'], true) ? post('jk') : $reg['jk'],
                'alamat' => post('alamat'), 'created_at' => now()]);
            log_act('Pendaftaran pegawai', $user . ' · ' . $reg['mask']);
            unset($_SESSION['reg']); $reg = null; $tab = 'masuk';
            $info = 'Pendaftaran berhasil. Akun Anda akan aktif setelah disetujui administrator.';
        } catch (Throwable $e) { $err = $e->getMessage(); }
    }
}
if (is_post() && !in_array(post('do'), ['nik', 'daftar', 'batal'], true)) {
    csrf_check(); $tab = 'masuk';
    $uname = strtolower(trim(post('username')));
    if (preg_match('/^[\d\s.\-]{16,24}$/', $uname) && strlen(nik_clean($uname)) === 16) $uname = nik_clean($uname);
    // Gerbang: batas laju per IP dan captcha (portal/keamanan.php). Cabang NIK dan pendaftaran tidak diubah.
    [$gerbang, $err] = kmn_gerbang_login(); $ok = false;
    if ($gerbang) { [$ok, $err] = attempt_login($uname, (string)($_POST['password'] ?? '')); if (!$ok) kmn_gagal_login(); }
    if ($ok) {
        log_act('Login', 'Masuk ke sistem');
        $to = (string)($_SESSION['after_login'] ?? '');
        unset($_SESSION['after_login']);
        if ($to !== '' && str_starts_with($to, BASE_URL . '/') && !str_starts_with($to, '//') && !str_contains($to, 'logout.php')) {
            header('Location: ' . $to);
            exit;
        }
        redirect('admin/index.php');
    }
}
$s = settings();
echo head_common('Masuk · ' . APP_NAME, 'app.css');
?>
<body class="auth-body">
<div class="auth">
  <section class="auth-side">
    <div class="auth-glow"></div>
    <a class="auth-back" href="<?= e(portal_home()) ?>"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></i><span>Kembali ke Beranda</span></a>
    <div class="auth-hero">
      <img src="<?= e(url('assets/img/logo.png')) ?>" alt="Logo Satpol PP">
      <h1><?= APP_NAME ?></h1>
      <p><?= e(APP_TAGLINE) ?></p>
      <p class="auth-sub"><?= e($s['instansi_nama'] ?? '') ?><br><?= e($s['pemda'] ?? '') ?></p>
    </div>
    <ul class="auth-feats">
      <li><?= icon('inbox', 18) ?> Surat masuk, disposisi &amp; arsip digital</li>
      <li><?= icon('edit', 18) ?> Buat surat, cetak, dan bagikan lewat WhatsApp</li>
      <li><?= icon('table', 18) ?> Mail merge Word &times; Excel sekali klik</li>
    </ul>
    <div class="auth-foot"><small class="auth-motto"><?= e($s['motto'] ?? 'Praja Wibawa') ?></small><small class="auth-copy">&copy; <?= date('Y') ?> <?= e($s['pemda'] ?? 'Pemerintah Kabupaten Majalengka') ?></small></div>
  </section>
  <section class="auth-form">
    <div class="auth-wrap">
    <div class="auth-tabs" role="tablist"><a href="<?= e(url('login.php')) ?>" class="<?= $tab === 'masuk' ? 'on' : '' ?>" role="tab"><?= icon('logout', 16) ?> Masuk</a><a href="<?= e(url('login.php?tab=daftar')) ?>" class="<?= $tab === 'daftar' ? 'on' : '' ?>" role="tab"><?= icon('shield', 16) ?> Verifikasi KTP</a></div>
    <?php if ($tab === 'daftar'): ?>
    <?php if (!$reg): ?>
    <form method="post" class="auth-box" autocomplete="off" novalidate>
      <?= csrf_field() ?><input type="hidden" name="do" value="nik"><input type="hidden" name="ktp_ocr_nik" value="">
      <h2>Verifikasi KTP</h2>
      <p class="muted">Unggah foto KTP untuk membaca nama, alamat, dan tempat lahir secara otomatis, lalu masukkan/periksa NIK.</p>
      <?php if ($err): ?><div class="alert a-err"><?= icon('alert', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>
      <label class="lbl" for="reg-ktp-image">Foto KTP (JPG, PNG, WEBP; maksimal 8 MB)</label>
      <input class="inp" type="file" id="reg-ktp-image" data-ktp-file accept="image/jpeg,image/png,image/webp">
      <p class="muted small" data-ktp-status>Foto diproses di browser dan tidak diunggah ke server.</p><p class="muted small" data-ktp-summary></p>
      <input type="hidden" name="ktp_nama" value=""><input type="hidden" name="ktp_tempat_lahir" value=""><input type="hidden" name="ktp_tgl_lahir" value=""><input type="hidden" name="ktp_jk" value=""><input type="hidden" name="ktp_alamat" value="">
      <label class="lbl" for="nik">Nomor Induk Kependudukan (16 digit)</label>
      <div class="nik-field"><input class="inp" id="nik" name="nik" inputmode="numeric" maxlength="19" placeholder="3210 •••• •••• ••••" required autofocus value="<?= e(post('nik')) ?>"><span class="nik-count" id="nik-c">0/16</span></div>
      <div class="nik-info" id="nik-info" hidden></div>
      <button class="btn btn-primary btn-lg block mt"><?= icon('check', 18) ?> Periksa NIK &amp; lanjutkan</button>
      <p class="muted small mt">NIK tidak disimpan utuh. Tanpa layanan resmi Dukcapil, ini hanya pemeriksaan format NIK dan pembacaan foto, bukan validasi keaslian KTP. Akun baru perlu disetujui administrator.</p>
    </form>
    <?php else: ?>
    <form method="post" class="auth-box wide" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="do" value="daftar">
      <h2>Lengkapi profil</h2>
      <div class="who"><span class="av"><?= icon('check', 18) ?></span><div><b>NIK <?= e($reg['mask']) ?> terverifikasi</b><small><?= $reg['via'] === 'dukcapil' ? 'Cocok dengan data kependudukan' : 'Format NIK valid' ?> &middot; <?= e($reg['provinsi']) ?><?= $reg['kab'] ? ' &middot; ' . e($reg['kab']) : '' ?></small></div></div>
      <?php if ($err): ?><div class="alert a-err"><?= icon('alert', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>
      <?php $lock = $reg['via'] === 'dukcapil' && $reg['nama'] !== ''; $pv = fn(string $k, string $d = '') => e($_POST[$k] ?? $d); ?>
      <div class="grid2">
        <div class="field span2"><label class="lbl">Nama lengkap sesuai KTP</label><input class="inp" name="nama" required <?= $lock ? 'readonly' : '' ?> value="<?= $pv('nama', $reg['nama']) ?>"></div>
        <div class="field"><label class="lbl">Tempat lahir</label><input class="inp" name="tempat_lahir" value="<?= $pv('tempat_lahir', $reg['tempat_lahir']) ?>"></div>
        <div class="field"><label class="lbl">Tanggal lahir <small>(dari NIK)</small></label><input class="inp" type="date" name="tgl_lahir" value="<?= $pv('tgl_lahir', $reg['lahir']) ?>"></div>
        <div class="field"><label class="lbl">Jenis kelamin</label><select class="inp" name="jk"><?php foreach (['Laki-laki', 'Perempuan'] as $j): ?><option <?= ($_POST['jk'] ?? $reg['jk']) === $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?></select></div>
        <div class="field"><label class="lbl">Telepon / WhatsApp</label><input class="inp" name="telp" inputmode="tel" value="<?= $pv('telp') ?>"></div>
        <div class="field span2"><label class="lbl">Alamat</label><input class="inp" name="alamat" placeholder="Jalan, RT/RW, desa, kecamatan" value="<?= $pv('alamat', $reg['alamat']) ?>"></div>
        <div class="field span2"><label class="lbl">Jabatan</label><input class="inp" name="jabatan" value="<?= $pv('jabatan') ?>"></div>
        <div class="field"><label class="lbl">Nama pengguna</label><input class="inp" name="username" required autocomplete="off" value="<?= $pv('username') ?>"></div>
        <div class="field"><label class="lbl">Kata sandi <small>(min. 8)</small></label><input class="inp" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
        <div class="field span2"><label class="lbl">Ulangi kata sandi</label><input class="inp" type="password" name="password2" minlength="8" required autocomplete="new-password"></div>
      </div>
      <button class="btn btn-primary btn-lg block mt"><?= icon('check', 18) ?> Kirim pendaftaran</button>
      <button class="btn btn-ghost block mt" name="do" value="batal" formnovalidate>Ganti NIK</button>
    </form>
    <?php endif; ?>
    <?php else: ?>
    <form method="post" action="<?= e(url('login.php')) ?>" class="auth-box" autocomplete="on">
      <?= csrf_field() ?>
      <h2>Selamat datang</h2>
      <p class="muted">Masuk dengan nama pengguna atau NIK, lalu kata sandi.</p>
      <?php if ($info): ?><div class="alert a-ok"><?= icon('check', 18) ?><span><?= e($info) ?></span></div><?php endif; ?>
      <?php if ($err): ?><div class="alert a-err"><?= icon('alert', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>
      <label class="lbl">Nama pengguna / NIK</label>
      <div class="inp-ic"><?= icon('user', 18) ?><input class="inp" name="username" autofocus required autocomplete="username" value="<?= e(post('username')) ?>"></div>
      <label class="lbl mt">Kata sandi</label>
      <div class="inp-ic"><?= icon('key', 18) ?><input class="inp" type="password" name="password" id="pw" required autocomplete="current-password">
        <button type="button" class="eye" id="pw-eye" aria-label="Tampilkan kata sandi"><?= icon('eye', 18) ?></button></div>
      <?= kmn_widget() ?>
      <button class="btn btn-primary btn-lg block mt"><?= icon('logout', 18) ?> Masuk</button>
      <p class="muted small mt"><a href="<?= e(portal_home()) ?>admin/login.php"><b>Administrator? Masuk ke panel terpadu.</b></a><br>Belum punya akun? <a href="<?= e(url('login.php?tab=daftar')) ?>"><b>Verifikasi KTP</b></a> untuk mendaftar. Lupa kata sandi? Hubungi administrator.</p>
    </form>
    <?php endif; ?>
    </div>
  </section>
</div>
<?php if ($tab === 'daftar' && !$reg): ?><script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script><script src="<?= e(url('assets/js/ktp-ocr.js')) ?>?v=<?= APP_VERSION ?>"></script><?php endif; ?>
<script>
(function(){var i=document.getElementById('nik'),c=document.getElementById('nik-c'),inf=document.getElementById('nik-info');if(!i)return;
var PROV=<?= json_encode(NIK_PROVINSI, JSON_UNESCAPED_UNICODE) ?>;
function dec(d){if(d.length!==16||!PROV[d.substr(0,2)]){inf.hidden=true;return}var dd=+d.substr(6,2),mm=d.substr(8,2),yy=+d.substr(10,2),jk='Laki-laki';if(dd>40){dd-=40;jk='Perempuan'}
var y=yy<=new Date().getFullYear()%100-17?2000+yy:1900+yy;inf.textContent='Terbaca dari NIK: '+jk+' · lahir '+String(dd).padStart(2,'0')+'-'+mm+'-'+y+' · '+PROV[d.substr(0,2)]+(d.substr(0,4)==='3210'?' (Kab. Majalengka)':'');inf.hidden=false}
function f(){var d=i.value.replace(/\D/g,'').slice(0,16);i.value=d.replace(/(\d{4})(?=\d)/g,'$1 ');c.textContent=d.length+'/16';c.classList.toggle('ok',d.length===16);dec(d)}
i.addEventListener('input',f);f()})();
var eye=document.getElementById('pw-eye');if(eye)eye.addEventListener('click',function(){var p=document.getElementById('pw');p.type=p.type==='password'?'text':'password'});
try{var t=localStorage.getItem('theme');if(t)document.documentElement.setAttribute('data-theme',t)}catch(e){}
</script>
</body></html>
