<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login();

$t = get('t'); $id = (int)get('id');
$map = ['sm' => ['surat_masuk', 'file', 'file_nama'], 'sk' => ['surat_keluar', 'file', 'file_nama'], 'pg' => ['pengaduan', 'foto', null]];
if (!isset($map[$t])) { http_response_code(404); exit('Tidak ditemukan.'); }
[$tbl, $col, $nameCol] = $map[$t];

$ok = can('operator') || ($t !== 'pg' && can('pimpinan'));
if (!$ok && $t === 'sm') $ok = (bool)val('SELECT 1 FROM disposisi WHERE surat_id=? AND (kepada=? OR dari=?)', [$id, $u['id'], $u['id']]);
if (!$ok) { http_response_code(403); exit('Akses ditolak.'); }

$r = row("SELECT $col f" . ($nameCol ? ", $nameCol n" : '') . " FROM $tbl WHERE id=?", [$id]);
if (!$r || !$r['f'] || !preg_match('~^(uploads|storage/private)/[A-Za-z0-9._/-]+$~', $r['f']) || str_contains($r['f'], '..') || !is_file(APP_ROOT . '/' . $r['f'])) {
    http_response_code(404); exit('Berkas tidak ditemukan.');
}
stream_file(APP_ROOT . '/' . $r['f'], ($r['n'] ?? '') ?: basename($r['f']), get('dl') !== '1');
