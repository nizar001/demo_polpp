<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$page_title = 'Buku agenda'; $active = 'agenda'; $own_head = true;
$q = get('q'); $arah = in_array(get('arah'), ['masuk', 'keluar'], true) ? get('arah') : ''; $st = get('status'); $jn = get('jenis');
$all = (int) val('SELECT COUNT(*) FROM surat_masuk') + (int) val('SELECT COUNT(*) FROM surat_keluar');
$list = agenda_gabungan($q, $arah, $st, $jn);
$pg = paginate(count($list), 25, (int) get('page', 1));
$view = array_slice($list, $pg['offset'], $pg['per']);
$stlist = ['draft' => 'Draft', 'tercatat' => 'Tercatat', 'diproses' => 'Diproses', 'disposisi' => 'Disposisi', 'selesai' => 'Selesai', 'arsip' => 'Diarsipkan'];
$jenisAll = rows("SELECT jenis FROM (SELECT jenis FROM surat_masuk UNION SELECT jenis FROM surat_keluar) x WHERE jenis IS NOT NULL AND jenis <> '' ORDER BY jenis");
$qs = http_build_query(['q' => $q, 'arah' => $arah, 'status' => $st, 'jenis' => $jn]);
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="headrow">
  <div><p class="eyebrow">Buku agenda</p><h1 class="disp">Rekap seperti lembar Excel</h1>
    <p class="lede"><?= count($list) ?> baris ditampilkan dari <?= $all ?> surat tersimpan. Berkas .xlsx terbuka di Excel atau LibreOffice.</p></div>
  <a class="btn btn-navy" href="export.php?type=agenda&<?= e($qs) ?>"><?= icon('download', 18) ?> Unduh Excel</a>
</div>

<form class="filters" method="get">
  <div class="f"><label for="q">Cari</label><input class="in" id="q" name="q" value="<?= e($q) ?>" placeholder="Nomor, perihal, instansi"></div>
  <div class="f"><label for="arah">Arah</label><select class="in" id="arah" name="arah" data-autosubmit><option value="">Semua</option><option value="masuk" <?= $arah === 'masuk' ? 'selected' : '' ?>>Masuk</option><option value="keluar" <?= $arah === 'keluar' ? 'selected' : '' ?>>Keluar</option></select></div>
  <div class="f"><label for="status">Status</label><select class="in" id="status" name="status" data-autosubmit><option value="">Semua</option><?php foreach ($stlist as $k => $l): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="f"><label for="jenis">Jenis</label><select class="in" id="jenis" name="jenis" data-autosubmit><option value="">Semua</option><?php foreach ($jenisAll as $j): ?><option value="<?= e($j['jenis']) ?>" <?= $jn === $j['jenis'] ? 'selected' : '' ?>><?= e($j['jenis']) ?></option><?php endforeach; ?></select></div>
  <div class="f"><button class="btn btn-navy" style="min-height:44px"><?= icon('search', 18) ?> Cari</button></div>
</form>

<?php if (!$view): ?><div class="empty">Tidak ada surat yang cocok dengan filter ini.</div><?php else: ?>
<div class="table-wrap"><table class="agenda"><thead><tr><th>Agenda</th><th>Arah</th><th>Tanggal</th><th>Nomor</th><th>Asal / tujuan</th><th>Perihal</th><th>Jenis</th><th>Status</th></tr></thead><tbody>
<?php foreach ($view as $r): $href = $r['arah'] === 'masuk' ? 'surat_masuk_detail.php?id=' : 'surat_keluar_detail.php?id='; ?><tr>
  <td><a class="ag" href="<?= $href . $r['id'] ?>"><?= e($r['agenda']) ?></a></td>
  <td><?= $r['arah'] === 'masuk' ? 'Masuk' : 'Keluar' ?></td>
  <td style="white-space:nowrap"><?= e(tgl_indo($r['tgl'])) ?></td>
  <td><?= e($r['nomor'] ?: '-') ?></td>
  <td style="min-width:150px"><?= e($r['pihak']) ?></td>
  <td style="min-width:190px"><?= e($r['perihal']) ?></td>
  <td><?= e($r['jenis']) ?></td>
  <td><span class="pill <?= e($r['sk']) ?>"><?= e($r['sl']) ?></span></td>
</tr><?php endforeach; ?></tbody></table></div><?= pagination_html($pg) ?><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
