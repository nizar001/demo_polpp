<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator', 'pimpinan');

$qv = get('q'); $jn = get('jenis'); $th = get('tahun'); $kl = get('klas');
$sqlM = "SELECT 'Masuk' jenis, id, no_surat, tgl_terima tgl, pengirim pihak, perihal, klasifikasi, status, file FROM surat_masuk";
$sqlK = "SELECT 'Keluar' jenis, id, no_surat, tgl_surat tgl, tujuan pihak, perihal, klasifikasi, status, file FROM surat_keluar";
$parts = [];
if ($jn !== 'Keluar') $parts[] = $sqlM;
if ($jn !== 'Masuk') $parts[] = $sqlK;
$union = '(' . implode(' UNION ALL ', $parts) . ') a';
$w = ['1=1']; $p = [];
if ($qv !== '') { $w[] = '(no_surat LIKE ? OR pihak LIKE ? OR perihal LIKE ?)'; array_push($p, "%$qv%", "%$qv%", "%$qv%"); }
if ($th !== '') { $w[] = "tgl LIKE ?"; $p[] = ((int)$th) . '-%'; }
if ($kl !== '') { $w[] = 'klasifikasi=?'; $p[] = $kl; }
$where = implode(' AND ', $w);

if (get('export') === '1') {
    $out = [['Jenis', 'Nomor Surat', 'Tanggal', 'Pihak (Pengirim/Tujuan)', 'Perihal', 'Klasifikasi', 'Status']];
    foreach (rows("SELECT * FROM $union WHERE $where ORDER BY tgl DESC", $p) as $r) $out[] = [$r['jenis'], $r['no_surat'], $r['tgl'], $r['pihak'], $r['perihal'], $r['klasifikasi'], $r['status']];
    log_act('Ekspor arsip', (count($out) - 1) . ' surat');
    send_temp_file(xlsx_write($out, 'Arsip Surat'), 'Arsip_Surat_' . date('Ymd') . '.xlsx');
}

$pg = paginate("$union WHERE $where", $p, 20, '*', 'ORDER BY tgl DESC, id DESC');
$tahunList = [];
foreach (['surat_masuk' => 'tgl_terima', 'surat_keluar' => 'tgl_surat'] as $t => $c) foreach (rows("SELECT DISTINCT SUBSTR($c,1,4) y FROM $t WHERE $c IS NOT NULL") as $x) if ($x['y']) $tahunList[$x['y']] = 1;
krsort($tahunList);
admin_header('Arsip Surat', 'arsip.php');
page_head('Arsip surat', 'Seluruh surat masuk dan keluar dalam satu tempat pencarian.', '<a class="btn btn-ghost" href="?' . e(http_build_query(array_merge($_GET, ['export' => 1]))) . '">' . icon('download', 16) . ' Ekspor Excel</a>');
?>
<form class="filters" method="get"><div class="search grow"><?= icon('search', 16) ?><input type="search" name="q" placeholder="Cari nomor, pengirim/tujuan, perihal…" value="<?= e($qv) ?>"></div>
  <select class="inp" name="jenis" data-auto><option value="">Masuk &amp; keluar</option><option value="Masuk" <?= $jn === 'Masuk' ? 'selected' : '' ?>>Surat masuk</option><option value="Keluar" <?= $jn === 'Keluar' ? 'selected' : '' ?>>Surat keluar</option></select>
  <select class="inp" name="tahun" data-auto><option value="">Semua tahun</option><?php foreach (array_keys($tahunList) as $y): ?><option <?= (string)$y === $th ? 'selected' : '' ?>><?= e((string)$y) ?></option><?php endforeach; ?></select>
  <select class="inp" name="klas" data-auto><option value="">Semua klasifikasi</option><?= opt_list(KLASIFIKASI, $kl, true) ?></select><button class="btn btn-ghost">Cari</button><?php if ($qv . $jn . $th . $kl !== ''): ?><a class="btn btn-ghost" href="arsip.php">Reset</a><?php endif; ?></form>
<div class="card p0">
<?php if (!$pg['rows']): ?><div class="empty"><div class="empty-ic"><?= icon('archive', 32) ?></div><h2>Arsip kosong</h2><p>Surat yang dicatat atau dibuat akan otomatis tersimpan di sini.</p></div>
<?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Jenis</th><th>Nomor &amp; perihal</th><th>Tanggal</th><th>Klasifikasi</th><th>Status</th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): $href = $r['jenis'] === 'Masuk' ? 'surat_masuk.php?id=' : 'surat_keluar.php?id='; ?><tr>
  <td><?= $r['jenis'] === 'Masuk' ? '<span class="badge b-blue">Masuk</span>' : '<span class="badge b-green">Keluar</span>' ?></td>
  <td><a class="t-main" href="<?= e(url('admin/' . $href . $r['id'])) ?>"><?= e(excerpt($r['perihal'], 70)) ?></a><div class="t-sub"><?= e($r['no_surat']) ?> · <?= e($r['pihak']) ?> <?= $r['file'] ? icon('file', 13) : '' ?></div></td>
  <td><?= e(tgl_id($r['tgl'], true)) ?></td><td><?= $r['klasifikasi'] ? e($r['klasifikasi']) : '-' ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php admin_footer();
