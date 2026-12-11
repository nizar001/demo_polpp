<?php
/* Halaman ini sudah digabung ke situs terpadu. Pengunjung dialihkan otomatis (tidak ada situs terpisah). */
$to = '../galeri.php';
$q = [];
if (isset($_GET['k']) && is_string($_GET['k']) && $_GET['k'] !== '') $q['k'] = $_GET['k'];
if ($q) $to .= (strpos($to, '?') === false ? '?' : '&') . http_build_query($q);
header('Location: ' . $to, true, 302);
exit;
