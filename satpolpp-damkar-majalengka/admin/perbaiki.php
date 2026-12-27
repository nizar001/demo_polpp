<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require __DIR__ . '/_shell.php';
require_once __DIR__ . '/../satpolpp/includes/schema.php';

/** Terjemahkan pesan error teknis MySQL menjadi kalimat yang bisa dipahami dan langkah perbaikannya. */
function adm_explain_db(string $raw): array {
    if ($raw === '') return ['', ''];
    if (stripos($raw, 'Unknown database') !== false) {
        return ['Database belum dibuat di MySQL.', 'create'];
    }
    if (stripos($raw, 'Connection refused') !== false || stripos($raw, 'No such file') !== false || stripos($raw, 'HY000] [2002]') !== false || stripos($raw, 'getaddrinfo') !== false) {
        return ['MySQL belum menyala. Buka Laragon atau XAMPP, lalu tekan Start pada MySQL.', 'mysql'];
    }
    if (stripos($raw, 'Access denied') !== false) {
        return ['Nama pengguna atau kata sandi MySQL salah. Cocokkan dengan isi file satpolpp/config.local.php.', 'config'];
    }
    if (stripos($raw, 'could not find driver') !== false) {
        return ['Ekstensi pdo_mysql belum aktif di PHP. Aktifkan di php.ini lalu mulai ulang server.', 'ext'];
    }
    return ['Koneksi gagal: ' . $raw, 'config'];
}

function adm_writable(string $rel): bool {
    $p = PORTAL_ROOT . '/' . $rel;
    if (!is_dir($p)) @mkdir($p, 0755, true);
    return is_dir($p) && is_writable($p);
}

