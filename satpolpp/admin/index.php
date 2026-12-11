<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$th = (int)date('Y');
$uid = (int)$u['id'];

$c = [
    'masuk'   => (int)val('SELECT COUNT(*) FROM surat_masuk WHERE tahun=?', [$th]),
    'keluar'  => (int)val('SELECT COUNT(*) FROM surat_keluar WHERE tahun=?', [$th]),
    'baru'    => (int)val("SELECT COUNT(*) FROM surat_masuk WHERE status='Baru'"),
    'dispo'   => (int)val("SELECT COUNT(*) FROM disposisi WHERE kepada=? AND status<>'Selesai'", [$uid]),
    'draft'   => (int)val("SELECT COUNT(*) FROM surat_keluar WHERE status='Draft'"),
];
// Grafik 6 bulan terakhir
$bulan = [];
for ($i = 5; $i >= 0; $i--) { $t = strtotime("first day of -$i month"); $bulan[date('Y-m', $t)] = ['l' => mb_substr(BULAN_ID[(int)date('n', $t)], 0, 3), 'm' => 0, 'k' => 0]; }
$from = array_key_first($bulan) . '-01';
foreach (rows('SELECT tgl_terima d FROM surat_masuk WHERE tgl_terima>=?', [$from]) as $r) { $k = substr((string)$r['d'], 0, 7); if (isset($bulan[$k])) $bulan[$k]['m']++; }
foreach (rows('SELECT tgl_surat d FROM surat_keluar WHERE tgl_surat>=?', [$from]) as $r) { $k = substr((string)$r['d'], 0, 7); if (isset($bulan[$k])) $bulan[$k]['k']++; }
$max = max(1, ...array_values(array_map(fn($b) => max($b["m"], $b["k"]), $bulan)));
$max = max(4, (int)(ceil($max / 4) * 4)); // kelipatan 4 agar angka sumbu bulat

$dispo = rows("SELECT d.id,d.batas,d.prioritas,d.status,s.perihal,s.pengirim FROM disposisi d JOIN surat_masuk s ON s.id=d.surat_id WHERE d.kepada=? AND d.status<>'Selesai' ORDER BY d.batas IS NULL, d.batas LIMIT 5", [$uid]);
$sm = rows('SELECT id,no_surat,pengirim,perihal,tgl_terima,sifat,status FROM surat_masuk ORDER BY id DESC LIMIT 5');
$sk = rows('SELECT id,no_surat,tujuan,perihal,tgl_surat,status FROM surat_keluar ORDER BY id DESC LIMIT 5');

$jam = (int)date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));

// Panduan awal untuk admin/operator
$onb = [];
if (can('operator')) {
    $S = settings();
    $onb = [
        ['Lengkapi identitas & pejabat penandatangan', ($S['pejabat_nama'] ?? '') !== 'NAMA KEPALA SATPOL PP', 'pengaturan.php'],
        ['Isi alamat & kontak di profil instansi', ($S['telp'] ?? '') !== '' || ($S['email'] ?? '') !== '', 'profil.php'],
        ['Catat surat masuk pertama', (int)val('SELECT COUNT(*) FROM surat_masuk') > 0, 'surat_masuk.php?act=form'],
        ['Buat surat keluar pertama', (int)val('SELECT COUNT(*) FROM surat_keluar') > 0, 'buat_surat.php'],
    ];
    if (count(array_filter($onb, fn($o) => $o[1])) === count($onb)) $onb = [];
}

admin_header('Dashboard', 'index.php');
?>
<div class="card hero-card">
  <h2><?= e($salam) ?>, <?= e(explode(' ', $u['nama'])[0]) ?> 👋</h2>
  <p>Hari ini <?= e(hari_id(date('Y-m-d'))) ?>, <?= e(tgl_id(date('Y-m-d'))) ?>.
    <?php if ($c['dispo']): ?>Ada <b><?= $c['dispo'] ?> disposisi</b> menunggu tindakan Anda.<?php else: ?>Tidak ada disposisi yang menunggu Anda.<?php endif; ?></p>
  <div class="actions">
    <?php if (can('operator')): ?><a class="btn btn-gold" href="<?= e(url('admin/buat_surat.php')) ?>"><?= icon('edit', 17) ?> Buat surat</a>
    <a class="btn btn-ghost" href="<?= e(url('admin/surat_masuk.php?act=form')) ?>"><?= icon('inbox', 17) ?> Catat surat masuk</a><?php endif; ?>
    <a class="btn btn-ghost" href="<?= e(url('admin/disposisi.php')) ?>"><?= icon('share', 17) ?> Disposisi saya</a>
  </div>
</div>

<div class="grid g3 mt">
  <a class="card stat" href="<?= e(url('admin/surat_masuk.php')) ?>" style="text-decoration:none;color:inherit"><div class="stat-ic ic-blue"><?= icon('inbox', 24) ?></div><div><b><?= $c['masuk'] ?></b><span>Surat masuk <?= $th ?></span><small><?= $c['baru'] ?> belum didisposisikan</small></div></a>
  <a class="card stat" href="<?= e(url('admin/surat_keluar.php')) ?>" style="text-decoration:none;color:inherit"><div class="stat-ic ic-green"><?= icon('send', 24) ?></div><div><b><?= $c['keluar'] ?></b><span>Surat keluar <?= $th ?></span><small><?= $c['draft'] ?> masih draft</small></div></a>
  <a class="card stat" href="<?= e(url('admin/disposisi.php')) ?>" style="text-decoration:none;color:inherit"><div class="stat-ic ic-amber"><?= icon('share', 24) ?></div><div><b><?= $c['dispo'] ?></b><span>Disposisi untuk saya</span><small>belum selesai</small></div></a>
