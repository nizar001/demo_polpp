<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_logout();
header('Location: ' . purl('masuk.php'));
exit;
