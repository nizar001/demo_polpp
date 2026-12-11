<?php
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
