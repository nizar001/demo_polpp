<?php
/* Halaman ini sudah digabung ke situs terpadu. Pengunjung dialihkan otomatis (tidak ada situs terpisah). */
$to = '../berita.php?u=satpolpp';
if (isset($_GET['s']) && is_string($_GET['s']) && $_GET['s'] !== '') $to .= '&s=' . rawurlencode($_GET['s']);
header('Location: ' . $to, true, 302);
exit;
