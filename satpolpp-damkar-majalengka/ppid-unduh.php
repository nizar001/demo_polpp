<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/dokumen.php';

$d = dok_ambil((int)p_in('id', 'get'));
$f = $d ? dok_berkas($d) : '';
if ($f === '') { http_response_code(404); exit('Dokumen tidak tersedia.'); }
dok_hitung((int)$d['id'], 'diunduh');
$nama = trim((string)preg_replace('/[^A-Za-z0-9 _-]+/', '', $d['judul'])) ?: 'dokumen';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . mb_substr($nama, 0, 80) . '.pdf"');
header('Content-Length: ' . filesize($f));
header('X-Content-Type-Options: nosniff');
readfile($f);
