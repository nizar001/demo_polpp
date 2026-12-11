<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$uid = (int)$u['id'];
$id = (int)get('id');
$seeAll = can('pimpinan', 'operator');

if (is_post()) {
    csrf_check();
    try {
        $d = row('SELECT * FROM disposisi WHERE id=?', [(int)post('id')]);
        if (!$d || ((int)$d['kepada'] !== $uid && !can('pimpinan', 'operator'))) throw new RuntimeException('Disposisi tidak ditemukan atau bukan untuk Anda.');
        $do = post('do');
        if ($do === 'proses') {
            q("UPDATE disposisi SET status='Diproses' WHERE id=?", [$d['id']]);
            flash('success', 'Disposisi ditandai sedang diproses.');
        } elseif ($do === 'selesai') {
            if (post('laporan') === '') throw new RuntimeException('Tuliskan laporan singkat tindak lanjut sebelum menyelesaikan.');
            q("UPDATE disposisi SET status='Selesai', laporan=?, selesai_at=? WHERE id=?", [post('laporan'), now(), $d['id']]);
            if (!(int)val("SELECT COUNT(*) FROM disposisi WHERE surat_id=? AND status<>'Selesai'", [$d['surat_id']])) {
                q("UPDATE surat_masuk SET status='Selesai', updated_at=? WHERE id=?", [now(), $d['surat_id']]);
            }
            log_act('Selesaikan disposisi', '#' . $d['id']);
            flash('success', 'Terima kasih, disposisi telah diselesaikan.');
        } elseif ($do === 'hapus' && can('pimpinan', 'operator')) {
            q('DELETE FROM disposisi WHERE id=?', [$d['id']]);
            flash('success', 'Disposisi dihapus.');
            redirect('admin/disposisi.php');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect('admin/disposisi.php?id=' . (int)post('id'));
}

if ($id) {
    $d = row('SELECT d.*, s.no_agenda, s.no_surat, s.perihal, s.pengirim, s.tgl_surat, s.tgl_terima, s.sifat, s.file, s.ringkasan, a.nama dari_nama, a.jabatan dari_jab, b.nama kepada_nama, b.jabatan kepada_jab
        FROM disposisi d JOIN surat_masuk s ON s.id=d.surat_id LEFT JOIN users a ON a.id=d.dari LEFT JOIN users b ON b.id=d.kepada WHERE d.id=?', [$id]);
    if (!$d || ((int)$d['kepada'] !== $uid && (int)$d['dari'] !== $uid && !$seeAll)) { flash('error', 'Disposisi tidak ditemukan.'); redirect('admin/disposisi.php'); }
    $mine = (int)$d['kepada'] === $uid || can('pimpinan', 'operator');
    $late = $d['batas'] && $d['batas'] < date('Y-m-d') && $d['status'] !== 'Selesai';

    if (get('print') === '1') {
        $S = settings();
        $h = kop_html($S) . '<div style="text-align:center;margin:6px 0 14px"><b style="font-size:14pt"><u>LEMBAR DISPOSISI</u></b></div>'
            . '<table style="width:100%;border-collapse:collapse" border="1" cellpadding="6"><tbody>'
            . '<tr><td style="width:30%;border:1px solid #000">Nomor agenda</td><td style="border:1px solid #000">' . e($d['no_agenda']) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Nomor surat</td><td style="border:1px solid #000">' . e($d['no_surat']) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Tanggal surat / diterima</td><td style="border:1px solid #000">' . e(tgl_id($d['tgl_surat'])) . ' / ' . e(tgl_id($d['tgl_terima'])) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Asal surat</td><td style="border:1px solid #000">' . e($d['pengirim']) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Perihal</td><td style="border:1px solid #000">' . e($d['perihal']) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Sifat</td><td style="border:1px solid #000">' . e($d['sifat']) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Diteruskan kepada</td><td style="border:1px solid #000">' . e($d['kepada_nama']) . ' (' . e($d['kepada_jab']) . ')</td></tr>'
            . '<tr><td style="border:1px solid #000;vertical-align:top">Instruksi</td><td style="border:1px solid #000">' . nl2br(e($d['instruksi'] ?? '')) . '</td></tr>'
            . '<tr><td style="border:1px solid #000;vertical-align:top">Catatan</td><td style="border:1px solid #000;height:70px">' . nl2br(e($d['catatan'] ?? '')) . '</td></tr>'
            . '<tr><td style="border:1px solid #000">Batas waktu</td><td style="border:1px solid #000">' . e(tgl_id($d['batas'])) . '</td></tr></tbody></table>'
            . '<div style="margin-top:26px;margin-left:55%;text-align:center">' . e($d['dari_jab'] ?: 'Pimpinan') . '<div style="height:70px"></div><b><u>' . e($d['dari_nama']) . '</u></b></div>';
        paper_page('Lembar Disposisi', $h, true);
        exit;
    }

    admin_header('Disposisi', 'disposisi.php');
    page_head('Disposisi · ' . excerpt($d['perihal'], 60), 'Dari ' . $d['dari_nama'] . ' untuk ' . $d['kepada_nama'],
        '<a class="btn btn-ghost" href="' . e(url('admin/disposisi.php')) . '">&larr; Kembali</a><a class="btn btn-ghost" target="_blank" href="' . e(url('admin/disposisi.php?id=' . $id . '&print=1')) . '">' . icon('printer', 16) . ' Cetak lembar disposisi</a>');
    ?>
<div class="grid g-main">
  <div class="grid" style="align-content:start">
    <div class="card"><div class="card-h"><h3>Isi disposisi</h3><span><?= badge($d['prioritas']) ?> <?= badge($d['status']) ?></span></div>
      <?php if ($late): ?><div class="alert a-err"><?= icon('alert', 18) ?><span>Disposisi ini <b>melewati batas waktu</b> (<?= e(tgl_id($d['batas'])) ?>).</span></div><?php endif; ?>
      <dl class="kv"><dt>Instruksi</dt><dd><?= nl2br(e($d['instruksi'] ?: '-')) ?></dd><dt>Catatan</dt><dd><?= nl2br(e($d['catatan'] ?: '-')) ?></dd><dt>Batas waktu</dt><dd><?= e(tgl_id($d['batas'])) ?></dd><dt>Dikirim</dt><dd><?= e(dt_id($d['created_at'])) ?></dd>
        <?php if ($d['laporan']): ?><dt>Laporan</dt><dd><?= nl2br(e($d['laporan'])) ?><div class="t-sub">selesai <?= e(dt_id($d['selesai_at'])) ?></div></dd><?php endif; ?></dl></div>
    <?php if ($mine && $d['status'] !== 'Selesai'): ?><div class="card"><div class="card-h"><h3>Tindak lanjut</h3></div>
      <?php if ($d['status'] === 'Baru'): ?><form method="post" style="margin-bottom:14px"><?= csrf_field() ?><input type="hidden" name="do" value="proses"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-ghost"><?= icon('clock', 16) ?> Tandai sedang diproses</button></form><?php endif; ?>
      <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="do" value="selesai"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="field"><label class="lbl">Laporan tindak lanjut <span class="req">*</span></label><textarea class="inp" name="laporan" rows="4" placeholder="Apa yang sudah dilakukan?" required></textarea></div>
        <button class="btn btn-primary"><?= icon('check', 16) ?> Selesaikan disposisi</button></form></div><?php endif; ?>
  </div>
  <div class="card" style="align-self:start"><div class="card-h"><h3>Surat asal</h3></div><dl class="kv" style="grid-template-columns:100px 1fr"><dt>Agenda</dt><dd><?= e($d['no_agenda']) ?></dd><dt>Nomor</dt><dd><?= e($d['no_surat']) ?></dd><dt>Pengirim</dt><dd><?= e($d['pengirim']) ?></dd><dt>Perihal</dt><dd><?= e($d['perihal']) ?></dd><dt>Ringkasan</dt><dd><?= nl2br(e($d['ringkasan'] ?: '-')) ?></dd></dl>
    <?php if ($d['file']): ?><a class="btn btn-ghost block" style="margin-top:14px" target="_blank" href="<?= e(url('admin/berkas.php?t=sm&id=' . $d['surat_id'])) ?>"><?= icon('file', 16) ?> Buka berkas surat</a><?php endif; ?></div>
</div>
    <?php
    admin_footer(); exit;
}

$tab = in_array(get('tab'), ['saya', 'dari', 'semua'], true) ? get('tab') : 'saya';
if ($tab === 'semua' && !$seeAll) $tab = 'saya';
$st = get('status');
$w = $tab === 'saya' ? 'd.kepada=?' : ($tab === 'dari' ? 'd.dari=?' : '1=1'); $p = $tab === 'semua' ? [] : [$uid];
if ($st === 'aktif') $w .= " AND d.status<>'Selesai'"; elseif ($st === 'selesai') $w .= " AND d.status='Selesai'";
$pg = paginate("disposisi d JOIN surat_masuk s ON s.id=d.surat_id LEFT JOIN users a ON a.id=d.dari LEFT JOIN users b ON b.id=d.kepada WHERE $w", $p, 15,
    'd.id,d.batas,d.prioritas,d.status,d.created_at,s.perihal,s.pengirim,a.nama dari_nama,b.nama kepada_nama', 'ORDER BY (d.status=\'Selesai\'), d.batas IS NULL, d.batas, d.id DESC');
admin_header('Disposisi', 'disposisi.php');
page_head('Disposisi', 'Arahan pimpinan atas surat masuk dan pelaporan tindak lanjutnya.');
?>
<div class="tabs"><a class="<?= $tab === 'saya' ? 'on' : '' ?>" href="?tab=saya">Untuk saya</a><a class="<?= $tab === 'dari' ? 'on' : '' ?>" href="?tab=dari">Saya berikan</a><?php if ($seeAll): ?><a class="<?= $tab === 'semua' ? 'on' : '' ?>" href="?tab=semua">Semua</a><?php endif; ?></div>
<form class="filters" method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>"><select class="inp" name="status" data-auto><option value="">Semua status</option><option value="aktif" <?= $st === 'aktif' ? 'selected' : '' ?>>Belum selesai</option><option value="selesai" <?= $st === 'selesai' ? 'selected' : '' ?>>Selesai</option></select></form>
<div class="card p0">
<?php if (!$pg['rows']): ?><div class="empty"><div class="empty-ic"><?= icon('share', 32) ?></div><h2>Belum ada disposisi</h2><p>Disposisi dibuat dari halaman detail surat masuk, lewat tombol “Disposisikan”.</p></div>
<?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Surat</th><th>Dari → Kepada</th><th>Batas</th><th>Status</th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): $late = $r['batas'] && $r['batas'] < date('Y-m-d') && $r['status'] !== 'Selesai'; ?><tr>
  <td><a class="t-main" href="<?= e(url('admin/disposisi.php?id=' . $r['id'])) ?>"><?= e(excerpt($r['perihal'], 70)) ?></a><div class="t-sub"><?= e($r['pengirim']) ?></div></td>
  <td><?= e($r['dari_nama'] ?? '-') ?> <span class="muted">→</span> <?= e($r['kepada_nama'] ?? '-') ?></td>
  <td style="<?= $late ? 'color:var(--err);font-weight:600' : '' ?>"><?= $r['batas'] ? e(tgl_id($r['batas'], true)) : '-' ?><?= $late ? ' · lewat' : '' ?></td>
  <td><?= badge($r['status']) ?> <?= badge($r['prioritas']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php admin_footer();
