<?php
/**
 * Export agenda ke Excel (.xls) via HTML table
 * Bisa dibuka langsung di Microsoft Excel
 */
define('DAMKAR_APP', true);
require_once __DIR__ . '/../config/database.php';

$db = getDB();
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$arah = $_GET['arah'] ?? '';
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT * FROM surat WHERE tahun = ?";
$params = [$tahun];
if ($arah === 'masuk' || $arah === 'keluar') {
    $sql .= " AND arah = ?";
    $params[] = $arah;
}
if ($status !== '') {
    $sql .= " AND status = ?";
    $params[] = $status;
}
if ($q !== '') {
    $sql .= " AND (perihal LIKE ? OR instansi LIKE ? OR nomor LIKE ? OR nomor_agenda LIKE ?)";
    $like = "%$q%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}
$sql .= " ORDER BY tanggal ASC, id ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();

$filename = "Buku_Agenda_Damkar_Majalengka_{$tahun}.xls";

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

echo "\xEF\xBB\xBF"; // UTF-8 BOM
?>
<html>
<head><meta charset="UTF-8"></head>
<body>
<h3>Buku Agenda Surat — Bidang Pemadam Kebakaran Kabupaten Majalengka</h3>
<p>Tahun: <?= $tahun ?> | Diekspor: <?= date('d/m/Y H:i') ?></p>
<table border="1" cellpadding="4" cellspacing="0">
<thead>
<tr style="background:#0b1d36;color:#fff;font-weight:bold">
    <th>No</th>
    <th>Tanggal</th>
    <th>Arah</th>
    <th>No. Agenda</th>
    <th>Nomor Surat</th>
    <th>Instansi</th>
    <th>Perihal</th>
    <th>Jenis</th>
    <th>Sifat</th>
    <th>Klasifikasi</th>
    <th>Status</th>
    <th>Penandatangan</th>
    <th>Disposisi Kepada</th>
</tr>
</thead>
<tbody>
<?php foreach ($list as $i => $s): ?>
<tr>
    <td><?= $i + 1 ?></td>
    <td><?= htmlspecialchars($s['tanggal']) ?></td>
    <td><?= strtoupper($s['arah']) ?></td>
    <td><?= htmlspecialchars($s['nomor_agenda']) ?></td>
    <td><?= htmlspecialchars($s['nomor'] ?: '') ?></td>
    <td><?= htmlspecialchars($s['instansi']) ?></td>
    <td><?= htmlspecialchars($s['perihal']) ?></td>
    <td><?= htmlspecialchars($s['jenis']) ?></td>
    <td><?= htmlspecialchars($s['sifat']) ?></td>
    <td><?= htmlspecialchars($s['klasifikasi']) ?></td>
    <td><?= htmlspecialchars($s['status']) ?></td>
    <td><?= htmlspecialchars($s['penandatangan'] ?: '') ?></td>
    <td><?= htmlspecialchars($s['disposisi_kepada'] ?: '') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<p><small>Total: <?= count($list) ?> surat · Sistem Informasi Surat Damkar Majalengka</small></p>
</body>
</html>
<?php
exit;
