<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ob_start();
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/fitur.php';
require __DIR__ . '/libur.php';

ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$bulan = (string)($_GET['bln'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Format bulan tidak valid.']);
    exit;
}

$awal = strtotime($bulan . '-01');
if ($awal === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Bulan tidak valid.']);
    exit;
}

$unitClass = ['satpolpp' => 'sp', 'damkar' => 'dk', 'satlinmas' => 'lm', 'gabungan' => 'gb'];
$agendas = array_map(static function (array $a) use ($unitClass): array {
    return [
        't' => (string)$a['tanggal'],
        'j' => (string)$a['jam'],
        'n' => (string)$a['judul'],
        'l' => (string)$a['lokasi'],
        'k' => (string)($a['keterangan'] ?? ''),
        'u' => $unitClass[$a['unit']] ?? 'gb',
        'tl' => p_tgl((string)$a['tanggal']),
    ];
}, agenda_antara(date('Y-m-01', $awal), date('Y-m-t', $awal)));

$bulanId = BULAN_ID[(int)date('n', $awal)];
echo json_encode([
    'success' => true,
    'month' => $bulan,
    'label' => $bulanId . ' ' . date('Y', $awal),
    'days' => (int)date('t', $awal),
    'offset' => (int)date('N', $awal) - 1,
    'today' => date('Y-m-d'),
    'agendas' => $agendas,
    'libur' => libur_bulan($bulan),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
