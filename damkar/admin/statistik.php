<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Penghitungan surat'; $active = 'statistik'; $body_class = 'admin-print';
$y = get('y', date('Y')); if (!preg_match('/^\d{4}$/', $y)) $y = date('Y');
$m = get('m', 'all'); if ($m !== 'all' && (!ctype_digit((string) $m) || (int) $m < 1 || (int) $m > 12)) $m = 'all';
$bm = bulanan('surat_masuk', 'tgl_terima', $y); $bk = bulanan('surat_keluar', 'tgl_surat', $y);
$tm = array_sum($bm); $tk = array_sum($bk);
$periodMasuk = $m === 'all' ? $tm : (int) $bm[(int) $m];
$periodKeluar = $m === 'all' ? $tk : (int) $bk[(int) $m];
$periodLabel = $m === 'all' ? 'Seluruh tahun ' . $y : BULAN[(int) $m] . ' ' . $y;
$sifat = []; foreach (rows('SELECT sifat, COUNT(*) AS c FROM surat_masuk WHERE SUBSTR(tgl_terima,1,4) = ? GROUP BY sifat', [$y]) as $r) $sifat[$r['sifat']] = (int) $r['c'];
$status = []; foreach (rows('SELECT status, COUNT(*) AS c FROM surat_masuk WHERE SUBSTR(tgl_terima,1,4) = ? GROUP BY status', [$y]) as $r) $status[$r['status']] = (int) $r['c'];
$klas = rows("SELECT k.kode, k.nama,
   (SELECT COUNT(*) FROM surat_masuk m WHERE m.klasifikasi_id = k.id AND SUBSTR(m.tgl_terima,1,4) = ?) AS masuk,
   (SELECT COUNT(*) FROM surat_keluar s WHERE s.klasifikasi_id = k.id AND SUBSTR(s.tgl_surat,1,4) = ?) AS keluar FROM klasifikasi k ORDER BY k.kode", [$y, $y]);
$maxk = 1; foreach ($klas as $k) $maxk = max($maxk, $k['masuk'] + $k['keluar']);
$top = rows('SELECT pengirim, COUNT(*) AS c FROM surat_masuk WHERE SUBSTR(tgl_terima,1,4) = ? GROUP BY pengirim ORDER BY c DESC, pengirim LIMIT 5', [$y]);
$online = (int) val("SELECT COUNT(*) FROM surat_masuk WHERE sumber = 'online' AND SUBSTR(tgl_terima,1,4) = ?", [$y]);
$selesai = $status['selesai'] ?? 0;
$extra_foot = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script><script>
(function(){ if(!window.Chart) return;
 var L=["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"];
 new Chart(document.getElementById("cBulan"),{type:"line",data:{labels:L,datasets:[
  {label:"Surat masuk",data:' . json_encode(array_values($bm)) . ',borderColor:"#0F1A2E",backgroundColor:"rgba(15,26,46,.1)",tension:.3,fill:true,pointRadius:4},
  {label:"Surat keluar",data:' . json_encode(array_values($bk)) . ',borderColor:"#D3241B",backgroundColor:"rgba(211,36,27,.1)",tension:.3,fill:true,pointRadius:4}]},
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:"bottom"}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
 new Chart(document.getElementById("cSifat"),{type:"doughnut",data:{labels:' . json_encode(array_map('ucfirst', array_keys($sifat))) . ',datasets:[{data:' . json_encode(array_values($sifat)) . ',backgroundColor:["#5B6577","#E4A11B","#D3241B","#0F1A2E"]}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:"bottom"}}}});
})();</script>';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="card-h no-print"><form method="get" class="acts"><label class="sr-only" for="y">Tahun</label><select class="in" id="y" name="y" data-autosubmit style="width:auto"><?php foreach (daftar_tahun() as $yy): ?><option <?= $y == $yy ? 'selected' : '' ?>><?= $yy ?></option><?php endforeach; ?></select><label class="sr-only" for="m">Bulan</label><select class="in" id="m" name="m" data-autosubmit style="width:auto"><option value="all" <?= $m === 'all' ? 'selected' : '' ?>>Semua bulan</option><?php foreach (BULAN as $num => $nama): if ($num > 0): ?><option value="<?= $num ?>" <?= (string) $m === (string) $num ? 'selected' : '' ?>><?= e($nama) ?></option><?php endif; endforeach; ?></select></form>
  <div class="acts"><a class="btn btn-line" href="export.php?type=rekap&y=<?= e($y) ?>&m=<?= e($m) ?>"><?= icon('excel', 18) ?> Rekap Excel</a><a class="btn btn-navy" href="export.php?type=surat_masuk&y=<?= e($y) ?>&m=<?= e($m) ?>"><?= icon('download', 18) ?> Agenda masuk</a><a class="btn btn-navy" href="export.php?type=surat_keluar&y=<?= e($y) ?>&m=<?= e($m) ?>"><?= icon('download', 18) ?> Agenda keluar</a><button class="btn btn-red" data-print><?= icon('printer', 18) ?> Cetak rekap</button></div></div>
<div style="display:none" class="print-only"></div>
<h2 style="font-size:22px" class="print-h">Rekapitulasi Surat <?= e(setting('nama_singkat')) ?> Tahun <?= e($y) ?></h2>
<div class="period-summary no-print"><div><span>Periode terpilih</span><b><?= e($periodLabel) ?></b></div><div><span>Surat masuk</span><b><?= $periodMasuk ?></b></div><div><span>Surat keluar</span><b><?= $periodKeluar ?></b></div><div><span>Total surat</span><b><?= $periodMasuk + $periodKeluar ?></b></div></div>
<div class="grid g4" style="margin-bottom:22px">
  <div class="kpi"><div class="ic"><?= icon('inbox', 24) ?></div><div><b><?= $tm ?></b><span>Total surat masuk</span></div></div>
  <div class="kpi red"><div class="ic"><?= icon('send', 24) ?></div><div><b><?= $tk ?></b><span>Total surat keluar</span></div></div>
  <div class="kpi lime"><div class="ic"><?= icon('check', 24) ?></div><div><b><?= $tm ? round($selesai / $tm * 100) : 0 ?>%</b><span>Surat masuk selesai</span><small><?= $selesai ?> dari <?= $tm ?> surat</small></div></div>
  <div class="kpi blue"><div class="ic"><?= icon('mail', 24) ?></div><div><b><?= $online ?></b><span>Masuk lewat web</span><small>Kirim surat online</small></div></div>
</div>
<div class="grid g-main">
  <div class="card"><h3>Surat per bulan</h3><div style="height:300px"><canvas id="cBulan" aria-label="Grafik surat per bulan"></canvas></div></div>
  <div class="card"><h3>Surat masuk menurut sifat</h3><div style="height:300px"><?php if ($sifat): ?><canvas id="cSifat"></canvas><?php else: ?><p class="muted">Belum ada data.</p><?php endif; ?></div></div>
</div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3>Tabel rekap bulanan</h3><span class="small muted">Pilih bulan di atas untuk melihat hitungan periode.</span></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Bulan</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Total</th></tr></thead><tbody>
    <?php for ($m = 1; $m <= 12; $m++): ?><tr><td><?= BULAN[$m] ?></td><td class="num"><?= $bm[$m] ?></td><td class="num"><?= $bk[$m] ?></td><td class="num"><b><?= $bm[$m] + $bk[$m] ?></b></td></tr><?php endfor; ?></tbody>
    <tfoot><tr><td>Jumlah</td><td class="num"><?= $tm ?></td><td class="num"><?= $tk ?></td><td class="num"><?= $tm + $tk ?></td></tr></tfoot></table></div></div>
  <div>
    <div class="card"><h3>Status surat masuk</h3><?php foreach (status_surat_list() as $k => $l): $c = $status[$k] ?? 0; ?><div style="margin-bottom:12px"><div style="display:flex;justify-content:space-between"><span><?= $l ?></span><b><?= $c ?></b></div><div class="bar"><i style="width:<?= $tm ? round($c / $tm * 100) : 0 ?>%"></i></div></div><?php endforeach; ?></div>
    <div class="card"><h3>Pengirim terbanyak</h3><?php if (!$top): ?><p class="muted">Belum ada data.</p><?php else: ?><ul class="list-plain"><?php foreach ($top as $t): ?><li><span><?= e($t['pengirim']) ?></span><b><?= $t['c'] ?> surat</b></li><?php endforeach; ?></ul><?php endif; ?></div>
  </div>
</div>
<div class="card"><h3>Jumlah surat menurut klasifikasi</h3><div class="table-wrap"><table class="tbl"><thead><tr><th>Kode</th><th>Klasifikasi</th><th class="num">Masuk</th><th class="num">Keluar</th><th style="width:30%">Proporsi</th></tr></thead><tbody>
  <?php foreach ($klas as $k): $t = $k['masuk'] + $k['keluar']; ?><tr><td><b><?= e($k['kode']) ?></b></td><td><?= e($k['nama']) ?></td><td class="num"><?= $k['masuk'] ?></td><td class="num"><?= $k['keluar'] ?></td><td><div class="bar"><i style="width:<?= round($t / $maxk * 100) ?>%"></i></div></td></tr><?php endforeach; ?></tbody></table></div></div>
<style>.print-h{display:none}@media print{.print-h{display:block;margin-bottom:14px}.grid.g-main canvas{max-height:260px}}</style>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
