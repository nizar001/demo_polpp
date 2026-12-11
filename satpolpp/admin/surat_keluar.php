<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator', 'pimpinan');
$canEdit = can('operator');
$id = (int)get('id');

if (is_post() && $canEdit) {
    csrf_check();
    $do = post('do'); $pid = (int)post('id');
    try {
        $r = row('SELECT * FROM surat_keluar WHERE id=?', [$pid]);
        if (!$r) throw new RuntimeException('Surat tidak ditemukan.');
        if ($do === 'status') {
            $st = in_array(post('status'), ['Draft', 'Final', 'Terkirim'], true) ? post('status') : 'Draft';
            q('UPDATE surat_keluar SET status=?, updated_at=? WHERE id=?', [$st, now(), $pid]);
            log_act('Status surat keluar', $r['no_surat'] . ' → ' . $st);
            flash('success', 'Status diubah menjadi ' . $st . '.');
        } elseif ($do === 'scan') {
            $up = save_upload('file', 'surat', ['pdf', 'jpg', 'jpeg', 'png'], 15, true);
            if (!$up) throw new RuntimeException('Pilih berkas yang akan diunggah.');
            delete_file($r['file']);
            update('surat_keluar', $pid, ['file' => $up['path'], 'file_nama' => $up['name'], 'updated_at' => now()]);
            log_act('Unggah arsip surat keluar', $r['no_surat']);
            flash('success', 'Berkas surat bertanda tangan tersimpan.');
        } elseif ($do === 'hapus') {
            if ($r['status'] !== 'Draft' && !can('admin')) throw new RuntimeException('Hanya administrator yang boleh menghapus surat yang sudah final/terkirim.');
            delete_file($r['file']);
            q('DELETE FROM surat_keluar WHERE id=?', [$pid]);
            log_act('Hapus surat keluar', $r['no_surat']);
            flash('success', 'Surat dihapus.');
            redirect('admin/surat_keluar.php');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect('admin/surat_keluar.php?id=' . $pid);
}

if ($id) {
    $r = row('SELECT s.*, u.nama oleh FROM surat_keluar s LEFT JOIN users u ON u.id=s.created_by WHERE s.id=?', [$id]);
    if (!$r) { flash('error', 'Surat tidak ditemukan.'); redirect('admin/surat_keluar.php'); }
    $link = abs_url('lihat.php?t=' . $r['token']);
    $S = settings();
    $msg = "Yth. {$r['tujuan']},\n\nBersama pesan ini kami sampaikan surat {$r['no_surat']} perihal \"{$r['perihal']}\" dari " . ($S['instansi_nama'] ?? '') . ".\n\nSurat dapat dilihat dan diunduh melalui tautan berikut:\n$link\n\nTerima kasih.";
    admin_header('Surat Keluar', 'surat_keluar.php');
    page_head($r['perihal'], $r['no_surat'] . ' · ' . tgl_id($r['tgl_surat']),
        '<a class="btn btn-ghost" href="' . e(url('admin/surat_keluar.php')) . '">&larr; Kembali</a>'
        . '<a class="btn btn-ghost" target="_blank" href="' . e(url('admin/cetak.php?id=' . $id . '&print=1')) . '">' . icon('printer', 16) . ' Cetak</a>'
        . '<a class="btn btn-ghost" href="' . e(url('admin/cetak.php?id=' . $id . '&fmt=doc')) . '">' . icon('file', 16) . ' Word</a>'
        . ($canEdit && $r['status'] !== 'Draft' || $r['status'] !== 'Draft' ? '<button class="btn btn-wa" data-wa data-num="' . e($r['wa_tujuan'] ?? '') . '" data-msg="' . e($msg) . '">' . icon('whatsapp', 16) . ' WhatsApp</button>' : '')
        . ($canEdit ? '<a class="btn btn-primary" href="' . e(url('admin/buat_surat.php?id=' . $id)) . '">' . icon('edit', 16) . ' Ubah</a>' : ''));
    ?>
<div class="grid g-main">
  <div class="ro-paper"><div class="paper"><?= paper_in(sanitize_html((string)$r['isi_html'])) ?></div></div>
  <div class="grid" style="align-content:start">
    <div class="card"><div class="card-h"><h3>Rincian</h3><?= badge($r['status']) ?></div><dl class="kv" style="grid-template-columns:110px 1fr">
      <dt>Nomor</dt><dd><?= e($r['no_surat']) ?></dd><dt>Tanggal</dt><dd><?= e(tgl_id($r['tgl_surat'])) ?></dd><dt>Tujuan</dt><dd><?= e($r['tujuan']) ?></dd><dt>Jenis surat</dt><dd><?= e($r['jenis'] ?? 'Umum') ?></dd>
      <dt>Sifat</dt><dd><?= badge($r['sifat']) ?></dd>
      <dt>Penandatangan</dt><dd><?= e($r['penandatangan'] ?: '-') ?></dd><dt>Jabatan</dt><dd><?= e($r['jabatan_ttd'] ?: '-') ?></dd><dt>Pangkat / golongan</dt><dd><?= e($r['pangkat_ttd'] ?: '-') ?></dd><dt>NIP</dt><dd><?= e($r['nip_ttd'] ?: '-') ?></dd><dt>Klasifikasi</dt><dd><?= $r['klasifikasi'] ? e($r['klasifikasi'] . ' - ' . (KLASIFIKASI[$r['klasifikasi']] ?? '')) : '-' ?></dd>
      <dt>Lampiran</dt><dd><?= e($r['lampiran'] ?: '-') ?></dd><dt>Dibuat oleh</dt><dd><?= e($r['oleh'] ?? '-') ?></dd></dl></div>
    <div class="card"><div class="card-h"><h3>Tautan publik</h3></div>
      <?php if ($r['status'] === 'Draft'): ?><p class="muted" style="margin:0">Tautan aktif setelah status surat <b>Final</b> atau <b>Terkirim</b>.</p>
      <?php else: ?><div class="copybox"><code><?= e($link) ?></code><button class="btn btn-ghost btn-sm" data-copy="<?= e($link) ?>"><?= icon('copy', 14) ?></button></div>
      <p class="hint">Siapa pun yang memegang tautan ini dapat melihat surat. Bagikan hanya kepada penerima.</p><?php endif; ?></div>
    <?php if ($canEdit): ?>
    <div class="card"><div class="card-h"><h3>Status</h3></div><form method="post" class="row-flex"><?= csrf_field() ?><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= $id ?>">
      <select class="inp" name="status" style="flex:1"><?= opt_list(['Draft', 'Final', 'Terkirim'], $r['status']) ?></select><button class="btn btn-ghost">Ubah</button></form></div>
    <div class="card"><div class="card-h"><h3>Arsip surat bertanda tangan</h3></div>
      <?php if ($r['file']): ?><div class="row-flex"><?= icon('file', 18) ?><b style="flex:1;word-break:break-all"><?= e($r['file_nama']) ?></b>
        <a class="ibtn" target="_blank" href="<?= e(url('admin/berkas.php?t=sk&id=' . $id)) ?>"><?= icon('eye', 15) ?></a><a class="ibtn" href="<?= e(url('admin/berkas.php?t=sk&id=' . $id . '&dl=1')) ?>"><?= icon('download', 15) ?></a></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="do" value="scan"><input type="hidden" name="id" value="<?= $id ?>">
        <label class="drop"><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required><?= icon('upload', 20) ?><br><b>Pilih PDF / foto</b><span class="fn"></span></label><button class="btn btn-ghost block" style="margin-top:8px">Simpan berkas</button></form></div>
    <?php if ($r['status'] === 'Draft' || can('admin')): ?><form method="post" data-confirm="Hapus surat ini? Tindakan ini tidak bisa dibatalkan." data-ctitle="Hapus surat keluar?" data-cyes="Ya, hapus"><?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-ghost block" style="color:var(--err)"><?= icon('trash', 16) ?> Hapus surat</button></form><?php endif; ?>
    <?php endif; ?>
  </div>
</div>
    <?php
    admin_footer(); exit;
}

$qv = get('q'); $st = get('status'); $th = get('tahun');
$w = ['1=1']; $p = [];
if ($qv !== '') { $w[] = '(no_surat LIKE ? OR tujuan LIKE ? OR perihal LIKE ?)'; array_push($p, "%$qv%", "%$qv%", "%$qv%"); }
if ($st !== '') { $w[] = 'status=?'; $p[] = $st; }
if ($th !== '') { $w[] = 'tahun=?'; $p[] = (int)$th; }
$pg = paginate('surat_keluar WHERE ' . implode(' AND ', $w), $p, 15, 'id,no_surat,tujuan,perihal,jenis,tgl_surat,sifat,status,file,wa_tujuan,token', 'ORDER BY tgl_surat DESC, id DESC');
$tahunList = array_column(rows('SELECT DISTINCT tahun FROM surat_keluar WHERE tahun IS NOT NULL ORDER BY tahun DESC'), 'tahun');

admin_header('Surat Keluar', 'surat_keluar.php');
page_head('Surat keluar', 'Semua surat yang dibuat dan dikirim instansi.', $canEdit ? '<a class="btn btn-ghost" href="' . e(url('admin/merge.php')) . '">' . icon('table', 16) . ' Mail merge</a><a class="btn btn-primary" href="' . e(url('admin/buat_surat.php')) . '">' . icon('plus', 16) . ' Buat surat</a>' : '');
?>
<form class="filters" method="get">
  <div class="search grow"><?= icon('search', 16) ?><input type="search" name="q" placeholder="Cari nomor, tujuan, perihal…" value="<?= e($qv) ?>"></div>
  <select class="inp" name="status" data-auto><option value="">Semua status</option><?= opt_list(['Draft', 'Final', 'Terkirim'], $st) ?></select>
  <select class="inp" name="tahun" data-auto><option value="">Semua tahun</option><?php foreach ($tahunList as $t): ?><option value="<?= (int)$t ?>" <?= (string)$t === $th ? 'selected' : '' ?>><?= (int)$t ?></option><?php endforeach; ?></select>
  <button class="btn btn-ghost">Cari</button><?php if ($qv . $st . $th !== ''): ?><a class="btn btn-ghost" href="surat_keluar.php">Reset</a><?php endif; ?>
</form>
<div class="card p0">
<?php if (!$pg['rows']): ?><div class="empty"><div class="empty-ic"><?= icon('send', 32) ?></div><h2><?= $qv . $st . $th !== '' ? 'Tidak ada surat yang cocok' : 'Belum ada surat keluar' ?></h2><p>Buat surat pertama dengan kop dan logo instansi, lalu cetak atau bagikan lewat WhatsApp.</p>
  <?php if ($canEdit): ?><a class="btn btn-primary" href="<?= e(url('admin/buat_surat.php')) ?>"><?= icon('edit', 16) ?> Buat surat</a><?php endif; ?></div>
<?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Nomor</th><th>Perihal &amp; tujuan</th><th>Tanggal</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?><tr>
  <td><code style="white-space:nowrap"><?= e($r['no_surat']) ?></code></td>
  <td><a class="t-main" href="<?= e(url('admin/surat_keluar.php?id=' . $r['id'])) ?>"><?= e(excerpt($r['perihal'], 70)) ?></a><div class="t-sub"><?= e($r['jenis'] ?? 'Umum') ?> · kepada <?= e($r['tujuan']) ?> <?= $r['file'] ? icon('file', 13) : '' ?></div></td>
  <td><?= e(tgl_id($r['tgl_surat'], true)) ?></td><td><?= badge($r['status']) ?></td>
  <td><div class="row-actions"><a class="ibtn" title="Buka" href="<?= e(url('admin/surat_keluar.php?id=' . $r['id'])) ?>"><?= icon('eye', 16) ?></a>
    <a class="ibtn" title="Cetak" target="_blank" href="<?= e(url('admin/cetak.php?id=' . $r['id'] . '&print=1')) ?>"><?= icon('printer', 16) ?></a>
    <?php if ($canEdit): ?><a class="ibtn" title="Ubah" href="<?= e(url('admin/buat_surat.php?id=' . $r['id'])) ?>"><?= icon('edit', 16) ?></a><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php admin_footer();
