<?php
/**
 * Export surat ke format Word (.doc) via HTML
 * Metode klasik Word-Excel yang bisa dibuka langsung di Microsoft Word
 */
define('DAMKAR_APP', true);
require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare('SELECT * FROM surat WHERE id = ?');
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) {
    http_response_code(404);
    exit('Surat tidak ditemukan');
}

$namaInstansi = getSetting('nama_instansi');
$alamat = getSetting('alamat');
$telepon = getSetting('telepon');
$emergency = getSetting('emergency');
$email = getSetting('email');

$hasLogo = !empty($s['logo_path']) && file_exists(__DIR__ . '/../' . $s['logo_path']);
$pos = $s['logo_posisi'] ?? 'kiri';
$size = (int)($s['logo_ukuran'] ?? 80);

// Absolute path for image in Word (works better with base64 for portability)
$logoImg = '';
if ($hasLogo) {
    $logoData = base64_encode(file_get_contents(__DIR__ . '/../' . $s['logo_path']));
    $mime = mime_content_type(__DIR__ . '/../' . $s['logo_path']) ?: 'image/png';
    $logoImg = '<img src="data:' . $mime . ';base64,' . $logoData . '" width="' . $size . '" style="width:' . $size . 'px">';
}

ob_start();
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="UTF-8">
<title>Surat <?= htmlspecialchars($s['nomor'] ?: $s['nomor_agenda']) ?></title>
<!--[if gte mso 9]>
<xml>
<w:WordDocument>
<w:View>Print</w:View>
</w:WordDocument>
</xml>
<![endif]-->
<style>
body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; }
.kop { border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 16px; text-align: center; }
.kop h2 { font-size: 14pt; margin: 0; text-transform: uppercase; }
.kop h3 { font-size: 12pt; margin: 2px 0 4px; }
.kop p { font-size: 9pt; margin: 0; }
.meta td { padding: 2px 0; vertical-align: top; }
.body { text-align: justify; margin: 16px 0; white-space: pre-wrap; }
.ttd { width: 220px; margin-left: auto; text-align: center; margin-top: 28px; }
.ttd .jab { margin-bottom: 56px; }
.ttd .nama { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>
<div class="kop">
<?php if ($hasLogo && $pos === 'tengah'): ?>
    <div style="text-align:center;margin-bottom:8px"><?= $logoImg ?></div>
<?php endif; ?>
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<?php if ($hasLogo && $pos === 'kiri'): ?>
    <td width="<?= $size + 10 ?>" valign="middle"><?= $logoImg ?></td>
<?php endif; ?>
    <td align="center" valign="middle">
        <h2>PEMERINTAH KABUPATEN MAJALENGKA</h2>
        <h3><?= htmlspecialchars(strtoupper($namaInstansi)) ?></h3>
        <p><?= htmlspecialchars($alamat) ?></p>
        <p>Telp. <?= htmlspecialchars($telepon) ?> · Darurat: <?= htmlspecialchars($emergency) ?> · Email: <?= htmlspecialchars($email) ?></p>
    </td>
<?php if ($hasLogo && $pos === 'kanan'): ?>
    <td width="<?= $size + 10 ?>" align="right" valign="middle"><?= $logoImg ?></td>
<?php endif; ?>
</tr>
</table>
</div>

<table class="meta" width="100%">
<tr>
    <td width="90">Nomor</td><td width="12">:</td>
    <td><?= htmlspecialchars($s['nomor'] ?: $s['nomor_agenda']) ?></td>
    <td align="right"><?= htmlspecialchars(formatTanggal($s['tanggal'])) ?></td>
</tr>
<tr><td>Sifat</td><td>:</td><td colspan="2"><?= htmlspecialchars($s['sifat']) ?></td></tr>
<tr><td>Lampiran</td><td>:</td><td colspan="2"><?= htmlspecialchars($s['lampiran'] ?: '-') ?></td></tr>
<tr><td>Perihal</td><td>:</td><td colspan="2"><b><?= htmlspecialchars($s['perihal']) ?></b></td></tr>
</table>

<p style="margin-top:14px">Kepada Yth.<br>
<b><?= htmlspecialchars($s['instansi']) ?></b><br>
di Tempat</p>

<div class="body"><?= nl2br(htmlspecialchars($s['isi'] ?: '')) ?></div>

<?php if ($s['arah'] === 'keluar' && $s['penandatangan']): ?>
<div class="ttd">
    <div class="jab"><?= htmlspecialchars($s['jabatan_ttd']) ?></div>
    <div class="nama"><?= htmlspecialchars($s['penandatangan']) ?></div>
</div>
<?php endif; ?>

</body>
</html>
<?php
$html = ob_get_clean();
$filename = 'Surat_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $s['nomor'] ?: $s['nomor_agenda']) . '.doc';

header('Content-Type: application/msword; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($html));
header('Pragma: no-cache');
echo $html;
exit;
