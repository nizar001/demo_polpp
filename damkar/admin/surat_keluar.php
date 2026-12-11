<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Surat keluar'; $active = 'surat_keluar';
if (is_post()) {
    require_role('admin', 'operator'); csrf_check();
    if (post('act') === 'hapus' && ($r = row('SELECT * FROM surat_keluar WHERE id = ?', [(int) post('id')]))) {
        hapus_file($r['file']); q('DELETE FROM surat_keluar WHERE id = ?', [$r['id']]); log_act('hapus_surat_keluar', $r['no_surat']); flash('Surat keluar dihapus.');
    }
    redirect('surat_keluar.php?' . http_build_query(array_diff_key($_GET, ['page' => 1])));
}
$q = get('q'); $sf = get('sifat'); $y = get('y', date('Y'));
$w = '1=1'; $p = [];
if ($y !== 'all') { $w .= ' AND SUBSTR(tgl_surat,1,4) = ?'; $p[] = $y; }
if ($sf !== '') { $w .= ' AND sifat = ?'; $p[] = $sf; }
if ($q !== '') { $w .= ' AND (no_surat LIKE ? OR tujuan LIKE ? OR perihal LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$pg = paginate((int) val("SELECT COUNT(*) FROM surat_keluar WHERE $w", $p), 15, (int) get('page', 1));
$list = rows("SELECT id, no_surat, tgl_surat, tujuan, perihal, sifat, jenis, status, token, dibagikan, arsip, batch FROM surat_keluar WHERE $w ORDER BY tgl_surat DESC, id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="card-h"><form class="toolbar" method="get" style="margin:0;flex:1">
  <div class="grow"><label class="small muted" for="q">Cari</label><input class="in" style="width:100%" id="q" name="q" value="<?= e($q) ?>" placeholder="No. surat, tujuan, perihal"></div>
  <div><label class="small muted" for="y">Tahun</label><select class="in" id="y" name="y" data-autosubmit><option value="all">Semua</option><?php foreach (daftar_tahun() as $yy): ?><option <?= $y == $yy ? 'selected' : '' ?>><?= $yy ?></option><?php endforeach; ?></select></div>
  <div><label class="small muted" for="sifat">Sifat</label><select class="in" id="sifat" name="sifat" data-autosubmit><option value="">Semua</option><?php foreach (sifat_list() as $k => $l): ?><option value="<?= $k ?>" <?= $sf === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-navy"><?= icon('search', 18) ?> Cari</button></form>
  <div class="acts"><a class="btn btn-line" href="export.php?type=surat_keluar&y=<?= e($y === 'all' ? date('Y') : $y) ?>"><?= icon('excel', 18) ?> Ekspor Excel</a>
  <?php if (has_role('admin', 'operator')): ?><a class="btn btn-red" href="buat_surat.php"><?= icon('plus', 18) ?> Buat surat</a><?php endif; ?></div></div>
<?php if (!$list): ?><div class="empty">Belum ada surat keluar<?= $q ? ' yang cocok' : '' ?>.</div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>No. surat</th><th>Tujuan dan perihal</th><th>Sifat</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($list as $s): ?><tr>
  <td><a class="t" href="surat_keluar_detail.php?id=<?= $s['id'] ?>"><?= e($s['no_surat']) ?></a><span class="sub"><?= e(tgl_pendek($s['tgl_surat'])) ?></span></td>
  <td style="min-width:260px"><span class="t"><?= e($s['tujuan']) ?></span><span class="sub"><?= e($s['perihal']) ?> · <?= e($s['jenis'] ?? '') ?></span></td>
  <td><?= badge($s['sifat']) ?></td>
  <td><?= $s['status'] === 'draft' ? '<span class="pill draft">Draft</span> ' : '' ?><?= $s['dibagikan'] ? '<span class="badge b-online">Dibagikan WA</span> ' : '' ?><?= $s['arsip'] ? '<span class="badge">Diarsipkan</span>' : '' ?><?= $s['batch'] ? '<span class="sub">Gabungan ' . e($s['batch']) . '</span>' : '' ?></td>
  <td><div class="acts"><a class="btn-ico" title="Lihat, cetak, bagikan" href="surat_keluar_detail.php?id=<?= $s['id'] ?>"><?= icon('eye', 17) ?></a>
  <?php if (has_role('admin', 'operator')): ?><a class="btn-ico" title="Ubah di editor" href="buat_surat.php?id=<?= $s['id'] ?>"><?= icon('edit', 17) ?></a>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn-ico del" title="Hapus" data-confirm="Hapus surat keluar ini?"><?= icon('trash', 17) ?></button></form><?php endif; ?></div></td>
</tr><?php endforeach; ?></tbody></table></div><?= pagination_html($pg) ?><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
