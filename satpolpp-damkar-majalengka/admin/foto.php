<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_require();                    // hanya Super Admin (lihat adm_boleh)
require_once __DIR__ . '/../portal/konten.php';
$f = p_in('f', 'get');
$jpg = foto_buka($f);
if ($jpg === null) { http_response_code(404); exit('Foto tidak ditemukan.'); }
portal_log('foto-lihat', substr($f, 0, 8));
header('Content-Type: image/jpeg');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo $jpg;
