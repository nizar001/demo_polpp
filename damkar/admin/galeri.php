<?php
// Dipindah ke panel terpadu. Data lama tetap ada di database.
require __DIR__ . '/../../portal/bootstrap.php';
header('Location: ' . purl('admin/galeri.php'));
exit;
