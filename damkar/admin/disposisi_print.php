<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$s = row('SELECT m.*, k.kode AS kk FROM surat_masuk m LEFT JOIN klasifikasi k ON k.id = m.klasifikasi_id WHERE m.id = ?', [(int) get('id')]);
if (!$s) die('Surat tidak ditemukan.');
$disp = rows('SELECT * FROM disposisi WHERE surat_id = ? ORDER BY id', [$s['id']]);
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Lembar Disposisi <?= e($s['no_agenda']) ?></title>
<style>body{font-family:'Times New Roman',serif;font-size:12pt;margin:0;background:#dfe4ec}.bar{background:#0F1A2E;padding:10px 16px;display:flex;gap:10px}.bar button,.bar a{background:#E4EE3A;border:0;padding:8px 14px;font-weight:700;border-radius:5px;cursor:pointer;text-decoration:none;color:#0F1A2E;font-family:sans-serif}
.paper{width:210mm;min-height:297mm;margin:20px auto;background:#fff;padding:16mm 20mm;box-sizing:border-box}h2{text-align:center;margin:6px 0 14px;text-decoration:underline}
table.f{width:100%;border-collapse:collapse}table.f td{border:1px solid #000;padding:6px 9px;vertical-align:top}table.f td.l{width:32%;font-weight:bold}
@media print{.bar{display:none}body{background:#fff}.paper{margin:0;padding:0;width:auto}@page{size:A4;margin:16mm 18mm}}</style></head><body>
<div class="bar"><button onclick="window.print()">Cetak</button><a href="javascript:window.close()">Tutup</a></div>
<div class="paper"><?= kop_surat_html(true) ?><h2>LEMBAR DISPOSISI</h2>
<table class="f">
<tr><td class="l">No. agenda</td><td><?= e($s['no_agenda']) ?></td></tr>
<tr><td class="l">Tanggal diterima</td><td><?= e(tgl_indo($s['tgl_terima'])) ?></td></tr>
<tr><td class="l">Nomor / tanggal surat</td><td><?= e(($s['no_surat'] ?: '-') . ' / ' . tgl_indo($s['tgl_surat'])) ?></td></tr>
<tr><td class="l">Asal surat</td><td><?= e($s['pengirim']) ?></td></tr>
<tr><td class="l">Perihal</td><td><?= e($s['perihal']) ?></td></tr>
<tr><td class="l">Sifat / lampiran</td><td><?= e(ucfirst($s['sifat']) . ' / ' . ($s['lampiran'] ?: '-')) ?></td></tr>
<tr><td class="l">Klasifikasi</td><td><?= e($s['kk'] ?: '-') ?></td></tr>
<tr><td class="l">Ringkasan isi</td><td><?= nl2br(e($s['ringkasan'] ?: '-')) ?></td></tr>
</table><br>
<table class="f"><tr><td class="l" style="width:25%">Diteruskan kepada</td><td>Instruksi / catatan</td><td style="width:18%">Batas waktu</td></tr>
<?php foreach ($disp as $d): ?><tr><td><?= e($d['kepada']) ?></td><td><?= nl2br(e($d['instruksi'])) ?><?= $d['catatan'] ? '<br><i>Catatan: ' . e($d['catatan']) . '</i>' : '' ?></td><td><?= e(tgl_pendek($d['batas_waktu'])) ?></td></tr><?php endforeach; ?>
<?php for ($i = count($disp); $i < 3; $i++): ?><tr><td style="height:46px"></td><td></td><td></td></tr><?php endfor; ?></table>
<table style="width:100%;margin-top:30px"><tr><td style="width:55%"></td><td style="text-align:center"><?= e(setting('kota')) ?>, <?= e(tgl_indo(today())) ?><br><?= e(setting('ttd_default', 'Kepala')) ?>,<br><br><br><br><br><u><b>(................................)</b></u></td></tr></table></div></body></html>
