<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$id = (int) get('id');
$s = row('SELECT m.*, k.kode AS kk, k.nama AS kn FROM surat_masuk m LEFT JOIN klasifikasi k ON k.id = m.klasifikasi_id WHERE m.id = ?', [$id]);
if (!$s) { flash('Surat tidak ditemukan.', 'err'); redirect('surat_masuk.php'); }
$page_title = 'Detail surat masuk'; $active = 'surat_masuk';
$u = current_user(); $edit = has_role('admin', 'operator');
if (is_post()) {
    csrf_check(); $act = post('act');
    if ($act === 'status' && $edit && isset(status_surat_list()[post('status')])) { update('surat_masuk', ['status' => post('status')], 'id = ?', [$id]); log_act('status_surat', $s['no_agenda'] . ' > ' . post('status')); flash('Status diperbarui.'); }
    elseif ($act === 'disposisi' && has_role('admin', 'operator', 'pimpinan')) {
        if (post('kepada') === '' || post('instruksi') === '') flash('Tujuan dan instruksi disposisi wajib diisi.', 'err');
        else {
            insert('disposisi', ['surat_id' => $id, 'dari' => $u['nama'], 'kepada' => post('kepada'), 'instruksi' => post('instruksi'), 'batas_waktu' => nullable(post('batas_waktu')), 'created_by' => $u['id']]);
            if (in_array($s['status'], ['baru', 'diproses'], true)) update('surat_masuk', ['status' => 'disposisi'], 'id = ?', [$id]);
            log_act('disposisi', $s['no_agenda'] . ' > ' . post('kepada')); flash('Disposisi dicatat.');
        }
    }
    elseif ($act === 'disp_status' && has_role('admin', 'operator', 'pimpinan')) { update('disposisi', ['status' => post('status') === 'selesai' ? 'selesai' : 'menunggu', 'catatan' => nullable(post('catatan'))], 'id = ? AND surat_id = ?', [(int) post('did'), $id]); flash('Disposisi diperbarui.'); }
    elseif ($act === 'del_disp' && $edit) { q('DELETE FROM disposisi WHERE id = ? AND surat_id = ?', [(int) post('did'), $id]); flash('Disposisi dihapus.'); }
    elseif ($act === 'arsip' && $edit) { update('surat_masuk', ['arsip' => 1, 'lokasi_arsip' => nullable(post('lokasi')), 'tgl_arsip' => today()], 'id = ?', [$id]); log_act('arsip_surat', $s['no_agenda']); flash('Surat dipindahkan ke arsip.'); }
    elseif ($act === 'unarsip' && $edit) { update('surat_masuk', ['arsip' => 0, 'lokasi_arsip' => null, 'tgl_arsip' => null], 'id = ?', [$id]); flash('Surat dikeluarkan dari arsip.'); }
    redirect('surat_masuk_detail.php?id=' . $id);
}
$disp = rows('SELECT * FROM disposisi WHERE surat_id = ? ORDER BY id DESC', [$id]);
$ext = strtolower(pathinfo((string) $s['file'], PATHINFO_EXTENSION));
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="acts" style="margin-bottom:18px;flex-wrap:wrap"><a class="btn btn-line" href="surat_masuk.php">&larr; Daftar surat masuk</a>
  <a class="btn btn-line" target="_blank" href="disposisi_print.php?id=<?= $id ?>"><?= icon('printer', 18) ?> Cetak lembar disposisi</a>
  <?php if ($edit): ?><a class="btn btn-line" href="surat_masuk_form.php?id=<?= $id ?>"><?= icon('edit', 18) ?> Ubah</a><?php endif; ?></div>
