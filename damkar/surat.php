<?php
require __DIR__ . '/includes/bootstrap.php';
$t = preg_replace('/[^a-f0-9]/', '', get('t'));
$s = $t ? row("SELECT * FROM surat_keluar WHERE token = ? AND status = 'final'", [$t]) : null;
if (!$s) { http_response_code(404); $page_title = 'Surat tidak ditemukan'; require __DIR__ . '/includes/public_header.php'; page_head('Surat tidak ditemukan', 'Tautan surat tidak valid atau surat sudah ditarik.'); echo '<section class="section"><div class="wrap"><div class="empty">Periksa kembali tautan yang Anda terima.</div></div></section>'; require __DIR__ . '/includes/public_footer.php'; exit; }
if (get('doc')) send_word('Surat_' . $s['urut'] . '_' . $s['tgl_surat'], surat_full_html($s['isi'], true, $s));
$nm = setting('nama_singkat');
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Surat <?= e($s['no_surat']) ?> | <?= e($nm) ?></title><meta name="robots" content="noindex">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=1">
<link rel="stylesheet" href="<?= e(url('assets/css/formal.css')) ?>?v=2">
<link rel="stylesheet" href="<?= e(url('assets/css/official.css')) ?>?v=1"></head>
<body style="background:#dfe4ec">
<div class="surat-bar"><div class="wrap">
  <div><b style="font-family:var(--f-head);font-size:18px"><?= e($nm) ?></b><br><small style="color:#aebcd6">Surat resmi No. <?= e($s['no_surat']) ?></small></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <button class="btn btn-lime btn-sm" data-print><?= icon('printer', 18) ?> Cetak / simpan PDF</button>
    <a class="btn btn-line btn-sm" style="color:#fff" href="?t=<?= e($t) ?>&doc=1"><?= icon('word', 18) ?> Unduh Word</a>
  </div>
</div></div>
<div class="paper-wrap"><div class="paper"><?= surat_full_html($s['isi'], false, $s) ?></div></div>
<script src="<?= e(url('assets/js/main.js')) ?>?v=1"></script>
</body></html>
