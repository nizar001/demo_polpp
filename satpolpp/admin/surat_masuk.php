<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator', 'pimpinan');
$canEdit = can('operator');
$act = get('act');
$id = (int)get('id');

/* ---------- Simpan / hapus ---------- */
if (is_post()) {
    csrf_check();
    $do = post('do');
    try {
        if ($do === 'simpan' && $canEdit) {
            $eid = (int)post('id');
            $d = [
                'no_surat' => (post('no_surat') !== '' ? post('no_surat') : null), 'tgl_surat' => post('tgl_surat') ?: null, 'tgl_terima' => post('tgl_terima') ?: date('Y-m-d'),
                'pengirim' => post('pengirim'), 'jenis' => mb_substr(post('jenis') ?: 'Lainnya', 0, 80), 'tujuan' => mb_substr(post('tujuan'), 0, 200), 'perihal' => post('perihal'), 'sifat' => in_array(post('sifat'), SIFAT_SURAT, true) ? post('sifat') : 'Biasa',
                'klasifikasi' => post('klasifikasi'), 'lampiran' => post('lampiran'), 'ringkasan' => post('ringkasan'), 'updated_at' => now(),
            ];
            if ($d['pengirim'] === '' || $d['perihal'] === '') throw new RuntimeException('Asal surat dan perihal wajib diisi. Nomor surat pengirim boleh dikosongkan bila tidak tercantum.');
            $up = save_upload('file', 'surat', ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv'], 15, true);
            if ($eid) {
                $old = row('SELECT * FROM surat_masuk WHERE id=?', [$eid]);
                if (!$old) throw new RuntimeException('Data tidak ditemukan.');
                if ($up) { delete_file($old['file']); $d['file'] = $up['path']; $d['file_nama'] = $up['name']; }
                update('surat_masuk', $eid, $d);
                log_act('Ubah surat masuk', (string)($d['no_surat'] ?: '(tanpa nomor)')); 
                flash('success', 'Surat masuk diperbarui.');
                redirect('admin/surat_masuk.php?id=' . $eid);
            }
            $initialTo = (int)post('disposisi_kepada');
            if ($initialTo > 0 && can('pimpinan', 'operator') && !row('SELECT id FROM users WHERE id=? AND aktif=1', [$initialTo])) {
                throw new RuntimeException('Penerima disposisi awal tidak tersedia.');
            }
            $tahun = (int)date('Y', strtotime($d['tgl_terima']));
            $urut = next_urut('surat_masuk', $tahun);
            $d += ['no_urut' => $urut, 'tahun' => $tahun, 'no_agenda' => sprintf('SM-%d-%04d', $tahun, $urut), 'status' => 'Baru', 'created_by' => $u['id'], 'created_at' => now(),
                'file' => $up['path'] ?? null, 'file_nama' => $up['name'] ?? null];
            $nid = insert('surat_masuk', $d);
            if ($initialTo > 0 && can('pimpinan', 'operator')) {
                insert('disposisi', [
                    'surat_id' => $nid, 'dari' => $u['id'], 'kepada' => $initialTo,
                    'instruksi' => post('disposisi_instruksi') ?: 'Mohon ditindaklanjuti.',
                    'catatan' => post('disposisi_catatan'), 'batas' => post('disposisi_batas') ?: null,
                    'prioritas' => in_array(post('disposisi_prioritas'), SIFAT_SURAT, true) ? post('disposisi_prioritas') : 'Biasa',
                    'status' => 'Baru', 'created_at' => now(),
                ]);
                q("UPDATE surat_masuk SET status='Didisposisikan', updated_at=? WHERE id=?", [now(), $nid]);
            }
            log_act('Catat surat masuk', $d['no_agenda'] . ' · ' . $d['perihal']);
            flash('success', 'Surat masuk dicatat dengan nomor agenda ' . $d['no_agenda'] . '.');
            redirect('admin/surat_masuk.php?id=' . $nid);
        }
        if ($do === 'hapus' && can('admin')) {
            $r = row('SELECT * FROM surat_masuk WHERE id=?', [(int)post('id')]);
            if ($r) {
                delete_file($r['file']);
                q('DELETE FROM disposisi WHERE surat_id=?', [$r['id']]);
                q('DELETE FROM surat_masuk WHERE id=?', [$r['id']]);
                log_act('Hapus surat masuk', $r['no_agenda']);
                flash('success', 'Surat masuk dihapus.');
            }
            redirect('admin/surat_masuk.php');
        }
        if ($do === 'disposisi' && can('pimpinan', 'operator')) {
            $sid = (int)post('surat_id');
            $kepada = array_filter(array_map('intval', (array)($_POST['kepada'] ?? [])));
            $ins = array_map('strval', (array)($_POST['instruksi'] ?? []));
            if (!row('SELECT 1 FROM surat_masuk WHERE id=?', [$sid])) throw new RuntimeException('Surat tidak ditemukan.');
            if (!$kepada) throw new RuntimeException('Pilih minimal satu penerima disposisi.');
            if (!$ins && post('catatan') === '') throw new RuntimeException('Isi instruksi atau catatan disposisi.');
            foreach ($kepada as $k) {
                insert('disposisi', [
                    'surat_id' => $sid, 'dari' => $u['id'], 'kepada' => $k, 'instruksi' => implode("\n", $ins), 'catatan' => post('catatan'),
                    'batas' => post('batas') ?: null, 'prioritas' => in_array(post('prioritas'), SIFAT_SURAT, true) ? post('prioritas') : 'Biasa', 'status' => 'Baru', 'created_at' => now(),
                ]);
            }
            q("UPDATE surat_masuk SET status='Didisposisikan', updated_at=? WHERE id=? AND status='Baru'", [now(), $sid]);
            log_act('Disposisi', 'Surat #' . $sid . ' ke ' . count($kepada) . ' orang');
            flash('success', 'Disposisi dikirim ke ' . count($kepada) . ' penerima.');
            redirect('admin/surat_masuk.php?id=' . $sid);
        }
        if ($do === 'selesai' && $canEdit) {
            q("UPDATE surat_masuk SET status='Selesai', updated_at=? WHERE id=?", [now(), (int)post('id')]);
            log_act('Selesaikan surat masuk', '#' . (int)post('id'));
            flash('success', 'Surat ditandai selesai.');
            redirect('admin/surat_masuk.php?id=' . (int)post('id'));
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        $act = 'form';
        $_GET['id'] = $id = (int)post('id');
    }
}

/* ---------- Detail ---------- */
if ($id && $act !== 'form') {
    $r = row('SELECT s.*, u.nama oleh FROM surat_masuk s LEFT JOIN users u ON u.id=s.created_by WHERE s.id=?', [$id]);
    if (!$r) { flash('error', 'Surat tidak ditemukan.'); redirect('admin/surat_masuk.php'); }
    $dis = rows('SELECT d.*, a.nama dari_nama, b.nama kepada_nama FROM disposisi d LEFT JOIN users a ON a.id=d.dari LEFT JOIN users b ON b.id=d.kepada WHERE d.surat_id=? ORDER BY d.id DESC', [$id]);
    $users = rows('SELECT id,nama,jabatan FROM users WHERE aktif=1 ORDER BY nama');
    admin_header('Surat Masuk ' . $r['no_agenda'], 'surat_masuk.php');
    page_head($r['perihal'], 'Agenda ' . $r['no_agenda'] . ' · diterima ' . tgl_id($r['tgl_terima']),
        '<a class="btn btn-ghost" href="' . e(url('admin/surat_masuk.php')) . '">&larr; Kembali</a>'
        . (can('pimpinan', 'operator') ? '<button class="btn btn-gold" data-open="dispo-modal">' . icon('share', 16) . ' Disposisikan</button>' : '')
        . ($canEdit ? '<a class="btn btn-ghost" href="' . e(url('admin/surat_masuk.php?act=form&id=' . $id)) . '">' . icon('edit', 16) . ' Ubah</a>' : ''));
    ?>
<div class="grid g-main">
  <div class="grid" style="align-content:start">
    <div class="card"><div class="card-h"><h3>Rincian surat</h3><?= badge($r['status']) ?></div>
      <dl class="kv">
        <dt>Nomor surat</dt><dd><?= e($r['no_surat'] ?: '-') ?></dd><dt>Tanggal surat</dt><dd><?= e(tgl_id($r['tgl_surat'])) ?></dd><dt>Tanggal diterima</dt><dd><?= e(tgl_id($r['tgl_terima'])) ?></dd>
        <dt>Pengirim</dt><dd><?= e($r['pengirim']) ?></dd><dt>Jenis surat</dt><dd><?= e($r['jenis'] ?? 'Lainnya') ?></dd><dt>Ditujukan kepada</dt><dd><?= e($r['tujuan'] ?: '-') ?></dd><dt>Perihal</dt><dd><?= e($r['perihal']) ?></dd><dt>Sifat</dt><dd><?= badge($r['sifat']) ?></dd>
        <dt>Klasifikasi</dt><dd><?= $r['klasifikasi'] !== '' && $r['klasifikasi'] !== null ? e($r['klasifikasi'] . ' - ' . (KLASIFIKASI[$r['klasifikasi']] ?? '')) : '-' ?></dd><dt>Lampiran</dt><dd><?= e($r['lampiran'] ?: '-') ?></dd>
        <dt>Ringkasan</dt><dd><?= nl2br(e($r['ringkasan'] ?: '-')) ?></dd><dt>Dicatat oleh</dt><dd><?= e($r['oleh'] ?? '-') ?></dd></dl></div>
    <div class="card"><div class="card-h"><h3>Berkas surat</h3></div>
      <?php if ($r['file']): $ext = strtolower(pathinfo($r['file'], PATHINFO_EXTENSION)); ?>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><?= icon('file', 22) ?> <b><?= e($r['file_nama']) ?></b>
          <a class="btn btn-ghost btn-sm" target="_blank" href="<?= e(url('admin/berkas.php?t=sm&id=' . $id)) ?>"><?= icon('eye', 15) ?> Buka</a>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/berkas.php?t=sm&id=' . $id . '&dl=1')) ?>"><?= icon('download', 15) ?> Unduh</a></div>
        <?php if ($ext === 'pdf'): ?><iframe src="<?= e(url('admin/berkas.php?t=sm&id=' . $id)) ?>" style="width:100%;height:520px;border:1px solid var(--line);border-radius:12px;margin-top:14px" title="Pratinjau"></iframe>
        <?php elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)): ?><img src="<?= e(url('admin/berkas.php?t=sm&id=' . $id)) ?>" alt="" style="margin-top:14px;border-radius:12px;border:1px solid var(--line)"><?php endif; ?>
      <?php else: ?><p class="muted" style="margin:0">Belum ada berkas dipindai. <?php if ($canEdit): ?><a href="<?= e(url('admin/surat_masuk.php?act=form&id=' . $id)) ?>">Unggah sekarang</a><?php endif; ?></p><?php endif; ?></div>
  </div>
  <div class="grid" style="align-content:start">
    <div class="card"><div class="card-h"><h3>Riwayat disposisi</h3><span class="pill-num"><?= count($dis) ?></span></div>
      <?php if (!$dis): ?><p class="muted" style="margin:0">Belum didisposisikan.</p>
      <?php else: ?><ul class="timeline"><?php foreach ($dis as $d): ?><li class="<?= $d['status'] === 'Selesai' ? 'done' : '' ?>">
        <b><?= e($d['dari_nama'] ?? '-') ?> &rarr; <?= e($d['kepada_nama'] ?? '-') ?></b> <?= badge($d['status']) ?>
        <div class="t-sub"><?= e(dt_id($d['created_at'])) ?><?= $d['batas'] ? ' · batas ' . e(tgl_id($d['batas'], true)) : '' ?></div>
        <?php if ($d['instruksi']): ?><div style="margin-top:4px"><?= nl2br(e($d['instruksi'])) ?></div><?php endif; ?>
        <?php if ($d['catatan']): ?><div class="muted"><?= nl2br(e($d['catatan'])) ?></div><?php endif; ?>
        <?php if ($d['laporan']): ?><div class="alert a-ok" style="margin:6px 0 0;padding:8px 10px"><?= nl2br(e($d['laporan'])) ?></div><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?></div>
    <?php if ($canEdit): ?><div class="card"><div class="card-h"><h3>Tindakan</h3></div><div class="grid" style="gap:8px">
      <?php if ($r['status'] !== 'Selesai'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="selesai"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-ghost block"><?= icon('check', 16) ?> Tandai selesai</button></form><?php endif; ?>
      <?php if (can('admin')): ?><form method="post" data-confirm="Hapus surat ini beserta berkas dan disposisinya? Tindakan ini tidak bisa dibatalkan." data-ctitle="Hapus surat masuk?" data-cyes="Ya, hapus"><?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-ghost block" style="color:var(--err)"><?= icon('trash', 16) ?> Hapus surat</button></form><?php endif; ?></div></div><?php endif; ?>
  </div>
</div>

<dialog id="dispo-modal" class="modal"><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="disposisi"><input type="hidden" name="surat_id" value="<?= $id ?>">
  <div class="modal-h"><h3><?= icon('share', 20) ?> Buat disposisi</h3><button type="button" class="icon-btn" onclick="this.closest('dialog').close()"><?= icon('x', 18) ?></button></div>
  <div class="modal-b form">
    <div class="field"><label class="lbl">Disposisikan kepada <span class="req">*</span></label>
      <div style="max-height:150px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:6px 10px"><?php foreach ($users as $x): ?><label class="check" style="padding:4px 0"><input type="checkbox" name="kepada[]" value="<?= (int)$x['id'] ?>"> <span><?= e($x['nama']) ?> <small class="muted"><?= e($x['jabatan']) ?></small></span></label><?php endforeach; ?></div></div>
    <div class="field"><label class="lbl">Instruksi</label><div style="display:flex;flex-wrap:wrap;gap:6px 14px"><?php foreach (INSTRUKSI_DISPOSISI as $i): ?><label class="check"><input type="checkbox" name="instruksi[]" value="<?= e($i) ?>"> <?= e($i) ?></label><?php endforeach; ?></div></div>
    <div class="field"><label class="lbl">Catatan tambahan</label><textarea class="inp" name="catatan" rows="3"></textarea></div>
    <div class="grid2"><div><label class="lbl">Prioritas</label><select class="inp" name="prioritas"><?= opt_list(SIFAT_SURAT, $r['sifat']) ?></select></div><div><label class="lbl">Batas waktu</label><input class="inp" type="date" name="batas"></div></div>
  </div>
  <div class="modal-f"><button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Batal</button><button class="btn btn-primary">Kirim disposisi</button></div></form></dialog>
    <?php
    admin_footer(); exit;
}

/* ---------- Formulir ---------- */
if ($act === 'form') {
    if (!$canEdit) forbidden();
    $r = $id ? row('SELECT * FROM surat_masuk WHERE id=?', [$id]) : null;
    $v = fn(string $k, string $d = '') => e($_POST[$k] ?? ($r[$k] ?? $d));
    $dispositionUsers = (!$r && can('pimpinan', 'operator')) ? rows('SELECT id,nama,jabatan FROM users WHERE aktif=1 ORDER BY nama') : [];
    admin_header($r ? 'Ubah Surat Masuk' : 'Catat Surat Masuk', 'surat_masuk.php');
    page_head($r ? 'Ubah surat masuk' : 'Catat surat masuk', 'Nomor agenda dibuat otomatis oleh sistem.', '<a class="btn btn-ghost" href="' . e(url('admin/surat_masuk.php')) . '">&larr; Kembali</a>');
    ?>
<form method="post" enctype="multipart/form-data" class="card form" style="max-width:920px"><?= csrf_field() ?><input type="hidden" name="do" value="simpan"><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="grid2">
    <div class="field"><label class="lbl">Nomor surat pengirim <small>(opsional, bila tercantum pada dokumen)</small></label><input class="inp" name="no_surat" value="<?= $v('no_surat') ?>" placeholder="Kosongkan bila tidak ada nomor surat"></div>
    <div class="field"><label class="lbl">Pengirim / asal surat <span class="req">*</span></label><input class="inp" name="pengirim" required value="<?= $v('pengirim') ?>"></div>
    <div class="field"><label class="lbl">Tanggal surat</label><input class="inp" type="date" name="tgl_surat" value="<?= $v('tgl_surat') ?>"></div>
    <div class="field"><label class="lbl">Tanggal diterima</label><input class="inp" type="date" name="tgl_terima" value="<?= $v('tgl_terima', date('Y-m-d')) ?>"></div>
    <div class="field"><label class="lbl">Jenis surat</label><input class="inp" name="jenis" list="jenis-surat-masuk" value="<?= $v('jenis', 'Lainnya') ?>" placeholder="Pilih atau ketik jenis surat"><datalist id="jenis-surat-masuk"><option>Surat Tugas</option><option>Undangan</option><option>Pemberitahuan</option><option>Permohonan</option><option>Jawaban</option><option>Laporan</option><option>Rekomendasi</option><option>Edaran</option><option>Keterangan</option><option>Instruksi</option><option>Keputusan</option><option>Pengaduan</option><option>Lainnya</option></datalist></div>
    <div class="field"><label class="lbl">Ditujukan kepada</label><input class="inp" name="tujuan" list="tujuan-satpol" value="<?= $v('tujuan') ?>" placeholder="Pilih atau ketik unit tujuan"><datalist id="tujuan-satpol"><option>Kepala Satuan</option><option>Sekretariat</option><option>Bidang Penegakan Perundang-undangan Daerah</option><option>Bidang Ketertiban Umum dan Ketenteraman Masyarakat</option><option>Bidang Perlindungan Masyarakat dan Sumber Daya Aparatur</option><option>UPTD</option></datalist></div>
    <div class="field span2"><label class="lbl">Perihal <span class="req">*</span></label><input class="inp" name="perihal" required value="<?= $v('perihal') ?>"></div>
    <div class="field"><label class="lbl">Sifat surat</label><select class="inp" name="sifat"><?= opt_list(SIFAT_SURAT, $_POST['sifat'] ?? ($r['sifat'] ?? 'Biasa')) ?></select></div>
    <div class="field"><label class="lbl">Klasifikasi <small>(kode arsip)</small></label><select class="inp" name="klasifikasi"><option value="">— tidak diisi —</option><?= opt_list(KLASIFIKASI, $_POST['klasifikasi'] ?? ($r['klasifikasi'] ?? ''), true) ?></select></div>
    <div class="field"><label class="lbl">Lampiran</label><input class="inp" name="lampiran" placeholder="mis. 1 berkas / -" value="<?= $v('lampiran') ?>"></div>
    <div class="field"><label class="lbl">Berkas surat <small>(PDF, foto, Word, Excel, PowerPoint, OpenDocument, TXT/CSV; maks. 15 MB)</small></label>
      <label class="drop"><input type="file" id="sm-file" name="file" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.rtf,.txt,.csv"><?= icon('upload', 22) ?><br><b>Pilih berkas</b> atau seret ke sini<span class="fn" id="sm-file-name"><?= $r && $r['file_nama'] ? e($r['file_nama']) : '' ?></span></label><div id="sm-file-preview" class="file-preview" <?= $r && $r['file'] ? '' : 'hidden' ?>><?php if ($r && $r['file']): $savedExt = strtolower(pathinfo($r['file'], PATHINFO_EXTENSION)); ?><div class="file-preview-head"><b>Dokumen tersimpan</b><span><?= e($r['file_nama']) ?></span></div><?php if ($savedExt === 'pdf'): ?><iframe src="<?= e(url('admin/berkas.php?t=sm&id=' . $id)) ?>" title="Pratinjau PDF tersimpan"></iframe><?php elseif (in_array($savedExt, ['jpg','jpeg','png','gif','webp'], true)): ?><img src="<?= e(url('admin/berkas.php?t=sm&id=' . $id)) ?>" alt="Dokumen surat tersimpan"><?php else: ?><p>File <?= e(strtoupper($savedExt)) ?> tersimpan sebagai dokumen asli. <a target="_blank" href="<?= e(url('admin/berkas.php?t=sm&id=' . $id)) ?>">Buka berkas</a> atau unduh dari halaman detail.</p><?php endif; ?><?php endif; ?></div><?php if ($r && $r['file']): ?><p class="hint">Berkas saat ini tetap tersimpan jika tidak diganti. Unggah berkas baru untuk menggantinya.</p><?php endif; ?></div>
    <div class="field span2"><label class="lbl">Ringkasan isi</label><textarea class="inp" name="ringkasan" rows="3"><?= $v('ringkasan') ?></textarea></div>
  </div>
  <?php if ($dispositionUsers): ?><div class="card" style="margin-top:16px;background:var(--soft);box-shadow:none"><div class="card-h"><h3>Disposisi awal <small class="muted">(opsional)</small></h3></div><p class="hint" style="margin-top:0">Pilih penerima untuk langsung meneruskan surat setelah dicatat. Disposisi lanjutan tetap dapat dikelola di halaman detail.</p>
    <div class="grid2"><div class="field"><label class="lbl">Disposisikan kepada</label><select class="inp" name="disposisi_kepada"><option value="">Jangan disposisikan dulu</option><?php foreach ($dispositionUsers as $person): ?><option value="<?= (int)$person['id'] ?>" <?= (string)($_POST['disposisi_kepada'] ?? '') === (string)$person['id'] ? 'selected' : '' ?>><?= e($person['nama']) ?><?= $person['jabatan'] ? ' · ' . e($person['jabatan']) : '' ?></option><?php endforeach; ?></select></div>
      <div class="field"><label class="lbl">Prioritas disposisi</label><select class="inp" name="disposisi_prioritas"><?= opt_list(SIFAT_SURAT, $_POST['disposisi_prioritas'] ?? 'Biasa') ?></select></div>
      <div class="field span2"><label class="lbl">Instruksi</label><textarea class="inp" name="disposisi_instruksi" rows="2" placeholder="Contoh: Mohon dipelajari dan ditindaklanjuti."><?= e($_POST['disposisi_instruksi'] ?? '') ?></textarea></div>
      <div class="field"><label class="lbl">Catatan tambahan</label><input class="inp" name="disposisi_catatan" value="<?= e($_POST['disposisi_catatan'] ?? '') ?>"></div>
      <div class="field"><label class="lbl">Batas waktu</label><input class="inp" type="date" name="disposisi_batas" value="<?= e($_POST['disposisi_batas'] ?? '') ?>"></div></div></div><?php endif; ?>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('save', 16) ?> Simpan</button><a class="btn btn-ghost" href="<?= e(url('admin/surat_masuk.php')) ?>">Batal</a></div>
</form>
<script>
(function(){var input=document.getElementById('sm-file'),box=document.getElementById('sm-file-preview'),name=document.getElementById('sm-file-name');if(!input||!box)return;input.addEventListener('change',function(){box.innerHTML='';box.hidden=true;if(!input.files||!input.files[0])return;var f=input.files[0],ext=(f.name.split('.').pop()||'').toLowerCase(),url=URL.createObjectURL(f);name.textContent=f.name;box.hidden=false;var head=document.createElement('div'),title=document.createElement('b'),fileName=document.createElement('span');head.className='file-preview-head';title.textContent='Pratinjau berkas';fileName.textContent=f.name;head.appendChild(title);head.appendChild(fileName);box.appendChild(head);if(ext==='pdf'){var frame=document.createElement('iframe');frame.src=url;frame.title='Pratinjau PDF';box.appendChild(frame);}else if(['jpg','jpeg','png','gif','webp'].indexOf(ext)>=0){var img=document.createElement('img');img.src=url;img.alt='Pratinjau berkas';box.appendChild(img);}else{var p=document.createElement('p');p.textContent='Berkas '+ext.toUpperCase()+' siap disimpan dan dapat diunduh setelah surat dicatat.';box.appendChild(p);}});})();
</script>
    <?php
    admin_footer(); exit;
}

/* ---------- Daftar ---------- */
$qv = get('q'); $st = get('status'); $th = get('tahun', ''); $sf = get('sifat');
$w = ['1=1']; $p = [];
if ($qv !== '') { $w[] = '(no_surat LIKE ? OR pengirim LIKE ? OR jenis LIKE ? OR tujuan LIKE ? OR perihal LIKE ? OR no_agenda LIKE ?)'; array_push($p, "%$qv%", "%$qv%", "%$qv%", "%$qv%", "%$qv%", "%$qv%"); }
if ($st !== '') { $w[] = 'status=?'; $p[] = $st; }
if ($th !== '') { $w[] = 'tahun=?'; $p[] = (int)$th; }
if ($sf !== '') { $w[] = 'sifat=?'; $p[] = $sf; }
$pg = paginate('surat_masuk WHERE ' . implode(' AND ', $w), $p, 15, 'id,no_agenda,no_surat,pengirim,jenis,tujuan,perihal,tgl_terima,sifat,status,file', 'ORDER BY tgl_terima DESC, id DESC');
$tahunList = array_column(rows('SELECT DISTINCT tahun FROM surat_masuk WHERE tahun IS NOT NULL ORDER BY tahun DESC'), 'tahun');

admin_header('Surat Masuk', 'surat_masuk.php');
page_head('Surat masuk', 'Catat, simpan, dan disposisikan surat yang diterima.',
    $canEdit ? '<a class="btn btn-primary" href="' . e(url('admin/surat_masuk.php?act=form')) . '">' . icon('plus', 16) . ' Catat surat masuk</a>' : '');
?>
<form class="filters" method="get">
  <div class="search grow"><?= icon('search', 16) ?><input type="search" name="q" placeholder="Cari nomor, pengirim, perihal…" value="<?= e($qv) ?>"></div>
  <select class="inp" name="status" data-auto><option value="">Semua status</option><?= opt_list(['Baru', 'Didisposisikan', 'Selesai'], $st) ?></select>
  <select class="inp" name="sifat" data-auto><option value="">Semua sifat</option><?= opt_list(SIFAT_SURAT, $sf) ?></select>
  <select class="inp" name="tahun" data-auto><option value="">Semua tahun</option><?php foreach ($tahunList as $t): ?><option value="<?= (int)$t ?>" <?= (string)$t === $th ? 'selected' : '' ?>><?= (int)$t ?></option><?php endforeach; ?></select>
  <button class="btn btn-ghost">Cari</button><?php if ($qv . $st . $th . $sf !== ''): ?><a class="btn btn-ghost" href="surat_masuk.php">Reset</a><?php endif; ?>
</form>
<div class="card p0">
<?php if (!$pg['rows']): ?>
  <div class="empty"><div class="empty-ic"><?= icon('inbox', 32) ?></div><h2><?= $qv . $st . $th . $sf !== '' ? 'Tidak ada surat yang cocok' : 'Belum ada surat masuk' ?></h2>
    <p><?= $qv . $st . $th . $sf !== '' ? 'Coba ubah kata kunci atau filter pencarian.' : 'Catat surat pertama yang diterima agar tersimpan rapi dan bisa didisposisikan.' ?></p>
    <?php if ($canEdit && $qv . $st . $th . $sf === ''): ?><a class="btn btn-primary" href="<?= e(url('admin/surat_masuk.php?act=form')) ?>"><?= icon('plus', 16) ?> Catat surat masuk</a><?php endif; ?></div>
<?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Agenda</th><th>Surat</th><th>Diterima</th><th>Sifat</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($pg['rows'] as $r): ?><tr>
    <td><code><?= e($r['no_agenda']) ?></code></td>
    <td><a class="t-main" href="<?= e(url('admin/surat_masuk.php?id=' . $r['id'])) ?>"><?= e(excerpt($r['perihal'], 70)) ?></a><div class="t-sub"><?= e($r['pengirim']) ?> · <?= e($r['jenis'] ?? 'Lainnya') ?> · <?= e($r['no_surat']) ?> <?= $r['file'] ? icon('file', 13) : '' ?></div></td>
    <td><?= e(tgl_id($r['tgl_terima'], true)) ?></td><td><?= badge($r['sifat']) ?></td><td><?= badge($r['status']) ?></td>
    <td><div class="row-actions"><a class="ibtn" title="Buka" href="<?= e(url('admin/surat_masuk.php?id=' . $r['id'])) ?>"><?= icon('eye', 16) ?></a>
      <?php if ($canEdit): ?><a class="ibtn" title="Ubah" href="<?= e(url('admin/surat_masuk.php?act=form&id=' . $r['id'])) ?>"><?= icon('edit', 16) ?></a><?php endif; ?></div></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pager($pg) ?>
<?php endif; ?></div>
<?php admin_footer();
