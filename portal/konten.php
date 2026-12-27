<?php
declare(strict_types=1);
/** Konten PPID/sosmed/video, hitungan baca berita, dan foto verifikasi terenkripsi. */
require_once __DIR__ . '/bootstrap.php';

function k_ai(PDO $p): string { return $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY'; }

function konten_pdo(): ?PDO {
    static $siap = null;
    if ($siap !== null) return $siap ?: null;
    $p = portal_settings_pdo();
    if (!$p) { $siap = false; return null; }
    try {
        $p->exec('CREATE TABLE IF NOT EXISTS portal_konten (id ' . k_ai($p) . ", jenis VARCHAR(10) NOT NULL, judul VARCHAR(200) NOT NULL, isi TEXT, url VARCHAR(500) NOT NULL DEFAULT '', gambar VARCHAR(200) NOT NULL DEFAULT '', dibuat VARCHAR(19) NOT NULL, dihapus INT NOT NULL DEFAULT 0)");
        $p->exec('CREATE TABLE IF NOT EXISTS portal_dibaca (kunci VARCHAR(32) NOT NULL PRIMARY KEY, n INT NOT NULL DEFAULT 0)');
    } catch (Throwable $e) { $siap = false; return null; }
    return $siap = $p;
}

function konten_list(string $jenis, int $limit = 60, bool $terhapus = false): array {
    $p = konten_pdo(); if (!$p) return [];
    try {
        $st = $p->prepare('SELECT * FROM portal_konten WHERE jenis=? AND dihapus=? ORDER BY id DESC LIMIT ' . max(1, $limit));
        $st->execute([$jenis, $terhapus ? 1 : 0]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { return []; }
}

function youtube_id(string $url): string {
    return preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $url, $m) ? $m[1] : '';
}
function url_aman(string $u): bool { return (bool)preg_match('~^https://[^\s"<>]+$~i', $u); }

/** Nama view-transition: kartu di daftar dan gambar di halaman tujuan memakai nama yang sama. */
function vt(string $kunci): string { return ' style="view-transition-name:v' . substr(md5($kunci), 0, 10) . '"'; }

function baca_tambah(string $kunci): void {
    $p = konten_pdo(); $h = md5($kunci);
    if (!$p || isset($_SESSION['dibaca'][$h])) return;
    $_SESSION['dibaca'][$h] = 1;
    try {
        $u = $p->prepare('UPDATE portal_dibaca SET n=n+1 WHERE kunci=?'); $u->execute([$h]);
        if (!$u->rowCount()) $p->prepare('INSERT INTO portal_dibaca (kunci,n) VALUES (?,1)')->execute([$h]);
    } catch (Throwable $e) {}
}
function baca_semua(): array {
    $p = konten_pdo(); if (!$p) return [];
    try { return $p->query('SELECT kunci,n FROM portal_dibaca')->fetchAll(PDO::FETCH_KEY_PAIR); } catch (Throwable $e) { return []; }
}

/* ================= Foto verifikasi (data pribadi) =================
 * Disimpan terenkripsi (AES-256-GCM) di portal/data/foto (ditolak web oleh portal/.htaccess).
 * Gambar digambar ulang lewat GD: metadata (lokasi GPS dll.) terbuang dan berkas palsu ditolak. */
const FOTO_DIR = __DIR__ . '/data/foto';
const FOTO_KUNCI = __DIR__ . '/data/foto.kunci.php';
const FOTO_LOGIN_HARI = 30;

function foto_kunci(): string {
    if (!is_file(FOTO_KUNCI)) {
        $h = @fopen(FOTO_KUNCI, 'x');
        if ($h) { fwrite($h, "<?php return '" . base64_encode(random_bytes(32)) . "';\n"); fclose($h); @chmod(FOTO_KUNCI, 0600); }
    }
    $k = is_file(FOTO_KUNCI) ? base64_decode((string)(include FOTO_KUNCI), true) : false;
    if (!is_string($k) || strlen($k) !== 32) throw new RuntimeException('Kunci enkripsi foto belum bisa dibuat. Hubungi administrator.');
    return $k;
}

/** Baca unggahan $_FILES[$field] menjadi JPEG bersih. Melempar RuntimeException bila tidak sah. */
function foto_baca(string $field, string $label): string {
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException($label . ' wajib diisi.');
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > 6 * 1048576) throw new RuntimeException($label . ' terlalu besar. Maksimal 6 MB.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException($label . ' gagal diunggah. Coba lagi.');
    $i = @getimagesize($f['tmp_name']);
    if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new RuntimeException($label . ' harus berupa foto JPG, PNG, atau WebP.');
    if ($i[0] < 200 || $i[1] < 200) throw new RuntimeException($label . ' terlalu kecil. Ambil foto yang lebih jelas.');
    if ($i[0] * $i[1] > 24000000) throw new RuntimeException($label . ' resolusinya terlalu besar.');
    $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$src) throw new RuntimeException($label . ' tidak bisa dibaca.');
    $s = min(1, 1280 / max($i[0], $i[1])); $w = (int)round($i[0] * $s); $h = (int)round($i[1] * $s);
    $dst = imagecreatetruecolor($w, $h); imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $i[0], $i[1]);
    ob_start(); imagejpeg($dst, null, 82); return (string)ob_get_clean();
}

