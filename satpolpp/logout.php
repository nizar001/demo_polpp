<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (is_post() && current_user()) {
    csrf_check();
    log_act('Logout', 'Keluar dari sistem');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool)$p['secure'], (bool)$p['httponly']);
}
session_destroy();
redirect('login.php');
