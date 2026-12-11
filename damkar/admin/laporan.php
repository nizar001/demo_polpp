<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Laporan dan pesan warga'; $active = 'laporan';
$id = (int) get('id'); $edit = has_role('admin', 'operator');
if (is_post() && $edit) {
    csrf_check();
    if (post('act') === 'hapus') { q('DELETE FROM laporan WHERE id = ?', [(int) post('id')]); flash('Laporan dihapus.'); redirect('laporan.php'); }
    if (in_array(post('status'), ['baru', 'diproses', 'selesai'], true)) { update('laporan', ['status' => post('status'), 'tanggapan' => nullable(post('tanggapan'))], 'id = ?', [$id]); log_act('laporan', 'Tiket #' . $id . ' > ' . post('status')); flash('Laporan diperbarui.'); }
    redirect('laporan.php?id=' . $id);
}
$st = get('status');
$r = $id ? row('SELECT * FROM laporan WHERE id = ?', [$id]) : null;
if (!$r) {
    $w = '1=1'; $p = []; if ($st !== '') { $w = 'status = ?'; $p[] = $st; }
    $pg = paginate((int) val("SELECT COUNT(*) FROM laporan WHERE $w", $p), 15, (int) get('page', 1));
    $list = rows("SELECT * FROM laporan WHERE $w ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
}
require __DIR__ . '/../includes/admin_header.php';
if ($r): $wa = normalisasi_wa($r['telepon']); ?>
<a class="btn btn-line" href="laporan.php" style="margin-bottom:16px">&larr; Daftar laporan</a>
<div class="grid g-main"><div class="card"><div class="card-h"><h2><?= e($r['jenis']) ?></h2><?= badge($r['status']) ?></div><dl class="dl">
  <dt>Tiket</dt><dd><b><?= e($r['tiket']) ?></b></dd><dt>Waktu</dt><dd><?= e(tgl_indo($r['created_at'], true)) ?>, <?= e(date('H:i', strtotime($r['created_at']))) ?></dd>
  <dt>Pelapor</dt><dd><?= e($r['nama']) ?> · <?= e($r['telepon']) ?></dd><dt>Lokasi</dt><dd><?= e($r['lokasi'] ?: '-') ?><?= $r['kecamatan'] ? ' (Kec. ' . e($r['kecamatan']) . ')' : '' ?></dd>
  <dt>Isi laporan</dt><dd><?= nl2br(e($r['deskripsi'])) ?></dd></dl>
  <p style="margin-top:16px"><a class="btn btn-wa" target="_blank" rel="noopener" href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode('Halo ' . $r['nama'] . ', kami dari ' . setting('nama_singkat') . ' menindaklanjuti laporan Anda (' . $r['tiket'] . ').') ?>"><?= icon('wa', 18) ?> Hubungi via WhatsApp</a> <a class="btn btn-line" href="tel:<?= e($r['telepon']) ?>"><?= icon('phone', 18) ?> Telepon</a></p></div>
<?php if ($edit): ?><form class="card" method="post"><h3>Tindak lanjut</h3><?= csrf_field() ?>
  <div class="fg"><label for="status">Status</label><select class="in" id="status" name="status"><?php foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $k => $l): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="fg"><label for="tanggapan">Tanggapan (tampil di Cek Status)</label><textarea class="in" id="tanggapan" name="tanggapan"><?= e($r['tanggapan']) ?></textarea></div>
  <div class="acts"><button class="btn btn-red">Simpan</button><button class="btn btn-line" name="act" value="hapus" data-confirm="Hapus laporan ini?">Hapus</button></div></form><?php endif; ?></div>
<?php else: ?>
<div class="card-h"><div class="chips" style="margin:0"><a class="chip <?= $st === '' ? 'on' : '' ?>" href="?">Semua</a><?php foreach (['baru', 'diproses', 'selesai'] as $k): ?><a class="chip <?= $st === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= ucfirst($k) ?></a><?php endforeach; ?></div><?php if ($edit): ?><a class="btn btn-line" href="export.php?type=laporan"><?= icon('excel', 18) ?> Ekspor Excel</a><?php endif; ?></div>
<?php if (!$list): ?><div class="empty">Belum ada laporan.</div><?php else: ?><div class="table-wrap"><table class="tbl"><thead><tr><th>Tiket</th><th>Jenis dan pelapor</th><th>Lokasi</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $l): ?><tr><td><a class="t" href="?id=<?= $l['id'] ?>"><?= e($l['tiket']) ?></a><span class="sub"><?= e(waktu_lalu($l['created_at'])) ?></span></td><td><span class="t"><?= e($l['jenis']) ?></span><span class="sub"><?= e($l['nama']) ?> · <?= e($l['telepon']) ?></span></td><td><?= e($l['kecamatan'] ?: '-') ?></td><td><?= badge($l['status']) ?></td><td><a class="btn-ico" href="?id=<?= $l['id'] ?>"><?= icon('eye', 17) ?></a></td></tr><?php endforeach; ?></tbody></table></div><?= pagination_html($pg) ?><?php endif; endif;
require __DIR__ . '/../includes/admin_footer.php'; ?>
