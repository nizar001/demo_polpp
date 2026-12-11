<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_require();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !p_csrf_ok()) throw new RuntimeException('Sesi tidak valid. Muat ulang editor.');
    $unit = (string)($_POST['unit'] ?? '');
    if (!in_array($unit, ['satpolpp', 'damkar'], true)) throw new RuntimeException('Unit berita tidak valid.');
    if (!unit_pdo($unit)) throw new RuntimeException('Database unit belum tersambung.');
    $upload = p_upload('image', $unit, 'uploads/berita', ['jpg','jpeg','png','webp'], 4);
    if (!$upload) throw new RuntimeException('Pilih gambar terlebih dahulu.');
    $stored = $unit === 'damkar' ? (preg_replace('~^uploads/~', '', $upload['path']) ?: $upload['path']) : $upload['path'];
    $url = purl($unit . '/' . ($unit === 'damkar' ? 'uploads/' : '') . $stored);
    echo json_encode(['ok'=>true,'url'=>$url,'name'=>$upload['name']], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
