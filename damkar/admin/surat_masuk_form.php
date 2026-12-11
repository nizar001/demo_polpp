<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin', 'operator');
$id = (int) get('id');
$s = $id ? row('SELECT * FROM surat_masuk WHERE id = ?', [$id]) : null;
if ($id && !$s) { flash('Surat tidak ditemukan.', 'err'); redirect('surat_masuk.php'); }
$page_title = $s ? 'Ubah surat masuk' : 'Terima surat'; $active = $s ? 'surat_masuk' : 'terima'; $own_head = true;
$klas = rows('SELECT * FROM klasifikasi ORDER BY kode');
$v = $s ?: ['no_agenda' => '', 'no_surat' => '', 'tgl_surat' => today(), 'tgl_terima' => today(), 'pengirim' => '', 'perihal' => '', 'jenis' => 'Permohonan', 'sifat' => 'biasa', 'klasifikasi_id' => '', 'lampiran' => '-', 'ringkasan' => '', 'file' => null, 'tujuan' => 'Kepala', 'status' => 'baru'];
if (is_post()) {
    csrf_check();
    $d = ['no_surat' => nullable(post('no_surat')), 'tgl_surat' => nullable(post('tgl_surat')), 'tgl_terima' => post('tgl_terima') ?: today(), 'pengirim' => post('pengirim'), 'perihal' => post('perihal'),
        'jenis' => jenis_valid(post('jenis')), 'sifat' => isset(sifat_list()[post('sifat')]) ? post('sifat') : 'biasa', 'klasifikasi_id' => post('klasifikasi_id') ?: null, 'lampiran' => nullable(post('lampiran')), 'ringkasan' => nullable(post('ringkasan')), 'tujuan' => nullable(post('tujuan'))];
    $status = isset(status_surat_list()[post('status')]) ? post('status') : 'baru';
    $dk = post('disposisi_kepada'); $di = post('instruksi');
    if (!$s && $dk !== '' && $status === 'baru') $status = 'disposisi';
    $err = null;
    if ($d['pengirim'] === '' || $d['perihal'] === '') $err = 'Asal surat dan perihal wajib diisi.';
    else {
        $file = upload_file('file', 'surat', format_surat_file_list(), $err);
        if (!$err) {
            if ($file) { if ($s) hapus_file($s['file']); $d['file'] = $file; }
            $d['status'] = $status;
            if ($s) { update('surat_masuk', $d, 'id = ?', [$id]); log_act('ubah_surat_masuk', $s['no_agenda']); flash('Surat masuk diperbarui.'); redirect('surat_masuk_detail.php?id=' . $id); }
            [$urut, $agenda] = agenda_masuk_berikut($d['tgl_terima']);
            $d += ['urut' => $urut, 'no_agenda' => $agenda, 'sumber' => 'manual', 'created_by' => current_user()['id']];
            $nid = insert('surat_masuk', $d); log_act('tambah_surat_masuk', $agenda . ' - ' . $d['pengirim']);
            if ($dk !== '') insert('disposisi', ['surat_id' => $nid, 'dari' => current_user()['nama'], 'kepada' => $dk, 'instruksi' => $di !== '' ? $di : 'Mohon ditindaklanjuti.', 'created_by' => current_user()['id']]);
            flash('Surat masuk dicatat dengan nomor agenda ' . $agenda . '.'); redirect('surat_masuk_detail.php?id=' . $nid);
        }
    }
    flash($err, 'err'); $v = array_merge($v, $d, $_POST);
}
$agendaTampil = $s ? $s['no_agenda'] : 'otomatis saat disimpan';
$savedExt = $s && $s['file'] ? strtolower(pathinfo($s['file'], PATHINFO_EXTENSION)) : '';
$savedUrl = $s && $s['file'] ? upload_url($s['file']) : '';
$extra_foot = '<script src="' . e(url('assets/js/ws.js')) . '?v=3"></script><script src="' . e(url('assets/js/terima.js')) . '?v=4"></script>';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="work">
<form class="panel" id="fTerima" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <p class="eyebrow">Penerimaan</p>
  <h1 class="disp"><?= $s ? 'Perbarui surat masuk' : 'Terima surat dari pengirim' ?></h1>
  <p class="lede">Catat identitas surat yang sudah diterbitkan pengirim, lalu lihat dokumen aslinya di samping. Nomor agenda dibuat otomatis.</p>
  <div class="receive-notice"><b>Dokumen final dari pengirim</b><span>Unggah file surat apa adanya. Sistem menyimpan dokumen asli dan tidak mengubah isi surat.</span></div>
  <div class="f2">
    <div class="f"><label for="no_surat">Nomor surat pengirim</label><input class="in" id="no_surat" name="no_surat" maxlength="120" value="<?= e($v['no_surat']) ?>" placeholder="Contoh 005/BPBD/I/2026"></div>
    <div class="f"><label for="tgl_surat">Tanggal surat</label><input class="in" type="date" id="tgl_surat" name="tgl_surat" value="<?= e($v['tgl_surat']) ?>"></div>
  </div>
  <div class="f2">
    <div class="f"><label for="tgl_terima">Tanggal terima</label><input class="in" type="date" id="tgl_terima" name="tgl_terima" required value="<?= e($v['tgl_terima']) ?>"></div>
    <div class="f"><label for="pengirim">Asal surat</label><input class="in" id="pengirim" name="pengirim" required maxlength="200" value="<?= e($v['pengirim']) ?>"></div>
  </div>
  <div class="f"><label for="perihal">Perihal</label><input class="in" id="perihal" name="perihal" required maxlength="250" value="<?= e($v['perihal']) ?>"></div>
  <div class="f2">
    <div class="f"><label for="jenis">Jenis surat</label><input class="in" id="jenis" name="jenis" list="jenisSurat" maxlength="40" value="<?= e($v['jenis']) ?>" placeholder="Pilih atau ketik jenis surat"><datalist id="jenisSurat"><?php foreach (jenis_list() as $j): ?><option value="<?= e($j) ?>"><?php endforeach; ?></datalist><div class="hint">Jenis surat dapat ditulis sendiri sesuai dokumen yang diterima.</div></div>
    <div class="f"><label for="sifat">Sifat</label><select class="in" id="sifat" name="sifat"><?php foreach (sifat_list() as $k => $l): ?><option value="<?= $k ?>" <?= $v['sifat'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="f2">
    <div class="f"><label for="klasifikasi_id">Klasifikasi</label><select class="in" id="klasifikasi_id" name="klasifikasi_id"><option value="">-</option><?php foreach ($klas as $k): ?><option value="<?= $k['id'] ?>" <?= (string) $v['klasifikasi_id'] === (string) $k['id'] ? 'selected' : '' ?>><?= e($k['kode'] . ' - ' . $k['nama']) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="lampiran">Lampiran</label><input class="in" id="lampiran" name="lampiran" maxlength="100" value="<?= e($v['lampiran']) ?>" placeholder="mis. 1 berkas"></div>
  </div>
  <div class="f"><label for="ringkasan">Ringkasan isi</label><textarea class="in" id="ringkasan" name="ringkasan" rows="5"><?= e($v['ringkasan']) ?></textarea></div>
  <div class="f2">
    <div class="f"><label for="tujuan">Ditujukan kepada</label><input class="in" id="tujuan" name="tujuan" list="tj" maxlength="150" value="<?= e($v['tujuan']) ?>"><datalist id="tj"><option>Kepala</option><option>Sekretaris</option><option>Bidang Pencegahan</option><option>Bidang Pemadaman</option></datalist></div>
    <div class="f"><label for="file">Dokumen surat dari pengirim</label><input class="in" type="file" id="file" name="file" accept="<?= e(format_surat_accept()) ?>"><div class="hint">PDF, gambar, Word, Excel, PowerPoint, OpenDocument, RTF, TXT, atau CSV. Maks. <?= MAX_UPLOAD_MB ?> MB<?= $s && $s['file'] ? '. File saat ini tetap tersimpan bila tidak diganti.' : '' ?></div></div>
  </div>
  <?php if (!$s): ?><div class="f2">
    <div class="f"><label for="disposisi_kepada">Disposisi kepada</label><input class="in" id="disposisi_kepada" name="disposisi_kepada" list="tj" maxlength="150" value="<?= e($v['disposisi_kepada'] ?? '') ?>"></div>
    <div class="f"><label for="instruksi">Instruksi</label><input class="in" id="instruksi" name="instruksi" maxlength="250" value="<?= e($v['instruksi'] ?? '') ?>"></div>
  </div><?php else: ?><div class="hint" style="margin-bottom:18px">Disposisi surat ini dikelola di halaman detail surat.</div><?php endif; ?>
  <div class="f" style="max-width:240px"><label for="status">Status simpan</label><select class="in" id="status" name="status"><?php foreach (status_surat_list() as $k => $l): ?><option value="<?= $k ?>" <?= $v['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="fbtns"><button class="btn btn-red" type="submit"><?= $s ? 'Simpan perubahan' : 'Simpan ke buku agenda' ?></button><a class="btn btn-line" href="<?= $s ? 'surat_masuk_detail.php?id=' . $id : 'agenda.php' ?>">Batal</a></div>
</form>

<div class="pvcol">
  <section class="received-doc-card">
    <div class="received-doc-head"><div><p class="eyebrow">Dokumen asli</p><h2>Surat yang diterima</h2><p class="muted small">Pratinjau berdasarkan file dari pengirim, bukan surat yang dibuat ulang.</p></div><?php if ($s && $s['file']): ?><a class="btn btn-line btn-sm" href="<?= e($savedUrl) ?>" download><?= icon('download', 16) ?> Unduh file</a><?php endif; ?></div>
    <div id="pvFileInfo" class="received-file-info"><?php if ($s && $s['file']): ?><b><?= e(basename($s['file'])) ?></b><span><?= e(strtoupper($savedExt)) ?> · dokumen tersimpan</span><?php else: ?>Pilih file surat di formulir untuk melihat pratinjau dokumen.<?php endif; ?></div>
    <div id="pvFilePreview" class="received-file-preview"><?php if ($s && $s['file'] && $savedExt === 'pdf'): ?><iframe title="Pratinjau surat PDF" src="<?= e($savedUrl) ?>"></iframe><?php elseif ($s && $s['file'] && in_array($savedExt, ['jpg','jpeg','png','webp'], true)): ?><img src="<?= e($savedUrl) ?>" alt="Dokumen surat yang diterima"><?php elseif ($s && $s['file']): ?><div class="file-fallback"><b>FILE <?= e(strtoupper($savedExt)) ?></b><span>Format ini diterima dan disimpan sebagai dokumen asli. Buka atau unduh untuk melihat isinya.</span><a class="btn btn-navy btn-sm" href="<?= e($savedUrl) ?>" target="_blank" rel="noopener">Buka dokumen</a></div><?php else: ?><div class="file-fallback"><b>Belum ada dokumen</b><span>Pratinjau PDF dan gambar akan tampil langsung. Format dokumen lainnya bisa dibuka atau diunduh setelah dipilih/disimpan.</span></div><?php endif; ?></div>
  </section>
  <p class="pvcap">Pratinjau lembar registrasi penerimaan. Nomor agenda dibuat otomatis saat disimpan.</p>
  <div class="pvbar"><span class="sp"></span><label class="sr-only" for="pvZoom">Perbesar</label><select class="in" id="pvZoom" style="width:auto"><option value="fit">Pas lebar</option><option value="0.8">80%</option><option value="1">100%</option></select></div>
  <div class="pvstage" id="pvStage"><div class="pvpaper" id="pvPaper">
    <?= kop_surat_html(false) ?>
    <div class="lembar-t">LEMBAR PENERIMAAN DAN DISPOSISI</div>
    <table class="lembar"><tbody>
      <tr><td>Nomor agenda</td><td><?= e($agendaTampil) ?></td></tr>
      <tr><td>Tanggal terima</td><td id="pv_terima"></td></tr>
      <tr><td>Nomor surat</td><td id="pv_nosurat"></td></tr>
      <tr><td>Tanggal surat</td><td id="pv_tglsurat"></td></tr>
      <tr><td>Asal surat</td><td id="pv_asal"></td></tr>
      <tr><td>Perihal</td><td id="pv_perihal"></td></tr>
      <tr><td>Jenis / sifat</td><td id="pv_jenis"></td></tr>
      <tr><td>Lampiran</td><td id="pv_lampiran"></td></tr>
      <tr><td>Klasifikasi</td><td id="pv_klas"></td></tr>
      <tr><td>Ditujukan kepada</td><td id="pv_tujuan"></td></tr>
      <tr><td>Status</td><td id="pv_status"></td></tr>
    </tbody></table>
    <p style="margin:0 0 4px"><b>Ringkasan isi</b></p><p id="pv_ringkasan" style="margin-bottom:16px">—</p>
    <table style="width:100%"><tbody><tr><td style="width:50%;vertical-align:top"><b>Disposisi kepada:</b> <span id="pv_disp"></span></td><td style="vertical-align:top"><b>Instruksi:</b> <span id="pv_instr"></span></td></tr></tbody></table>
  </div></div>
</div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
