<?php
/**
 * Database Configuration - Damkar Majalengka
 * Menggunakan SQLite untuk kemudahan instalasi (XAMPP/Laragon)
 */

define('DB_PATH', __DIR__ . '/../database/damkar.db');
define('UPLOAD_DIR', __DIR__ . '/../uploads/logos/');
define('BASE_URL', ''); // sesuaikan jika di subfolder, contoh: '/damkar-majalengka'

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $needInit = !file_exists(DB_PATH);
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($needInit) {
            $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
            $pdo->exec($schema);
        }
    }
    return $pdo;
}

function getSetting(string $key, string $default = ''): string {
    $db = getDB();
    $stmt = $db->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)$row['value'] : $default;
}

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function formatTanggal(?string $date): string {
    if (!$date) return '-';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function nextNomorUrut(int $tahun): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT COALESCE(MAX(nomor_urut), 0) + 1 AS next FROM surat WHERE tahun = ?');
    $stmt->execute([$tahun]);
    return (int)$stmt->fetch()['next'];
}

function generateNomorAgenda(int $urut, int $tahun): string {
    return sprintf('AG-%03d/%d', $urut, $tahun);
}

function generateNomorSurat(int $urut, string $bulanRomawi, int $tahun): string {
    return sprintf('%03d/DAMKAR/%s/%d', $urut, $bulanRomawi, $tahun);
}

function bulanRomawi(int $bulan): string {
    $map = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
    return $map[$bulan] ?? 'I';
}

function ensureUploadDir(): void {
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
}

function uploadLogo(array $file): ?string {
    ensureUploadDir();
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed, true)) return null;
    if ($file['size'] > 2 * 1024 * 1024) return null; // max 2MB

    $ext = match($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        default => 'png'
    };
    $name = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_DIR . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'uploads/logos/' . $name;
    }
    return null;
}
