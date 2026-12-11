<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Surat masuk'; $active = 'surat_masuk';
if (is_post()) {
    require_role('admin', 'operator'); csrf_check();
    if (post('act') === 'hapus' && ($r = row('SELECT * FROM surat_masuk WHERE id = ?', [(int) post('id')]))) {
        hapus_file($r['file']); q('DELETE FROM disposisi WHERE surat_id = ?', [$r['id']]); q('DELETE FROM surat_masuk WHERE id = ?', [$r['id']]);
        log_act('hapus_surat_masuk', $r['no_agenda'] . ' - ' . $r['perihal']); flash('Surat masuk dihapus.');
    }
    redirect('surat_masuk.php?' . http_build_query(array_diff_key($_GET, ['page' => 1])));
}
$q = get('q'); $st = get('status'); $sf = get('sifat'); $y = get('y', date('Y'));
$w = '1=1'; $p = [];
if ($y !== 'all') { $w .= ' AND SUBSTR(m.tgl_terima,1,4) = ?'; $p[] = $y; }
if ($st !== '') { $w .= ' AND m.status = ?'; $p[] = $st; }
if ($sf !== '') { $w .= ' AND m.sifat = ?'; $p[] = $sf; }
if ($q !== '') { $w .= ' AND (m.no_agenda LIKE ? OR m.no_surat LIKE ? OR m.pengirim LIKE ? OR m.perihal LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
$pg = paginate((int) val("SELECT COUNT(*) FROM surat_masuk m WHERE $w", $p), 15, (int) get('page', 1));
$list = rows("SELECT m.* FROM surat_masuk m WHERE $w ORDER BY m.tgl_terima DESC, m.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$cnt = []; foreach (rows('SELECT status, COUNT(*) AS c FROM surat_masuk' . ($y !== 'all' ? ' WHERE SUBSTR(tgl_terima,1,4) = ?' : '') . ' GROUP BY status', $y !== 'all' ? [$y] : []) as $r) $cnt[$r['status']] = $r['c'];
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="card-h" style="margin-bottom:14px"><div class="chips" style="margin:0">
  <a class="chip <?= $st === '' ? 'on' : '' ?>" href="?y=<?= e($y) ?>">Semua (<?= array_sum($cnt) ?>)</a>
  <?php foreach (status_surat_list() as $k => $l): ?><a class="chip <?= $st === $k ? 'on' : '' ?>" href="?y=<?= e($y) ?>&status=<?= $k ?>"><?= $l ?> (<?= $cnt[$k] ?? 0 ?>)</a><?php endforeach; ?></div>
  <div class="acts"><a class="btn btn-line" href="export.php?type=surat_masuk&y=<?= e($y === 'all' ? date('Y') : $y) ?>&status=<?= e($st) ?>"><?= icon('excel', 18) ?> Ekspor Excel</a>
  <?php if (has_role('admin', 'operator')): ?><a class="btn btn-red" href="surat_masuk_form.php"><?= icon('plus', 18) ?> Catat surat masuk</a><?php endif; ?></div></div>
<form class="toolbar" method="get">
  <div class="grow"><label class="small muted" for="q">Cari</label><input class="in" style="width:100%" id="q" name="q" value="<?= e($q) ?>" placeholder="No. agenda, no. surat, pengirim, perihal"></div>
  <div><label class="small muted" for="y">Tahun</label><select class="in" id="y" name="y" data-autosubmit><option value="all">Semua</option><?php foreach (daftar_tahun() as $yy): ?><option <?= $y == $yy ? 'selected' : '' ?>><?= $yy ?></option><?php endforeach; ?></select></div>
  <div><label class="small muted" for="sifat">Sifat</label><select class="in" id="sifat" name="sifat" data-autosubmit><option value="">Semua</option><?php foreach (sifat_list() as $k => $l): ?><option value="<?= $k ?>" <?= $sf === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <input type="hidden" name="status" value="<?= e($st) ?>"><button class="btn btn-navy"><?= icon('search', 18) ?> Cari</button>
</form>
<?php if (!$list): ?><div class="empty">Tidak ada surat masuk yang cocok. <?php if (has_role('admin', 'operator')): ?><a href="surat_masuk_form.php" style="color:var(--red);font-weight:700">Catat surat pertama</a><?php endif; ?></div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>No. agenda</th><th>Pengirim dan perihal</th><th>Nomor surat</th><th>Jenis surat</th><th>Sifat</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($list as $s): ?><tr>
  <td><a class="t" href="surat_masuk_detail.php?id=<?= $s['id'] ?>"><?= e($s['no_agenda']) ?></a><span class="sub">Diterima <?= e(tgl_pendek($s['tgl_terima'])) ?></span><?= $s['sumber'] === 'online' ? badge('online') : '' ?></td>
  <td style="min-width:260px"><span class="t"><?= e($s['pengirim']) ?></span><span class="sub"><?= e($s['perihal']) ?></span></td>
  <td><?= e($s['no_surat'] ?: '-') ?><span class="sub"><?= e(tgl_pendek($s['tgl_surat'])) ?></span></td>
  <td><?= e($s['jenis'] ?: 'Lainnya') ?></td><td><?= badge($s['sifat']) ?></td>
  <td><?= badge(status_surat_list()[$s['status']] ?? $s['status'], $s['status']) ?><?= $s['arsip'] ? '<span class="sub">Diarsipkan</span>' : '' ?></td>
  <td><div class="acts"><a class="btn-ico" title="Detail dan disposisi" href="surat_masuk_detail.php?id=<?= $s['id'] ?>"><?= icon('eye', 17) ?></a>
  <?php if (has_role('admin', 'operator')): ?><a class="btn-ico" title="Ubah" href="surat_masuk_form.php?id=<?= $s['id'] ?>"><?= icon('edit', 17) ?></a>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn-ico del" title="Hapus" data-confirm="Hapus surat ini beserta disposisinya?"><?= icon('trash', 17) ?></button></form><?php endif; ?></div></td>
</tr><?php endforeach; ?></tbody></table></div><?= pagination_html($pg) ?><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
