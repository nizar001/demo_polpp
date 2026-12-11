<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Penghitungan'; $active = 'dasbor'; $own_head = true;
$hr = today(); $ym = date('Y-m');
$tm = (int) val('SELECT COUNT(*) FROM surat_masuk'); $tk = (int) val('SELECT COUNT(*) FROM surat_keluar');
$hari = (int) val('SELECT COUNT(*) FROM surat_masuk WHERE tgl_terima = ?', [$hr]) + (int) val('SELECT COUNT(*) FROM surat_keluar WHERE tgl_surat = ?', [$hr]);
$bulan = (int) val('SELECT COUNT(*) FROM surat_masuk WHERE SUBSTR(tgl_terima,1,7) = ?', [$ym]) + (int) val('SELECT COUNT(*) FROM surat_keluar WHERE SUBSTR(tgl_surat,1,7) = ?', [$ym]);
$disp = (int) val("SELECT COUNT(*) FROM surat_masuk WHERE status = 'disposisi'");
$selesai = (int) val("SELECT COUNT(*) FROM surat_masuk WHERE status = 'selesai'");
$arsip = (int) val('SELECT COUNT(*) FROM surat_masuk WHERE arsip = 1') + (int) val('SELECT COUNT(*) FROM surat_keluar WHERE arsip = 1');
$draf = (int) val("SELECT COUNT(*) FROM surat_keluar WHERE status = 'draft'");
$stat = [['Total tercatat', $tm + $tk], ['Surat masuk', $tm], ['Surat keluar', $tk], ['Hari ini', $hari], ['Bulan ini', $bulan], ['Disposisi', $disp], ['Selesai', $selesai], ['Diarsipkan', $arsip], ['Masih draf', $draf]];

// dua belas bulan terakhir
$cm = []; foreach (rows('SELECT SUBSTR(tgl_terima,1,7) AS ym, COUNT(*) AS c FROM surat_masuk GROUP BY SUBSTR(tgl_terima,1,7)') as $r) $cm[$r['ym']] = (int) $r['c'];
$ck = []; foreach (rows('SELECT SUBSTR(tgl_surat,1,7) AS ym, COUNT(*) AS c FROM surat_keluar GROUP BY SUBSTR(tgl_surat,1,7)') as $r) $ck[$r['ym']] = (int) $r['c'];
$lab = []; $dm = []; $dk = [];
for ($i = 11; $i >= 0; $i--) {
    $t = strtotime(date('Y-m-01') . " -$i month"); $k = date('Y-m', $t);
    $lab[] = substr(BULAN[(int) date('n', $t)], 0, 3) . ' ' . date('y', $t); $dm[] = $cm[$k] ?? 0; $dk[] = $ck[$k] ?? 0;
}
$jenis = rows('SELECT jenis, COUNT(*) AS c FROM (SELECT jenis FROM surat_masuk UNION ALL SELECT jenis FROM surat_keluar) x GROUP BY jenis ORDER BY c DESC, jenis');
$maxj = 1; foreach ($jenis as $j) $maxj = max($maxj, (int) $j['c']);
$tindak = rows("SELECT id, no_agenda, pengirim, perihal, sifat, tgl_terima FROM surat_masuk WHERE status = 'baru' AND arsip = 0 ORDER BY CASE sifat WHEN 'segera' THEN 0 WHEN 'penting' THEN 1 ELSE 2 END, tgl_terima LIMIT 5");
$lap = rows('SELECT id, tiket, jenis, nama, status, created_at FROM laporan ORDER BY created_at DESC LIMIT 5');
$edit = has_role('admin', 'operator');
$extra_foot = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script><script>
(function(){ if(!window.Chart) return;
 Chart.defaults.font.family="Public Sans,system-ui,sans-serif"; Chart.defaults.color="#46536b";
 new Chart(document.getElementById("cMonth"),{type:"bar",data:{labels:' . json_encode($lab) . ',datasets:[
  {label:"Surat masuk",data:' . json_encode($dm) . ',backgroundColor:"#0B1F3F",borderRadius:3,maxBarThickness:30},
  {label:"Surat keluar",data:' . json_encode($dk) . ',backgroundColor:"#B08A3E",borderRadius:3,maxBarThickness:30}]},
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:"bottom",labels:{usePointStyle:true,boxWidth:8}}},scales:{y:{beginAtZero:true,ticks:{precision:0},grid:{color:"#E6EBF2"}},x:{grid:{display:false},ticks:{maxRotation:45,minRotation:45}}}}});
})();</script>';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="headrow">
  <div><p class="eyebrow">Penghitungan</p><h1 class="disp">Buku surat dalam angka</h1>
    <p class="lede">Hitungan diambil dari surat yang tersimpan. Menghapus satu berkas mengubah angka. Tidak ada tombol hapus massal.</p></div>
  <div class="acts"><?php if ($edit): ?><a class="btn btn-red" href="buat_surat.php"><?= icon('edit', 18) ?> Buat surat</a><a class="btn btn-navy" href="surat_masuk_form.php"><?= icon('plus', 18) ?> Terima surat</a><?php endif; ?><a class="btn btn-line" href="statistik.php"><?= icon('chart', 18) ?> Rekap tahunan / bulanan</a></div>
