<?php
declare(strict_types=1);
// Login administrator kini satu pintu dengan anggota: lihat ../masuk.php
require __DIR__ . '/../portal/bootstrap.php';
header('Location: ' . purl('masuk.php'));
exit;
