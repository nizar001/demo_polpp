<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator', 'pimpinan');

$th = (int)(get('tahun') ?: date('Y'));
$mon = array_fill(1, 12, ['m' => 0, 'k' => 0]);
foreach (rows('SELECT tgl_terima d FROM surat_masuk WHERE tahun=? OR tgl_terima LIKE ?', [$th, "$th-%"]) as $r) if ($r['d']) $mon[(int)substr($r['d'], 5, 2)]['m']++;
foreach (rows('SELECT tgl_surat d FROM surat_keluar WHERE tgl_surat LIKE ?', ["$th-%"]) as $r) if ($r['d']) $mon[(int)substr($r['d'], 5, 2)]['k']++;
$tot = ['m' => array_sum(array_column($mon, 'm')), 'k' => array_sum(array_column($mon, 'k'))];
$sifat = rows('SELECT sifat, COUNT(*) n FROM surat_masuk WHERE tgl_terima LIKE ? GROUP BY sifat ORDER BY n DESC', ["$th-%"]);
$asal = rows('SELECT pengirim, COUNT(*) n FROM surat_masuk WHERE tgl_terima LIKE ? GROUP BY pengirim ORDER BY n DESC LIMIT 5', ["$th-%"]);
$disp = ['total' => (int)val('SELECT COUNT(*) FROM disposisi WHERE created_at LIKE ?', ["$th-%"]), 'selesai' => (int)val("SELECT COUNT(*) FROM disposisi WHERE created_at LIKE ? AND status='Selesai'", ["$th-%"] )];
$max = max(1, ...array_values(array_map(fn($b) => max($b['m'], $b['k']), $mon)));
$max = max(4, (int)(ceil($max / 4) * 4));

if (get('export') === '1') {
    $o = [['Bulan', 'Surat Masuk', 'Surat Keluar']];
    foreach ($mon as $i => $b) $o[] = [BULAN_ID[$i], $b['m'], $b['k']];
    $o[] = ['TOTAL ' . $th, $tot['m'], $tot['k']];
    log_act('Ekspor laporan persuratan', (string)$th);
    send_temp_file(xlsx_write($o, "Rekap $th"), "Rekap_Persuratan_$th.xlsx");
}
$years = array_unique(array_merge([(int)date('Y')], array_map('intval', array_column(rows('SELECT DISTINCT tahun FROM surat_masuk WHERE tahun IS NOT NULL'), 'tahun')), array_map('intval', array_column(rows('SELECT DISTINCT tahun FROM surat_keluar WHERE tahun IS NOT NULL'), 'tahun'))));
rsort($years);
admin_header('Laporan', 'laporan.php');
page_head('Laporan & statistik ' . $th, 'Ringkasan kegiatan persuratan dan disposisi.');
?>
<form class="filters" method="get"><select class="inp" name="tahun" data-auto><?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= $y === $th ? 'selected' : '' ?>>Tahun <?= $y ?></option><?php endforeach; ?></select>
  <a class="btn btn-ghost" href="?tahun=<?= $th ?>&export=1"><?= icon('download', 16) ?> Ekspor Excel</a><button type="button" class="btn btn-ghost" data-print><?= icon('printer', 16) ?> Cetak laporan</button></form>

<div class="grid g3">
  <div class="card stat"><div class="stat-ic ic-blue"><?= icon('inbox', 24) ?></div><div><b><?= $tot['m'] ?></b><span>Surat masuk</span></div></div>
  <div class="card stat"><div class="stat-ic ic-green"><?= icon('send', 24) ?></div><div><b><?= $tot['k'] ?></b><span>Surat keluar</span></div></div>
  <div class="card stat"><div class="stat-ic ic-amber"><?= icon('share', 24) ?></div><div><b><?= $disp['selesai'] ?>/<?= $disp['total'] ?></b><span>Disposisi selesai</span></div></div>
</div>

<div class="card mt"><div class="card-h"><h3>Tren bulanan <?= $th ?></h3><div class="chart-legend"><span><i style="background:var(--blue2)"></i>Masuk</span><span><i style="background:var(--gold2)"></i>Keluar</span></div></div>
  <?php $W = 900; $H = 220; $gap = ($W - 40) / 12; $bw = 20; ?>
  <svg class="svgchart" viewBox="0 0 <?= $W ?> <?= $H + 26 ?>" width="100%" role="img" aria-label="Grafik bulanan surat masuk dan keluar">
    <?php for ($g = 0; $g <= 4; $g++): $y = 10 + ($H - 10) * $g / 4; ?><line class="grid-l" x1="30" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>"/><text x="24" y="<?= $y + 4 ?>" text-anchor="end"><?= (int)round($max * (1 - $g / 4)) ?></text><?php endfor; ?>
    <?php foreach ($mon as $i => $b): $x = 40 + ($i - 1) * $gap + ($gap - 2 * $bw - 4) / 2; foreach ([['m', 'var(--blue2)', 'masuk'], ['k', 'var(--gold2)', 'keluar']] as $j => [$key, $col, $nm]): $h = ($H - 10) * $b[$key] / $max; ?>
      <rect x="<?= $x + $j * ($bw + 4) ?>" y="<?= $H - $h ?>" width="<?= $bw ?>" height="<?= max(0, $h) ?>" rx="4" fill="<?= $col ?>"><title><?= e(BULAN_ID[$i]) ?>: <?= $b[$key] ?> <?= $nm ?></title></rect><?php endforeach; ?>
      <text x="<?= $x + $bw + 2 ?>" y="<?= $H + 18 ?>" text-anchor="middle"><?= e(mb_substr(BULAN_ID[$i], 0, 3)) ?></text><?php endforeach; ?>
  </svg></div>

<div class="grid g2 mt">
  <div class="card"><div class="card-h"><h3>Surat masuk menurut sifat</h3></div><?php if (!$sifat): ?><p class="muted">Belum ada data.</p><?php endif; $sm = max(1, array_sum(array_column($sifat, 'n'))); foreach ($sifat as $r): ?>
    <div style="margin-bottom:12px"><div class="row-flex" style="justify-content:space-between"><span><?= e($r['sifat']) ?></span><b><?= (int)$r['n'] ?></b></div><div class="bar-h"><i style="width:<?= round($r['n'] / $sm * 100) ?>%"></i></div></div><?php endforeach; ?></div>
  <div class="card"><div class="card-h"><h3>Pengirim surat terbanyak</h3></div><?php if (!$asal): ?><p class="muted">Belum ada data.</p><?php endif; ?><ul class="list-plain"><?php foreach ($asal as $i => $r): ?><li><span class="pill-num"><?= $i + 1 ?></span><span style="flex:1"><?= e($r['pengirim']) ?></span><b><?= (int)$r['n'] ?></b></li><?php endforeach; ?></ul></div>
</div>
<?php admin_footer();