</div>

<div class="stats">
<?php foreach ($stat as $s): ?><div class="stat"><span><?= e($s[0]) ?></span><b><?= (int) $s[1] ?></b></div><?php endforeach; ?>
</div>

<section class="panel-card"><h2>Dua belas bulan terakhir</h2><div style="height:320px"><canvas id="cMonth" aria-label="Grafik surat masuk dan keluar dua belas bulan terakhir"></canvas></div></section>

<section class="panel-card"><div class="card-h"><h2>Menurut jenis</h2><a class="link-u" href="agenda.php">Lihat barisnya</a></div>
<?php if (!$jenis): ?><p class="muted">Belum ada surat tersimpan.</p><?php else: ?><div class="hbars">
<?php foreach ($jenis as $j): ?><div class="row"><div class="lab"><a href="agenda.php?jenis=<?= urlencode($j['jenis']) ?>" style="text-decoration:none"><?= e($j['jenis']) ?></a><span><?= (int) $j['c'] ?></span></div><div class="track"><i style="width:<?= round($j['c'] / $maxj * 100) ?>%"></i></div></div><?php endforeach; ?>
</div><?php endif; ?></section>

<div class="g2c">
  <section class="panel-card"><div class="card-h"><h2>Menunggu tindak lanjut</h2><a class="link-u" href="surat_masuk.php?status=baru">Semua</a></div>
    <?php if (!$tindak): ?><p class="muted">Semua surat masuk sudah ditangani.</p><?php else: ?><ul class="list-plain"><?php foreach ($tindak as $t): ?><li><div><a class="link-u" href="surat_masuk_detail.php?id=<?= $t['id'] ?>"><?= e(mb_strimwidth($t['perihal'], 0, 56, '…')) ?></a><span class="small muted" style="display:block"><?= e($t['no_agenda']) ?> · <?= e($t['pengirim']) ?> · <?= e(tgl_pendek($t['tgl_terima'])) ?></span></div><?= badge($t['sifat']) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel-card"><div class="card-h"><h2>Laporan warga</h2><a class="link-u" href="laporan.php">Semua</a></div>
    <?php if (!$lap): ?><p class="muted">Belum ada laporan masuk.</p><?php else: ?><ul class="list-plain"><?php foreach ($lap as $l): ?><li><div><b><?= e($l['jenis']) ?></b><span class="small muted" style="display:block"><?= e($l['nama']) ?> · <?= e(waktu_lalu($l['created_at'])) ?></span></div><?= badge($l['status']) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
