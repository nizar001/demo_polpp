<?php

/* Galat database tidak boleh membocorkan detail ke pengunjung. */
set_exception_handler(function (Throwable $e): void {
    error_log('[portal] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(503); header('Content-Type: text/html; charset=utf-8'); header('Retry-After: 120'); }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Layanan sedang gangguan</title><body style="font:17px/1.55 system-ui,sans-serif;max-width:34rem;margin:12vh auto;padding:0 1rem;color:#1d1d1f"><h1 style="color:#0c2347">Layanan sedang gangguan</h1><p>Mohon coba lagi beberapa menit lagi. Dalam keadaan darurat hubungi call center: <b>Damkar 0811 2316 113</b> atau <b>Satpol PP 0821 1609 9995</b>.</p></body>';
    exit;
});
require_once __DIR__ . '/../config/config.php';
date_default_timezone_set(APP_TZ);
if (session_status() === PHP_SESSION_NONE) {
    $rootFs = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
    $docFs = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appUrl = ($docFs !== '' && str_starts_with($rootFs, rtrim($docFs, '/') . '/')) ? substr($rootFs, strlen(rtrim($docFs, '/'))) : '';
    $sessionPath = $appUrl !== '' ? rtrim(str_replace('\\', '/', dirname($appUrl)), '/') . '/' : '/';
    if ($sessionPath === './' || $sessionPath === '//') $sessionPath = '/';
    session_name('PORTALSESS');
    session_set_cookie_params(['lifetime' => 0, 'path' => $sessionPath, 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
    unset($rootFs, $docFs, $appUrl, $sessionPath);
}
define('ROOT_PATH', dirname(__DIR__));
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/nik.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';