function foto_simpan(string $jpeg): string {
    if (!is_dir(FOTO_DIR) && !@mkdir(FOTO_DIR, 0700, true)) throw new RuntimeException('Folder foto tidak bisa dibuat.');
    $iv = random_bytes(12); $tag = '';
    $c = openssl_encrypt($jpeg, 'aes-256-gcm', foto_kunci(), OPENSSL_RAW_DATA, $iv, $tag);
    $nama = bin2hex(random_bytes(16));
    if ($c === false || file_put_contents(FOTO_DIR . '/' . $nama . '.bin', $iv . $tag . $c) === false) throw new RuntimeException('Foto gagal disimpan.');
    return $nama;
}
function foto_buka(string $nama): ?string {
    if (!preg_match('/^[a-f0-9]{32}$/', $nama) || !is_file($f = FOTO_DIR . '/' . $nama . '.bin')) return null;
    $d = (string)file_get_contents($f);
    $p = openssl_decrypt(substr($d, 28), 'aes-256-gcm', foto_kunci(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
    return $p === false ? null : $p;
}
function foto_hapus(string $nama): void { if (preg_match('/^[a-f0-9]{32}$/', $nama)) @unlink(FOTO_DIR . '/' . $nama . '.bin'); }

function verif_pdo(): ?PDO {
    static $siap = null;
    if ($siap !== null) return $siap ?: null;
    require_once __DIR__ . '/akun.php';
    $p = akun_init();
    if (!$p) { $siap = false; return null; }
    try {
        $p->exec("CREATE TABLE IF NOT EXISTS portal_verifikasi (akun_id INT NOT NULL PRIMARY KEY, email VARCHAR(120) NOT NULL UNIQUE, tempat_lahir VARCHAR(80) NOT NULL, tgl_lahir VARCHAR(10) NOT NULL, foto_ktp VARCHAR(32) NOT NULL, foto_wajah VARCHAR(32) NOT NULL, dibuat VARCHAR(19) NOT NULL)");
        $p->exec('CREATE TABLE IF NOT EXISTS portal_foto_login (id ' . k_ai($p) . ", tipe VARCHAR(8) NOT NULL, username VARCHAR(80) NOT NULL, waktu VARCHAR(19) NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', berkas VARCHAR(32) NOT NULL)");
    } catch (Throwable $e) { $siap = false; return null; }
    return $siap = $p;
}

/** Catat foto saat kata sandi benar; hapus catatan yang lebih tua dari FOTO_LOGIN_HARI. */
function foto_login_catat(string $tipe, string $username, string $jpeg): bool {
    $p = verif_pdo(); if (!$p) return false;
    try {
        $p->prepare('INSERT INTO portal_foto_login (tipe,username,waktu,ip,berkas) VALUES (?,?,?,?,?)')->execute([$tipe, mb_substr($username, 0, 80), date('Y-m-d H:i:s'), p_ip(), foto_simpan($jpeg)]);
        $batas = date('Y-m-d H:i:s', time() - FOTO_LOGIN_HARI * 86400);
        $st = $p->prepare('SELECT berkas FROM portal_foto_login WHERE waktu<?'); $st->execute([$batas]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $b) foto_hapus((string)$b);
        $p->prepare('DELETE FROM portal_foto_login WHERE waktu<?')->execute([$batas]);
        return true;
    } catch (Throwable $e) { return false; }
}

/** Hapus data verifikasi (dipakai saat akun ditolak/dihapus). */
function verif_hapus(int $akunId): void {
    $p = verif_pdo(); if (!$p) return;
    $st = $p->prepare('SELECT foto_ktp,foto_wajah FROM portal_verifikasi WHERE akun_id=?'); $st->execute([$akunId]);
    if ($r = $st->fetch(PDO::FETCH_ASSOC)) { foto_hapus($r['foto_ktp']); foto_hapus($r['foto_wajah']); }
    $p->prepare('DELETE FROM portal_verifikasi WHERE akun_id=?')->execute([$akunId]);
}

/** Login dengan email: kembalikan username-nya, atau masukan asli bila tidak ketemu. */
function verif_username(string $masuk): string {
    if (!str_contains($masuk, '@') || !($p = verif_pdo())) return $masuk;
    $st = $p->prepare('SELECT a.username FROM portal_verifikasi v JOIN portal_akun a ON a.id=v.akun_id WHERE v.email=?');
    $st->execute([mb_strtolower(trim($masuk))]);
    return (string)($st->fetchColumn() ?: $masuk);
}

/** Daftar lengkap dengan verifikasi. Semua diperiksa dulu, baru akun dibuat. @return array{0:bool,1:string} */
function verif_daftar(): array {
    $p = verif_pdo(); if (!$p) return [false, 'Layanan akun belum tersambung ke database.'];
    $nama = trim((string)preg_replace('/\s+/u', ' ', p_in('nama')));
    $email = mb_strtolower(p_in('email')); $tempat = p_in('tempat'); $tgl = p_in('tgl');
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) return [false, 'Isi nama lengkap (3–120 karakter).'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) return [false, 'Alamat email tidak sah.'];
    if ($tempat === '' || mb_strlen($tempat) > 80) return [false, 'Isi tempat lahir.'];
    $d = DateTime::createFromFormat('!Y-m-d', $tgl);
    if (!$d || $d->format('Y-m-d') !== $tgl || $d > new DateTime('today') || $d < new DateTime('1920-01-01')) return [false, 'Tanggal lahir tidak sah.'];
    if (p_in('setuju') !== '1') return [false, 'Centang persetujuan penggunaan data.'];
    $st = $p->prepare('SELECT 1 FROM portal_verifikasi WHERE email=?'); $st->execute([$email]);
    if ($st->fetchColumn()) return [false, 'Email sudah terdaftar.'];
    try {
        $ktp = foto_baca('foto_ktp', 'Foto KTP'); $wajah = foto_baca('foto_wajah', 'Foto wajah');
        foto_kunci();
    } catch (RuntimeException $e) { return [false, $e->getMessage()]; }
    [$ok, $err] = akun_daftar(p_in('usr'), p_in('idn'), '', (string)($_POST['pwd'] ?? ''));
    if (!$ok) return [false, $err];
    $q = $p->prepare('SELECT id FROM portal_akun WHERE username_norm=?'); $q->execute([akun_norm(p_in('usr'))]);
    $id = (int)$q->fetchColumn();
    try {
        $p->prepare('UPDATE portal_akun SET nama=? WHERE id=?')->execute([$nama, $id]);
        $p->prepare('INSERT INTO portal_verifikasi (akun_id,email,tempat_lahir,tgl_lahir,foto_ktp,foto_wajah,dibuat) VALUES (?,?,?,?,?,?,?)')
          ->execute([$id, $email, $tempat, $tgl, foto_simpan($ktp), foto_simpan($wajah), date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {
        $p->prepare('DELETE FROM portal_akun WHERE id=? AND aktif=0')->execute([$id]);
        return [false, 'Pendaftaran belum berhasil disimpan. Coba lagi.'];
    }
    return [true, ''];
}
