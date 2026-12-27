<?php
declare(strict_types=1);
/** Pustaka bersama panel admin: peran, log aktivitas, tempat sampah. */

const ADM_PERAN = ['super' => 'Super Admin', 'admin' => 'Admin'];

function adm_peran(): string {
    // Hanya 'super' yang menjadi Super Admin. Peran lain (termasuk 'editor' lama atau kosong) dibaca Admin.
    return (string)($_SESSION['portal_admin']['peran'] ?? '') === 'super' ? 'super' : 'admin';
}

/** Halaman yang dibatasi. Super Admin dan Admin boleh semuanya, kecuali Persetujuan login yang hanya milik Super Admin. */
function adm_boleh(string $berkas): bool {
    static $batas = ['akun.php' => ['super', 'admin'], 'persetujuan.php' => ['super'], 'verifikasi.php' => ['super'], 'foto.php' => ['super'], 'captcha.php' => ['super']];
    $berkas = basename(parse_url($berkas, PHP_URL_PATH) ?: $berkas);
    return !isset($batas[$berkas]) || in_array(adm_peran(), $batas[$berkas], true);
}

/** Jumlah Super Admin aktif selain akun $kecualiId. Dipakai agar Super Admin terakhir tidak bisa hilang. */
function adm_super_aktif_lain(PDO $pdo, int $kecualiId): int {
    $st = $pdo->prepare("SELECT COUNT(*) FROM portal_admin_accounts WHERE aktif=1 AND peran='super' AND id<>?");
    $st->execute([$kecualiId]);
    return (int)$st->fetchColumn();
}

/** Super Admin boleh mengelola semua akun. Admin boleh mengelola semua akun kecuali akun Super Admin. */
function adm_akun_boleh_kelola(string $peranTarget): bool {
    return adm_peran() === 'super' || $peranTarget !== 'super';
}

/** Pilihan peran yang boleh diberikan oleh pengguna saat ini. */
function adm_peran_pilihan(): array {
    return adm_peran() === 'super' ? ADM_PERAN : ['admin' => ADM_PERAN['admin']];
}

/** Buat tabel log dan sampah bila belum ada (MySQL atau SQLite). */
function adm_tabel(): ?PDO {
    static $siap = false;
    $pdo = portal_settings_pdo();
    if (!$pdo || $siap) return $pdo;
    try {
        $lite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $id = $lite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $ekor = $lite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_log (id $id, waktu VARCHAR(19) NOT NULL, admin_id INT NOT NULL DEFAULT 0, nama VARCHAR(120) NOT NULL, aksi VARCHAR(40) NOT NULL, detail VARCHAR(400) NOT NULL DEFAULT '', ip VARCHAR(45) NOT NULL DEFAULT '')$ekor");
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_sampah (id $id, unit VARCHAR(12) NOT NULL, tabel VARCHAR(30) NOT NULL, judul VARCHAR(200) NOT NULL, data TEXT NOT NULL, dihapus_oleh VARCHAR(120) NOT NULL, dihapus_pada VARCHAR(19) NOT NULL)$ekor");
        $siap = true;
    } catch (Throwable $e) { return null; }
    return $pdo;
}

function portal_log(string $aksi, string $detail = '', ?string $nama = null): void {
    $pdo = adm_tabel();
    if (!$pdo) return;
    try {
        $a = $_SESSION['portal_admin'] ?? [];
        $st = $pdo->prepare('INSERT INTO portal_log (waktu,admin_id,nama,aksi,detail,ip) VALUES (?,?,?,?,?,?)');
        $st->execute([date('Y-m-d H:i:s'), (int)($a['id'] ?? 0), mb_substr($nama ?? (string)($a['nama'] ?? '-'), 0, 120), mb_substr($aksi, 0, 40), mb_substr($detail, 0, 400), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
    } catch (Throwable $e) {}
}

/** Lokasi berkas gambar milik satuan, atau null bila di luar folder yang diizinkan. */
function adm_berkas_unit(string $unit, ?string $rel): ?string {
    $rel = (string)$rel;
    if ($rel === '' || str_contains($rel, '..')) return null;
    $p = PORTAL_ROOT . ($unit === 'satpolpp' ? '/satpolpp/' : '/damkar/uploads/') . $rel;
    return is_file($p) ? $p : null;
}

/** Pindahkan satu baris ke tempat sampah. Berkas gambar tidak dihapus. */
function adm_sampah_masuk(string $unit, string $tabel, string $judul, array $baris): bool {
    $pdo = adm_tabel();
    if (!$pdo) return false;
    try {
        $st = $pdo->prepare('INSERT INTO portal_sampah (unit,tabel,judul,data,dihapus_oleh,dihapus_pada) VALUES (?,?,?,?,?,?)');
        $st->execute([$unit, $tabel, mb_substr($judul, 0, 200), json_encode($baris, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), mb_substr((string)($_SESSION['portal_admin']['nama'] ?? '-'), 0, 120), date('Y-m-d H:i:s')]);
        return true;
    } catch (Throwable $e) { return false; }
}

const ADM_SAMPAH_TABEL = ['berita', 'galeri', 'pos_damkar'];

function adm_sampah_pulihkan(int $id): array {
    $pdo = adm_tabel();
    if (!$pdo) return [false, 'Penyimpanan belum siap.'];
    $st = $pdo->prepare('SELECT * FROM portal_sampah WHERE id=?'); $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r || !in_array($r['tabel'], ADM_SAMPAH_TABEL, true)) return [false, 'Item tidak ditemukan.'];
    $unitPdo = unit_pdo((string)$r['unit']);
    $data = json_decode((string)$r['data'], true);
    if (!$unitPdo || !is_array($data) || !$data) return [false, 'Database satuan belum tersambung.'];
    foreach ([true, false] as $denganId) {
        $d = $data; if (!$denganId) unset($d['id']);
        $kol = array_keys($d);
        if (!$kol || preg_grep('/[^A-Za-z0-9_]/', $kol)) return [false, 'Data tidak valid.'];
        try {
            $sql = 'INSERT INTO ' . $r['tabel'] . ' (' . implode(',', array_map(static fn($k) => '`' . $k . '`', $kol)) . ') VALUES (' . implode(',', array_fill(0, count($kol), '?')) . ')';
            $unitPdo->prepare($sql)->execute(array_values($d));
            $pdo->prepare('DELETE FROM portal_sampah WHERE id=?')->execute([$id]);
            return [true, 'Dipulihkan: ' . $r['judul']];
        } catch (Throwable $e) { /* coba lagi tanpa id */ }
    }
    return [false, 'Gagal memulihkan. Cek koneksi database satuan.'];
}

function adm_sampah_hapus_permanen(int $id): bool {
    $pdo = adm_tabel();
    if (!$pdo) return false;
    $st = $pdo->prepare('SELECT * FROM portal_sampah WHERE id=?'); $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r) return false;
    $d = json_decode((string)$r['data'], true);
    if (is_array($d) && !empty($d['gambar']) && ($f = adm_berkas_unit((string)$r['unit'], (string)$d['gambar']))) @unlink($f);
    $pdo->prepare('DELETE FROM portal_sampah WHERE id=?')->execute([$id]);
    return true;
}