</div>

<div class="grid g-main mt">
  <div class="card">
    <div class="card-h"><h3>Aktivitas surat 6 bulan terakhir</h3><div class="chart-legend"><span><i style="background:var(--blue2)"></i>Masuk</span><span><i style="background:var(--gold2)"></i>Keluar</span></div></div>
    <?php $W = 560; $H = 210; $bw = 22; $gap = ($W - 40) / 6; ?>
    <svg class="svgchart" viewBox="0 0 <?= $W ?> <?= $H + 26 ?>" width="100%" role="img" aria-label="Grafik surat masuk dan keluar per bulan">
      <?php for ($g = 0; $g <= 4; $g++): $y = 10 + ($H - 10) * $g / 4; ?><line class="grid-l" x1="30" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>"/><text x="24" y="<?= $y + 4 ?>" text-anchor="end"><?= (int)round($max * (1 - $g / 4)) ?></text><?php endfor; ?>
      <?php $i = 0; foreach ($bulan as $b): $x = 40 + $i * $gap + ($gap - 2 * $bw - 4) / 2;
        $hm = ($H - 10) * $b['m'] / $max; $hk = ($H - 10) * $b['k'] / $max; ?>
        <rect x="<?= $x ?>" y="<?= $H - $hm ?>" width="<?= $bw ?>" height="<?= max(0, $hm) ?>" rx="5" fill="var(--blue2)"><title><?= e($b['l']) ?>: <?= $b['m'] ?> surat masuk</title></rect>
        <rect x="<?= $x + $bw + 4 ?>" y="<?= $H - $hk ?>" width="<?= $bw ?>" height="<?= max(0, $hk) ?>" rx="5" fill="var(--gold2)"><title><?= e($b['l']) ?>: <?= $b['k'] ?> surat keluar</title></rect>
        <text x="<?= $x + $bw + 2 ?>" y="<?= $H + 18 ?>" text-anchor="middle"><?= e($b['l']) ?></text>
      <?php $i++; endforeach; ?>
    </svg>
  </div>
  <div class="card">
    <div class="card-h"><h3>Disposisi saya</h3><a href="<?= e(url('admin/disposisi.php')) ?>" class="small">Semua</a></div>
    <?php if (!$dispo): ?><div class="empty" style="padding:26px 0"><div class="empty-ic"><?= icon('check', 28) ?></div><p style="margin:0">Semua beres. Tidak ada disposisi tertunda.</p></div>
    <?php else: ?><ul class="list-plain"><?php foreach ($dispo as $d): $late = $d['batas'] && $d['batas'] < date('Y-m-d'); ?>
      <li><div style="flex:1;min-width:0"><a class="t-main" href="<?= e(url('admin/disposisi.php?id=' . $d['id'])) ?>"><?= e(excerpt($d['perihal'], 60)) ?></a>
        <div class="t-sub">dari <?= e($d['pengirim']) ?></div></div>
        <div style="text-align:right"><?= badge($d['prioritas']) ?><div class="t-sub" style="<?= $late ? 'color:var(--err);font-weight:600' : '' ?>"><?= $d['batas'] ? ($late ? 'Lewat ' : 'Batas ') . e(tgl_id($d['batas'], true)) : 'tanpa batas' ?></div></div></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div>
</div>

<?php if ($onb): ?>
<div class="card mt"><div class="card-h"><h3>Langkah awal agar sistem siap dipakai</h3></div><ul class="list-plain onboard">
  <?php foreach ($onb as [$t, $ok, $f]): ?><li class="<?= $ok ? 'ok' : '' ?>"><span class="tick"><?= icon('check', 13) ?></span><span style="flex:1"><?= e($t) ?></span><?php if (!$ok): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/' . $f)) ?>">Kerjakan</a><?php endif; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="grid g2 mt">
  <div class="card p0"><div class="card-h" style="padding:18px 20px 0"><h3>Surat masuk terbaru</h3><a class="small" href="<?= e(url('admin/surat_masuk.php')) ?>">Lihat semua</a></div>
    <div class="table-wrap"><table class="table"><tbody>
    <?php foreach ($sm as $r): ?><tr><td><a class="t-main" href="<?= e(url('admin/surat_masuk.php?id=' . $r['id'])) ?>"><?= e(excerpt($r['perihal'], 55)) ?></a><div class="t-sub"><?= e($r['pengirim']) ?> · <?= e(tgl_id($r['tgl_terima'], true)) ?></div></td><td style="text-align:right"><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$sm): ?><tr><td class="muted">Belum ada surat masuk.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="card p0"><div class="card-h" style="padding:18px 20px 0"><h3>Surat keluar terbaru</h3><a class="small" href="<?= e(url('admin/surat_keluar.php')) ?>">Lihat semua</a></div>
    <div class="table-wrap"><table class="table"><tbody>
    <?php foreach ($sk as $r): ?><tr><td><a class="t-main" href="<?= e(url('admin/surat_keluar.php?id=' . $r['id'])) ?>"><?= e(excerpt($r['perihal'], 55)) ?></a><div class="t-sub">kepada <?= e($r['tujuan']) ?> · <?= e(tgl_id($r['tgl_surat'], true)) ?></div></td><td style="text-align:right"><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$sk): ?><tr><td class="muted">Belum ada surat keluar.</td></tr><?php endif; ?></tbody></table></div></div>
</div>


<?php admin_footer();