<div class="grid g-main">
  <div>
    <div class="card"><div class="card-h"><h2><?= e($s['perihal']) ?></h2><div><?= badge($s['sifat']) ?> <?= badge(status_surat_list()[$s['status']] ?? $s['status'], $s['status']) ?></div></div>
      <dl class="dl">
        <dt>No. agenda</dt><dd><b><?= e($s['no_agenda']) ?></b> <?= $s['sumber'] === 'online' ? badge('online') : '' ?></dd>
        <dt>Nomor surat</dt><dd><?= e($s['no_surat'] ?: '-') ?></dd>
        <dt>Jenis surat</dt><dd><?= e($s['jenis'] ?: 'Lainnya') ?></dd>
        <dt>Tanggal surat</dt><dd><?= e(tgl_indo($s['tgl_surat'])) ?></dd>
        <dt>Tanggal diterima</dt><dd><?= e(tgl_indo($s['tgl_terima'], true)) ?></dd>
        <dt>Pengirim</dt><dd><?= e($s['pengirim']) ?><?= $s['kontak'] ? '<span class="sub muted small" style="display:block">Kontak: ' . e($s['kontak']) . '</span>' : '' ?></dd>
        <dt>Ditujukan kepada</dt><dd><?= e($s['tujuan'] ?: '-') ?></dd>
        <dt>Klasifikasi</dt><dd><?= $s['kk'] ? e($s['kk'] . ' - ' . $s['kn']) : '-' ?></dd>
        <dt>Lampiran</dt><dd><?= e($s['lampiran'] ?: '-') ?></dd>
        <dt>Ringkasan isi</dt><dd><?= nl2br(e($s['ringkasan'] ?: '-')) ?></dd>
        <?php if ($s['tracking']): ?><dt>No. pelacakan</dt><dd><?= e($s['tracking']) ?></dd><?php endif; ?>
      </dl></div>
    <div class="card"><div class="card-h"><h3>File surat</h3><?php if ($s['file']): ?><a class="btn btn-line btn-sm" target="_blank" rel="noopener" href="<?= e(upload_url($s['file'])) ?>"><?= icon('download', 16) ?> Buka file</a> <a class="btn btn-navy btn-sm" href="<?= e(upload_url($s['file'])) ?>" download><?= icon('download', 16) ?> Unduh</a><?php endif; ?></div>
      <?php if (!$s['file']): ?><p class="muted">Belum ada file. <?php if ($edit): ?><a href="surat_masuk_form.php?id=<?= $id ?>" style="color:var(--red);font-weight:700">Unggah scan surat</a><?php endif; ?></p>
      <?php elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])): ?><img src="<?= e(upload_url($s['file'])) ?>" alt="Scan surat" style="border:1px solid var(--line);border-radius:6px">
      <?php elseif ($ext === 'pdf'): ?><iframe title="Pratinjau PDF" src="<?= e(upload_url($s['file'])) ?>" style="width:100%;height:560px;border:1px solid var(--line);border-radius:6px"></iframe>
      <?php else: ?><div class="file-fallback"><b>Dokumen <?= e(strtoupper($ext ?: 'FILE')) ?></b><span>File surat asli sudah tersimpan. Browser tidak dapat menampilkan format ini secara langsung; gunakan tombol Buka file atau Unduh untuk membacanya melalui aplikasi yang sesuai.</span></div><?php endif; ?></div>
  </div>
  <div>
    <?php if ($edit): ?><div class="card"><h3>Status surat</h3><form method="post" class="acts"><?= csrf_field() ?><input type="hidden" name="act" value="status"><select class="in" name="status"><?php foreach (status_surat_list() as $k => $l): ?><option value="<?= $k ?>" <?= $s['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><button class="btn btn-navy">Simpan</button></form></div><?php endif; ?>
    <div class="card"><h3>Disposisi (<?= count($disp) ?>)</h3>
      <?php foreach ($disp as $d): ?><div style="border:1px solid var(--line);border-left:5px solid <?= $d['status'] === 'selesai' ? 'var(--ok)' : 'var(--lime-d)' ?>;border-radius:6px;padding:12px;margin-bottom:10px">
        <div style="display:flex;justify-content:space-between;gap:8px"><b>Kepada: <?= e($d['kepada']) ?></b><?= badge($d['status']) ?></div>
        <p style="margin:6px 0"><?= nl2br(e($d['instruksi'])) ?></p>
        <div class="small muted">Dari <?= e($d['dari']) ?> · <?= e(tgl_pendek($d['created_at'])) ?><?= $d['batas_waktu'] ? ' · batas ' . e(tgl_pendek($d['batas_waktu'])) : '' ?></div>
        <?php if ($d['catatan']): ?><div class="small" style="margin-top:6px"><b>Catatan:</b> <?= e($d['catatan']) ?></div><?php endif; ?>
        <?php if (has_role('admin', 'operator', 'pimpinan')): ?><form method="post" class="acts" style="margin-top:8px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="did" value="<?= $d['id'] ?>"><input type="hidden" name="act" value="disp_status">
          <input class="in" style="flex:1;min-width:120px;padding:5px 8px" name="catatan" placeholder="Catatan tindak lanjut" value="<?= e($d['catatan']) ?>"><select class="in" style="width:auto;padding:5px 8px" name="status"><option value="menunggu" <?= $d['status'] !== 'selesai' ? 'selected' : '' ?>>Menunggu</option><option value="selesai" <?= $d['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option></select><button class="btn btn-line btn-sm">Simpan</button>
          <?php if ($edit): ?><button class="btn-ico del" name="act" value="del_disp" title="Hapus" data-confirm="Hapus disposisi ini?"><?= icon('trash', 16) ?></button><?php endif; ?></form><?php endif; ?></div><?php endforeach; ?>
      <?php if (!$disp): ?><p class="muted">Belum ada disposisi.</p><?php endif; ?>
      <?php if (has_role('admin', 'operator', 'pimpinan')): ?><hr style="border:0;border-top:1px solid var(--line);margin:16px 0"><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="disposisi">
        <div class="fg"><label for="kepada" class="req">Disposisi kepada</label><input class="in" id="kepada" name="kepada" list="tj" required placeholder="mis. Bidang Pemadaman"><datalist id="tj"><option>Sekretaris</option><option>Bidang Pencegahan</option><option>Bidang Pemadaman</option><option>Komandan Regu A</option><option>Komandan Regu B</option><option>Komandan Regu C</option></datalist></div>
        <div class="fg"><label for="instruksi" class="req">Instruksi</label><textarea class="in" id="instruksi" name="instruksi" required placeholder="mis. Mohon ditindaklanjuti dan dilaporkan"></textarea></div>
        <div class="fg"><label for="bw">Batas waktu</label><input class="in" type="date" id="bw" name="batas_waktu"></div>
        <button class="btn btn-red"><?= icon('send', 18) ?> Kirim disposisi</button></form><?php endif; ?></div>
    <?php if ($edit): ?><div class="card"><h3>Arsip</h3>
      <?php if ($s['arsip']): ?><p>Diarsipkan <?= e(tgl_indo($s['tgl_arsip'])) ?><br>Lokasi: <b><?= e($s['lokasi_arsip'] ?: '-') ?></b></p><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="unarsip"><button class="btn btn-line btn-sm" data-confirm="Keluarkan surat dari arsip?">Keluarkan dari arsip</button></form>
      <?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="arsip"><div class="fg"><label for="lokasi">Lokasi arsip fisik</label><input class="in" id="lokasi" name="lokasi" placeholder="mis. Rak A / Box 3"></div><button class="btn btn-navy"><?= icon('archive', 18) ?> Arsipkan surat</button></form><?php endif; ?></div><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
