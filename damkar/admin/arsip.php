<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Arsip surat'; $active = 'arsip';
$edit = has_role('admin', 'operator');
if (is_post() && $edit) {
    csrf_check(); $tb = post('jenis') === 'keluar' ? 'surat_keluar' : 'surat_masuk'; $i = (int) post('id');
    if (post('act') === 'arsip') { update($tb, ['arsip' => 1, 'lokasi_arsip' => nullable(post('lokasi')), 'tgl_arsip' => today()], 'id = ?', [$i]); log_act('arsip', "$tb #$i"); flash('Surat diarsipkan.'); }
    elseif (post('act') === 'unarsip') { update($tb, ['arsip' => 0, 'lokasi_arsip' => null, 'tgl_arsip' => null], 'id = ?', [$i]); flash('Surat dikeluarkan dari arsip.'); }
    redirect('arsip.php?' . http_build_query(array_diff_key($_GET, ['page' => 1])));
}
$tab = get('tab') === 'siap' ? 'siap' : 'arsip';
$q = get('q'); $jn = get('jenis');
if ($tab === 'arsip') {
    $w = '1=1'; $p = [];
    if (in_array($jn, ['masuk', 'keluar'], true)) { $w .= ' AND jenis = ?'; $p[] = $jn; }
    if ($q !== '') { $w .= ' AND (nomor LIKE ? OR perihal LIKE ? OR pihak LIKE ? OR lokasi_arsip LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
    $base = "(SELECT 'masuk' AS jenis, id, no_agenda AS nomor, perihal, pengirim AS pihak, tgl_terima AS tgl, lokasi_arsip, tgl_arsip, file FROM surat_masuk WHERE arsip = 1
              UNION ALL SELECT 'keluar', id, no_surat, perihal, tujuan, tgl_surat, lokasi_arsip, tgl_arsip, file FROM surat_keluar WHERE arsip = 1) a";
    $pg = paginate((int) val("SELECT COUNT(*) FROM $base WHERE $w", $p), 15, (int) get('page', 1));
    $list = rows("SELECT * FROM $base WHERE $w ORDER BY tgl_arsip DESC, tgl DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
} else {
    $base = "(SELECT 'masuk' AS jenis, id, no_agenda AS nomor, perihal, pengirim AS pihak, tgl_terima AS tgl, status FROM surat_masuk WHERE arsip = 0 AND status = 'selesai'
              UNION ALL SELECT 'keluar', id, no_surat, perihal, tujuan, tgl_surat, 'final' FROM surat_keluar WHERE arsip = 0) a";
    $pg = paginate((int) val("SELECT COUNT(*) FROM $base"), 15, (int) get('page', 1));
    $list = rows("SELECT * FROM $base ORDER BY tgl DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
}
$n_arsip = (int) val('SELECT COUNT(*) FROM surat_masuk WHERE arsip = 1') + (int) val('SELECT COUNT(*) FROM surat_keluar WHERE arsip = 1');
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="chips"><a class="chip <?= $tab === 'arsip' ? 'on' : '' ?>" href="?tab=arsip">Arsip tersimpan (<?= $n_arsip ?>)</a><a class="chip <?= $tab === 'siap' ? 'on' : '' ?>" href="?tab=siap">Siap diarsipkan</a></div>
<?php if ($tab === 'arsip'): ?>
<form class="toolbar" method="get"><input type="hidden" name="tab" value="arsip"><div class="grow"><label class="small muted" for="q">Cari arsip</label><input class="in" style="width:100%" id="q" name="q" value="<?= e($q) ?>" placeholder="Nomor, perihal, pihak, lokasi rak"></div>
  <div><label class="small muted" for="jenis">Jenis</label><select class="in" id="jenis" name="jenis" data-autosubmit><option value="">Semua</option><option value="masuk" <?= $jn === 'masuk' ? 'selected' : '' ?>>Surat masuk</option><option value="keluar" <?= $jn === 'keluar' ? 'selected' : '' ?>>Surat keluar</option></select></div><button class="btn btn-navy"><?= icon('search', 18) ?> Cari</button></form>
<?php else: ?><p class="muted">Surat keluar yang belum diarsipkan dan surat masuk berstatus selesai. Isi lokasi rak lalu simpan.</p><?php endif; ?>
<?php if (!$list): ?><div class="empty"><?= $tab === 'arsip' ? 'Belum ada surat yang diarsipkan.' : 'Tidak ada surat yang menunggu diarsipkan.' ?></div><?php else: ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Jenis</th><th>Nomor</th><th>Perihal dan pihak</th><th>Tanggal</th><?= $tab === 'arsip' ? '<th>Lokasi arsip</th>' : '<th>Lokasi rak</th>' ?><th>Aksi</th></tr></thead><tbody>
<?php foreach ($list as $a): $det = $a['jenis'] === 'masuk' ? 'surat_masuk_detail.php?id=' . $a['id'] : 'surat_keluar_detail.php?id=' . $a['id']; ?><tr>
  <td><?= badge($a['jenis'] === 'masuk' ? 'Masuk' : 'Keluar', $a['jenis'] === 'masuk' ? 'baru' : 'segera') ?></td>
  <td><a class="t" href="<?= $det ?>"><?= e($a['nomor']) ?></a></td>
  <td style="min-width:240px"><span class="t"><?= e($a['perihal']) ?></span><span class="sub"><?= e($a['pihak']) ?></span></td>
  <td><?= e(tgl_pendek($a['tgl'])) ?></td>
  <?php if ($tab === 'arsip'): ?><td><b><?= e($a['lokasi_arsip'] ?: '-') ?></b><span class="sub">sejak <?= e(tgl_pendek($a['tgl_arsip'])) ?></span></td>
  <td><div class="acts"><a class="btn-ico" href="<?= $det ?>" title="Buka"><?= icon('eye', 17) ?></a><?php if (!empty($a['file'])): ?><a class="btn-ico" target="_blank" href="<?= e(upload_url($a['file'])) ?>" title="File"><?= icon('file', 17) ?></a><?php endif; ?>
    <?php if ($edit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="unarsip"><input type="hidden" name="jenis" value="<?= $a['jenis'] ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn-ico del" title="Keluarkan dari arsip" data-confirm="Keluarkan dari arsip?"><?= icon('x', 17) ?></button></form><?php endif; ?></div></td>
  <?php else: ?><td colspan="2"><?php if ($edit): ?><form method="post" class="acts"><?= csrf_field() ?><input type="hidden" name="act" value="arsip"><input type="hidden" name="jenis" value="<?= $a['jenis'] ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>"><input class="in" style="min-width:160px;padding:6px 9px" name="lokasi" placeholder="Rak A / Box 1"><button class="btn btn-navy btn-sm"><?= icon('archive', 16) ?> Arsipkan</button></form><?php endif; ?></td><?php endif; ?>
</tr><?php endforeach; ?></tbody></table></div><?= pagination_html($pg) ?><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
