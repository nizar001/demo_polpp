<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/keamanan.php';

// Kunci baru dicoba dulu dengan kotak Google sungguhan, agar kunci salah tidak mengunci semua orang.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = p_in('do');
    if (!p_csrf_ok()) adm_pesan('error', 'Sesi formulir berakhir. Coba lagi.');
    elseif ($do === 'coba') {
        $s = trim(p_in('situs')); $r = trim((string)($_POST['rahasia'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{30,80}$/', $s) || !preg_match('/^[A-Za-z0-9_-]{30,80}$/', $r)) adm_pesan('error', 'Kunci tidak lengkap. Salin utuh dari halaman Google reCAPTCHA.');
        else $_SESSION['captcha_uji'] = [$s, $r, time()];
    } elseif ($do === 'aktifkan') {
        $u = $_SESSION['captcha_uji'] ?? null;
        $token = trim((string)($_POST['g-recaptcha-response'] ?? ''));
        if (!is_array($u) || time() - (int)$u[2] > 900) adm_pesan('error', 'Waktu uji habis. Isi kunci lagi.');
        elseif ($token === '') adm_pesan('error', 'Centang "Saya bukan robot" dulu.');
        else {
            $h = kmn_panggil_google($token, (string)$u[1]);
            if ($h === null) adm_pesan('error', 'Server tidak bisa menghubungi Google. Tanyakan ke penyedia hosting.');
            elseif (empty($h['success'])) adm_pesan('error', 'Google menolak. Periksa Secret Key dan domain yang didaftarkan.');
            elseif (!kmn_simpan_kunci((string)$u[0], (string)$u[1])) adm_pesan('error', 'Berkas portal/data tidak bisa ditulis.');
            else { unset($_SESSION['captcha_uji']); portal_log('captcha-aktif'); adm_pesan('success', 'reCAPTCHA aktif di halaman masuk dan daftar.'); }
        }
    } elseif ($do === 'batal') unset($_SESSION['captcha_uji']);
    elseif ($do === 'matikan') {
        $c = kmn_cfg();
        if (kmn_aktif() && kmn_simpan_kunci('', '', ['situs_simpan' => $c['situs'], 'rahasia_simpan' => $c['rahasia']])) { portal_log('captcha-mati'); adm_pesan('success', 'reCAPTCHA dimatikan. Kunci tetap tersimpan, bisa dinyalakan lagi di halaman ini.'); }
        else adm_pesan('error', 'reCAPTCHA belum dimatikan. Pastikan folder portal/data bisa ditulis.');
    } elseif ($do === 'nyalakan') {
        $x = kmn_berkas();
        if (!empty($x['situs_simpan']) && !empty($x['rahasia_simpan'])) $_SESSION['captcha_uji'] = [$x['situs_simpan'], $x['rahasia_simpan'], time()];
    }
    adm_kembali('admin/captcha.php');
}
$uji = $_SESSION['captcha_uji'] ?? null;
adm_buka('reCAPTCHA', 'captcha', $admin, 'Keamanan', 'Kotak "Saya bukan robot" dari Google pada halaman masuk dan daftar.');
?>
<style>.fk{display:grid;gap:12px;max-width:640px;margin:0 0 28px}.fk label{font-weight:700;font-size:14px}.fk input{width:100%;font:inherit;padding:11px 13px;border-radius:12px;border:1px solid var(--line);background:transparent;color:inherit}.fk .btn{justify-self:start}</style>
<p><b>Status: <?= kmn_aktif() ? 'aktif' : 'belum aktif' ?></b></p>
<?php if (is_array($uji)): ?>
  <form class="fk" method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="aktifkan">
    <p>Centang kotak di bawah untuk memastikan kunci benar. Kalau kotaknya menampilkan galat, tekan Batal.</p>
    <div class="g-recaptcha" data-sitekey="<?= e($uji[0]) ?>"></div>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <button class="btn">Aktifkan reCAPTCHA</button>
  </form>
  <form method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="batal"><button class="btn">Batal</button></form>
<?php else: ?>
  <ol>
    <li>Buka <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener noreferrer">google.com/recaptcha/admin/create</a> dengan akun Google instansi.</li>
    <li>Pilih reCAPTCHA v2, lalu "Saya bukan robot".</li>
    <li>Isi domain situs ini, lalu salin Site Key dan Secret Key ke bawah.</li>
  </ol>
  <form class="fk" method="post" autocomplete="off"><?= p_csrf_field() ?><input type="hidden" name="do" value="coba">
    <label>Site Key<input name="situs" required maxlength="80"></label>
    <label>Secret Key<input name="rahasia" type="password" required maxlength="80" autocomplete="new-password"></label>
    <button class="btn">Coba kunci</button>
  </form>
  <?php if (kmn_aktif()): ?><form method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="matikan"><button class="btn">Matikan reCAPTCHA</button></form>
  <?php elseif (!empty(kmn_berkas()['situs_simpan'])): ?><form method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="nyalakan"><button class="btn">Nyalakan lagi dengan kunci tersimpan</button></form><?php endif; ?>
<?php endif; ?>
<?php adm_tutup();
