<?php
declare(strict_types=1);
define('NO_INSTALL_CHECK', true);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/schema.php';

$err = '';
$done = null;

$checks = [
    ['PHP 8.1 atau lebih baru (terdeteksi ' . PHP_VERSION . ')', PHP_VERSION_ID >= 80100],
    ['Ekstensi PDO MySQL atau SQLite', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite')],
    ['Ekstensi ZIP (untuk Excel & Word)', class_exists('ZipArchive')],
    ['Ekstensi mbstring', extension_loaded('mbstring')],
    ['Ekstensi DOM & SimpleXML', class_exists('DOMDocument') && function_exists('simplexml_load_string')],
    ['Folder aplikasi bisa ditulis (config.local.php)', is_writable(APP_ROOT)],
    ['Folder storage bisa ditulis', is_writable(APP_ROOT . '/storage')],
    ['Folder uploads bisa ditulis', is_writable(APP_ROOT . '/uploads')],
];
$ready = !in_array(false, array_column($checks, 1), true);

if (INSTALLED) {
    $done = 'sudah';
} elseif (is_post() && $ready) {
    csrf_check();
    try {
        $driver = post('driver') === 'sqlite' ? 'sqlite' : 'mysql';
        $nama = post('nama'); $user = strtolower(post('username')); $pw = (string)($_POST['password'] ?? '');
        if ($nama === '' || !preg_match('/^[a-z0-9._-]{3,30}$/', $user)) throw new RuntimeException('Nama lengkap wajib diisi dan nama pengguna 3–30 karakter (huruf kecil, angka, titik, strip).');
        if (strlen($pw) < 8) throw new RuntimeException('Kata sandi admin minimal 8 karakter.');
        if ($pw !== (string)($_POST['password2'] ?? '')) throw new RuntimeException('Pengulangan kata sandi tidak sama.');
        $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];

        if ($driver === 'mysql') {
            if (!extension_loaded('pdo_mysql')) throw new RuntimeException('Ekstensi pdo_mysql belum aktif di PHP Anda.');
            $host = post('host', 'localhost'); $name = post('dbname'); $du = post('dbuser'); $dp = (string)($_POST['dbpass'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new RuntimeException('Nama database hanya boleh huruf, angka, dan garis bawah.');
            try {
                $root = new PDO("mysql:host=$host;charset=utf8mb4", $du, $dp, $opt);
                $root->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (PDOException $e) { /* mungkin tidak punya hak membuat database; coba sambung langsung */ }
            try {
                $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $du, $dp, $opt);
            } catch (PDOException $e) {
                throw new RuntimeException('Tidak bisa terhubung ke MySQL: ' . $e->getMessage());
            }
            $pdo->exec("SET time_zone = '+07:00'");
            $cfg = ['driver' => 'mysql', 'host' => $host, 'name' => $name, 'user' => $du, 'pass' => $dp];
        } else {
            if (!extension_loaded('pdo_sqlite')) throw new RuntimeException('Ekstensi pdo_sqlite belum aktif di PHP Anda.');
            $path = APP_ROOT . '/storage/sipraja.sqlite';
            $pdo = new PDO('sqlite:' . $path, null, null, $opt);
            $cfg = ['driver' => 'sqlite', 'sqlite_path' => $path];
        }
        try {
            if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
                throw new RuntimeException('Database ini sudah berisi data pengguna. Gunakan database kosong agar data lama tidak tertimpa.');
            }
        } catch (PDOException $e) { /* tabel belum ada: normal */ }

        foreach (schema_sql($driver) as $sql) $pdo->exec($sql);
        $accounts = seed_all($pdo, ['nama' => $nama, 'username' => $user, 'password' => $pw], isset($_POST['demo']));
        foreach (['storage/private', 'storage/tmp', 'uploads/logo', 'uploads/foto', 'uploads/berita'] as $d) {
            if (!is_dir(APP_ROOT . '/' . $d)) @mkdir(APP_ROOT . '/' . $d, 0755, true);
        }
        if (file_put_contents(APP_ROOT . '/config.local.php', "<?php\nreturn " . var_export($cfg, true) . ";\n") === false) {
            throw new RuntimeException('Gagal menulis config.local.php. Periksa izin folder.');
        }
        file_put_contents(APP_ROOT . '/storage/installed.lock', date('c'));
        $done = ['accounts' => $accounts, 'admin' => $user];
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

echo head_common('Instalasi · ' . APP_NAME, 'app.css');
?>
<body class="auth-body">
<div class="install">
  <div class="install-card">
    <div class="install-head">
      <img src="<?= e(url('assets/img/logo.png')) ?>" alt="Logo">
      <div><h1>Pasang <?= APP_NAME ?></h1><p>Website &amp; Sistem Persuratan Satpol PP Kabupaten Majalengka</p></div>
    </div>

<?php if ($done === 'sudah'): ?>
    <div class="alert a-ok"><?= icon('check', 18) ?><span>Sistem sudah terpasang. Untuk memasang ulang, hapus <code>config.local.php</code> dan <code>storage/installed.lock</code> (data lama tidak ikut terhapus).</span></div>
    <a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Ke halaman login</a>

<?php elseif (is_array($done)): ?>
    <div class="alert a-ok"><?= icon('check', 18) ?><span><b>Instalasi berhasil.</b> Silakan masuk dengan akun admin yang tadi Anda buat (<code><?= e($done['admin']) ?></code>).</span></div>
    <?php if ($done['accounts']): ?>
      <h3 class="mt">Akun contoh (catat sekarang, tidak ditampilkan lagi)</h3>
      <div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>Peran</th><th>Username</th><th>Kata sandi</th></tr></thead><tbody>
      <?php foreach ($done['accounts'] as $a): ?><tr><td><?= e($a['nama']) ?></td><td><?= e(ROLE_LABEL[$a['role']]) ?></td><td><code><?= e($a['username']) ?></code></td><td><code><?= e($a['password']) ?></code></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <p class="hint">Akun dan data contoh bisa dihapus kapan saja lewat menu Pengguna dan Pengaturan &rarr; Kosongkan data.</p>
    <?php endif; ?>
    <div class="alert a-warn mt"><?= icon('alert', 18) ?><span>Demi keamanan, <b>hapus berkas <code>install.php</code></b> dari server setelah selesai.</span></div>
    <a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Masuk ke panel admin <?= icon('arrow', 16) ?></a>

<?php else: ?>
    <h3>1. Pemeriksaan server</h3>
    <ul class="checks"><?php foreach ($checks as [$t, $ok]): ?><li class="<?= $ok ? 'ok' : 'no' ?>"><?= icon($ok ? 'check' : 'x', 16) ?> <?= e($t) ?></li><?php endforeach; ?></ul>
    <?php if (!$ready): ?><div class="alert a-err"><?= icon('alert', 18) ?><span>Perbaiki item bertanda silang terlebih dahulu, lalu muat ulang halaman ini.</span></div><?php endif; ?>
    <?php if ($err): ?><div class="alert a-err"><?= icon('alert', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>

    <form method="post" class="form" autocomplete="off">
      <?= csrf_field() ?>
      <h3>2. Database</h3>
      <div class="seg" id="seg">
        <label><input type="radio" name="driver" value="mysql" <?= post('driver', 'mysql') === 'mysql' ? 'checked' : '' ?>> <b>MySQL / MariaDB</b><small>Disarankan untuk dipakai sehari-hari (XAMPP, hosting)</small></label>
        <label><input type="radio" name="driver" value="sqlite" <?= post('driver') === 'sqlite' ? 'checked' : '' ?>> <b>Mode coba (SQLite)</b><small>Tanpa MySQL, cocok untuk mencoba dulu</small></label>
      </div>
      <div class="grid2" id="mysql-box">
        <div><label class="lbl">Host</label><input class="inp" name="host" value="<?= e(post('host', 'localhost')) ?>"></div>
        <div><label class="lbl">Nama database</label><input class="inp" name="dbname" value="<?= e(post('dbname', 'satpolpp_majalengka')) ?>"></div>
        <div><label class="lbl">Pengguna database</label><input class="inp" name="dbuser" value="<?= e(post('dbuser', 'root')) ?>"></div>
        <div><label class="lbl">Kata sandi database</label><input class="inp" type="password" name="dbpass" placeholder="(kosongkan jika XAMPP bawaan)"></div>
      </div>
      <h3>3. Akun administrator</h3>
      <div class="grid2">
        <div><label class="lbl">Nama lengkap</label><input class="inp" name="nama" required value="<?= e(post('nama')) ?>"></div>
        <div><label class="lbl">Nama pengguna</label><input class="inp" name="username" required value="<?= e(post('username', 'admin')) ?>"></div>
        <div><label class="lbl">Kata sandi (min. 8 karakter)</label><input class="inp" type="password" name="password" required minlength="8"></div>
        <div><label class="lbl">Ulangi kata sandi</label><input class="inp" type="password" name="password2" required minlength="8"></div>
      </div>
      <label class="check mt"><input type="checkbox" name="demo" value="1" <?= is_post() ? (isset($_POST['demo']) ? 'checked' : '') : 'checked' ?>> Isi dengan <b>data contoh</b> (surat, pengaduan, personel, berita) supaya langsung bisa dicoba</label>
      <button class="btn btn-primary btn-lg mt" <?= $ready ? '' : 'disabled' ?>>Pasang sekarang <?= icon('arrow', 18) ?></button>
    </form>
<?php endif; ?>
  </div>
</div>
<script>
(function(){var r=document.querySelectorAll('input[name=driver]'),b=document.getElementById('mysql-box');
function u(){var s=document.querySelector('input[name=driver]:checked');if(b&&s)b.style.display=s.value==='mysql'?'':'none'}
r.forEach(function(x){x.addEventListener('change',u)});u();})();
</script>
</body></html>