/** Buat database + tabel Satpol PP memakai isi satpolpp/config.local.php. Mengembalikan pesan hasil. */
function adm_create_satpol(array $admin, string $username, string $password): string {
    $f = PORTAL_ROOT . '/satpolpp/config.local.php';
    $cfg = is_file($f) ? (require $f) : [];
    if (!is_array($cfg) || ($cfg['driver'] ?? 'mysql') !== 'mysql') {
        throw new RuntimeException('Satpol PP memakai SQLite, bukan MySQL. Tidak ada yang perlu dibuat.');
    }
    $host = (string)($cfg['host'] ?? 'localhost'); $name = (string)($cfg['name'] ?? ''); $user = (string)($cfg['user'] ?? ''); $pass = (string)($cfg['pass'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new RuntimeException('Nama database di config.local.php tidak valid.');
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) throw new RuntimeException('Ekstensi pdo_mysql belum aktif di PHP.');
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5];
    try {
        $root = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, $opt);
        $root->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, $opt);
    } catch (PDOException $e) {
        [$why] = adm_explain_db($e->getMessage());
        throw new RuntimeException($why ?: $e->getMessage());
    }
    foreach (schema_sql('mysql') as $sql) $pdo->exec($sql);

    // Pengaturan bawaan (tpl_ver dilewati supaya templat surat dibuat oleh aplikasi Satpol PP sendiri).
    $ins = $pdo->prepare('INSERT IGNORE INTO settings (k,v) VALUES (?,?)');
    foreach (default_settings() as $k => $v) if ($k !== 'tpl_ver') $ins->execute([$k, (string)$v]);

    // Pindahkan data yang sempat tersimpan di penyimpanan lokal cadangan (profil Linmas, agenda, akun portal).
    $moved = 0;
    if ($lp = portal_local_pdo()) {
        try {
            $up = $pdo->prepare('REPLACE INTO settings (k,v) VALUES (?,?)');
            foreach ($lp->query('SELECT k,v FROM settings')->fetchAll() as $r) { $up->execute([$r['k'], $r['v']]); $moved++; }
        } catch (Throwable $e) {}
    }

    // Akun operator Satpol PP untuk modul operasional yang masih dipakai.
    $n = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $akun = '';
    if ($n === 0) {
        $username = strtolower($username);
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $username)) throw new RuntimeException('Nama pengguna 3–30 karakter: huruf kecil, angka, titik, garis bawah, atau strip.');
        if (strlen($password) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
        $st = $pdo->prepare("INSERT INTO users (nama,username,password,role,jabatan,aktif,created_at) VALUES (?,?,?,'admin','Administrator Sistem',1,?)");
        $st->execute([(string)$admin['nama'], $username, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
        $akun = ' Akun admin Satpol PP dibuat dengan nama pengguna “' . $username . '”.';
    }
    @file_put_contents(PORTAL_ROOT . '/satpolpp/storage/installed.lock', date('c'));
    return 'Database Satpol PP “' . $name . '” sudah dibuat dan siap dipakai.' . $akun . ($moved ? ' Data cadangan lokal ikut dipindahkan.' : '');
}

$errors = []; $flash = $_SESSION['perbaiki_flash'] ?? ''; unset($_SESSION['perbaiki_flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.';
    } elseif (p_in('aksi') === 'buat_satpol') {
        try {
            $_SESSION['perbaiki_flash'] = adm_create_satpol($admin, p_in('username'), (string)($_POST['password'] ?? ''));
            header('Location: ' . purl('admin/perbaiki.php')); exit;
        } catch (Throwable $e) { $errors[] = $e->getMessage(); }
    }
}

// ---- Pemeriksaan ----
$checks = [];
$spOk = unit_pdo('satpolpp') !== null;
$spRaw = unit_last_error('satpolpp');
[$spWhy, $spFix] = adm_explain_db($spRaw);
$checks[] = ['Database Satpol PP', $spOk, $spOk ? 'Tersambung. Berita dan personel Satpol PP bisa dikelola.' : $spWhy, $spFix, 'Dipakai untuk data personel, profil Satpol PP, dan pengaturan portal.'];
$dkOk = unit_pdo('damkar') !== null;
$dkRaw = unit_last_error('damkar');
[$dkWhy, $dkFix] = adm_explain_db($dkRaw);
$dkHelp = $dkFix === 'create' ? 'Buka phpMyAdmin, buat database kosong “' . p_damkar_cfg()['name'] . '”, lalu Import file damkar/database.sql.' : $dkWhy;
$checks[] = ['Database Damkar', $dkOk, $dkOk ? 'Tersambung. Berita, galeri, dan pos Damkar bisa dikelola.' : $dkHelp, $dkOk ? '' : 'manual', 'Dipakai untuk berita, galeri, personel, dan pos pemadam.'];
$folders = ['satpolpp/storage' => 'penyimpanan berkas privat', 'satpolpp/uploads' => 'foto berita Satpol PP', 'damkar/uploads' => 'foto berita dan galeri Damkar', 'portal/cache' => 'cache cuaca'];
$badFolders = [];
foreach ($folders as $rel => $label) if (!adm_writable($rel)) $badFolders[] = $rel . ' (' . $label . ')';
$checks[] = ['Folder penyimpanan', !$badFolders, $badFolders ? 'Folder ini belum bisa ditulis: ' . implode(', ', $badFolders) . '. Atur izin folder menjadi bisa ditulis (chmod 755/775 atau Properties → Security di Windows).' : 'Semua folder foto dan berkas bisa ditulis. Unggah foto akan berhasil.', $badFolders ? 'manual' : '', 'Dipakai saat mengunggah foto dan menyimpan berkas.'];
$extNeed = ['pdo_mysql' => 'koneksi MySQL', 'mbstring' => 'teks Indonesia', 'zip' => 'ekspor Word/Excel', 'dom' => 'dokumen Word', 'fileinfo' => 'cek jenis foto'];
$extBad = [];
foreach ($extNeed as $x => $why) if (!extension_loaded($x)) $extBad[] = $x . ' (' . $why . ')';
$checks[] = ['Ekstensi PHP', !$extBad, $extBad ? 'Belum aktif: ' . implode(', ', $extBad) . '. Aktifkan di php.ini (hapus tanda “;” di depan baris extension=…) lalu mulai ulang Apache.' : 'Semua ekstensi PHP yang dibutuhkan aktif.', $extBad ? 'ext' : '', 'Dibutuhkan agar semua fitur berjalan.'];
$locAktif = !$spOk && portal_local_pdo() !== null;
$masalah = count(array_filter($checks, static fn($c) => !$c[1]));

$GLOBALS['adm_active'] = 'perbaiki';
adm_head('Cek & Perbaiki', 'Kesehatan website', 'Cek & perbaiki.', 'Halaman ini memeriksa apakah website siap dipakai. Kalau ada yang bermasalah, penjelasan dan tombol perbaikannya ada di bawah.');
?>
<?php if ($flash !== ''): ?><div class="admin-alert success"><?= e($flash) ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="admin-alert error"><?= e($er) ?></div><?php endforeach; ?>

<div class="health-summary <?= $masalah ? 'bad' : 'good' ?>">
  <span class="health-mark"><?= $masalah ? '!' : '✓' ?></span>
  <div><b><?= $masalah ? $masalah . ' hal perlu diperbaiki' : 'Semuanya berjalan normal' ?></b><small><?= $masalah ? 'Perbaiki dari atas ke bawah. Setelah selesai, muat ulang halaman ini.' : 'Anda bisa langsung mengelola berita, galeri, dan data lainnya.' ?></small></div>
  <a class="visit-site secondary" href="<?= e(purl('admin/perbaiki.php')) ?>">Periksa ulang</a>
</div>

<section class="health-list">
<?php foreach ($checks as [$judul, $ok, $teks, $fix, $guna]): ?>
  <article class="health-item <?= $ok ? 'ok' : 'warn' ?>">
    <span class="health-dot" aria-hidden="true"><?= $ok ? '✓' : '!' ?></span>
    <div class="health-body">
      <h3><?= e($judul) ?> <small><?= $ok ? 'Normal' : 'Perlu diperbaiki' ?></small></h3>
      <p><?= e($teks) ?></p>
      <p class="health-use"><?= e($guna) ?></p>

      <?php if ($judul === 'Database Satpol PP' && !$ok && $fix === 'create'): ?>
        <form method="post" class="fix-form">
          <?= p_csrf_field() ?><input type="hidden" name="aksi" value="buat_satpol">
          <p class="fix-intro"><b>Perbaikan otomatis.</b> Tombol ini membuat database dan semua tabel Satpol PP, lalu membuat satu akun admin untuk menu Satpol PP. Data lain tidak diubah.</p>
          <div class="fix-grid">
            <div><label for="fu">Nama pengguna admin Satpol PP</label><input id="fu" name="username" value="<?= e(strtolower(preg_replace('/[^A-Za-z0-9._-]+/', '', (string)($admin['username'] ?? 'admin')) ?: 'admin')) ?>" autocomplete="username" required></div>
            <div><label for="fp">Kata sandi baru (min. 8 karakter)</label><input id="fp" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
          </div>
          <button class="primary-submit fix-btn" type="submit">Buat database Satpol PP sekarang <span>→</span></button>
        </form>
      <?php elseif (!$ok && $fix === 'mysql'): ?>
        <ol class="fix-steps"><li>Buka aplikasi <b>Laragon</b> atau <b>XAMPP</b>.</li><li>Tekan <b>Start</b> pada MySQL.</li><li>Kembali ke sini, tekan <b>Periksa ulang</b>.</li></ol>
      <?php elseif (!$ok && $fix === 'config'): ?>
        <p class="fix-intro">Buka file <code>satpolpp/config.local.php</code> dan samakan <code>host</code>, <code>name</code>, <code>user</code>, <code>pass</code> dengan MySQL Anda.</p>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</section>

<?php if ($locAktif): ?>
<div class="admin-alert"><b>Mode cadangan aktif.</b> Selama database Satpol PP belum tersambung, profil Linmas, agenda, dan akun admin portal disimpan sementara di penyimpanan lokal website. Setelah database dibuat, data itu dipindahkan otomatis.</div>
<?php endif; ?>
<?php adm_foot(); ?>
