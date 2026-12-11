<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
unset($_SESSION['portal_admin'], $_SESSION['portal_member'], $_SESSION['uid'], $_SESSION['user'], $_SESSION['login_err']);
session_regenerate_id(true);
header('Location: ' . purl('index.php'));
exit;
