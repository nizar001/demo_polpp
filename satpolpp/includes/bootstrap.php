<?php
declare(strict_types=1);
/* Galat database tidak boleh membocorkan detail ke pengunjung. */
set_exception_handler(function (Throwable $e): void {
    error_log('[portal] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(503); header('Content-Type: text/html; charset=utf-8'); header('Retry-After: 120'); }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Layanan sedang gangguan</title><body style="font:17px/1.55 system-ui,sans-serif;max-width:34rem;margin:12vh auto;padding:0 1rem;color:#1d1d1f"><h1 style="color:#0c2347">Layanan sedang gangguan</h1><p>Mohon coba lagi beberapa menit lagi. Dalam keadaan darurat hubungi call center: <b>Damkar 0811 2316 113</b> atau <b>Satpol PP 0821 1609 9995</b>.</p></body>';
    exit;
});


if (PHP_VERSION_ID < 80100) {
    exit('SI-PRAJA membutuhkan PHP 8.1 atau lebih baru.');
}

date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');

define('APP_ROOT', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
define('APP_NAME', 'SI-PRAJA');
define('APP_TAGLINE', 'Sistem Informasi Persuratan & Pelayanan Satpol PP');
define('APP_VERSION', '1.0.2');

// Deteksi alamat dasar aplikasi secara konsisten pada Laragon, XAMPP,
// subfolder, virtual host, dan instalasi di document root.
$__normalizePath = static function (string $value): string {
    $value = str_replace('\\', '/', $value);
    return rtrim($value, '/');
};
$__foldPath = static function (string $value): string {
    return preg_match('/^[A-Za-z]:\\//', $value) ? strtolower($value) : $value;
};
$__root = $__normalizePath(realpath(APP_ROOT) ?: APP_ROOT);
$__baseUrl = null;

// Cara paling akurat: cocokkan path file PHP yang sedang berjalan dengan
// path relatifnya di dalam folder aplikasi, lalu ambil prefiks URL-nya.
$__scriptFsRaw = (string)($_SERVER['SCRIPT_FILENAME'] ?? '');
$__scriptFs = $__scriptFsRaw !== '' ? $__normalizePath(realpath($__scriptFsRaw) ?: $__scriptFsRaw) : '';
$__scriptUrl = (string)(parse_url((string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''), PHP_URL_PATH) ?: '');
$__scriptUrl = '/' . ltrim(str_replace('\\', '/', $__scriptUrl), '/');
$__rootPrefix = $__foldPath($__root . '/');
if ($__scriptFs !== '' && str_starts_with($__foldPath($__scriptFs), $__rootPrefix)) {
    $__relative = substr($__scriptFs, strlen($__rootPrefix));
    $__suffix = '/' . str_replace('\\', '/', $__relative);
    if ($__relative !== '' && str_ends_with(strtolower($__scriptUrl), strtolower($__suffix))) {
        $__baseUrl = substr($__scriptUrl, 0, strlen($__scriptUrl) - strlen($__suffix));
    }
}

// Fallback document root untuk konfigurasi Apache/FastCGI yang tidak
// memberikan SCRIPT_FILENAME sesuai lokasi fisik file.
if ($__baseUrl === null) {
    $__docRaw = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
    $__doc = $__docRaw !== '' ? $__normalizePath(realpath($__docRaw) ?: $__docRaw) : '';
    if ($__doc !== '') {
        $__docCmp = $__foldPath($__doc);
        $__rootCmp = $__foldPath($__root);
        if ($__rootCmp === $__docCmp) {
            $__baseUrl = '';
        } elseif (str_starts_with($__rootCmp, $__docCmp . '/')) {
            $__baseUrl = substr($__root, strlen($__doc));
        }
    }
}

// Fallback terakhir: kenali nama folder aplikasi pada URL, berguna untuk
// alias/virtual host ketika pemetaan path fisik tidak tersedia.
if ($__baseUrl === null) {
    $__folderName = basename(str_replace('\\', '/', $__root));
    $parts = array_values(array_filter(explode('/', trim($__scriptUrl, '/')), 'strlen'));
    foreach ($parts as $i => $part) {
        if (strcasecmp(rawurldecode($part), $__folderName) === 0) {
            $__baseUrl = '/' . implode('/', array_slice($parts, 0, $i + 1));
            break;
        }
    }
}
if ($__baseUrl === null) $__baseUrl = '';
define('BASE_URL', rtrim($__baseUrl, '/'));
unset($__normalizePath, $__foldPath, $__root, $__baseUrl, $__scriptFsRaw, $__scriptFs,
    $__scriptUrl, $__rootPrefix, $__relative, $__suffix, $__docRaw, $__doc,
    $__docCmp, $__rootCmp, $__folderName, $parts, $i, $part);
if (session_status() === PHP_SESSION_NONE) {
    session_name('PORTALSESS');
    $sessionPath = BASE_URL !== '' ? rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/') . '/' : '/';
    if ($sessionPath === './' || $sessionPath === '//') $sessionPath = '/';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $sessionPath,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$__cfgFile = APP_ROOT . '/config.local.php';
define('INSTALLED', is_file($__cfgFile) && is_file(APP_ROOT . '/storage/installed.lock'));
define('CFG', is_file($__cfgFile) ? (require $__cfgFile) : []);

require __DIR__ . '/helpers.php';
require __DIR__ . '/icons.php';
require __DIR__ . '/office.php';
require __DIR__ . '/docxgen.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/nik.php';
require __DIR__ . '/layout.php';

if (!INSTALLED && !defined('NO_INSTALL_CHECK')) {
    redirect('install.php');
}

require __DIR__ . '/migrations.php';
run_schema_migrations();
