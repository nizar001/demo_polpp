<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator');
$S = settings();

/* ---------- Simpan (AJAX) ---------- */
if (is_post() && post('do') === 'simpan') {
    try {
        csrf_check();
        $id = (int)post('id');
        $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('tanggal')) ? post('tanggal') : date('Y-m-d');
        $klas = post('klasifikasi');
        $sifat = in_array(post('sifat'), SIFAT_SURAT, true) ? post('sifat') : 'Biasa';
        $status = in_array(post('status'), ['Draft', 'Final', 'Terkirim'], true) ? post('status') : 'Draft';
        $jenis = mb_substr(post('jenis') ?: 'Umum', 0, 80);
        $ttdNama = mb_substr(post('penandatangan'), 0, 150);
        $ttdJabatan = mb_substr(post('jabatan_ttd'), 0, 200);
        $ttdPangkat = mb_substr(post('pangkat_ttd'), 0, 120);
        $ttdNip = mb_substr(post('nip_ttd'), 0, 40);
        $html = sanitize_html(paper_out((string)($_POST['isi_html'] ?? '')));
        if (trim(strip_tags($html)) === '') throw new RuntimeException('Isi surat masih kosong.');
        if (post('perihal') === '' || post('tujuan') === '') throw new RuntimeException('Isi dulu kolom Perihal dan Tujuan surat.');
        $nomor = post('nomor');
        $tahun = (int)date('Y', strtotime($tgl));

        if ($id) {
            $old = row('SELECT * FROM surat_keluar WHERE id=?', [$id]);
            if (!$old) throw new RuntimeException('Surat tidak ditemukan.');
            $d = ['no_surat' => $nomor ?: $old['no_surat'], 'tgl_surat' => $tgl, 'tujuan' => post('tujuan'), 'perihal' => post('perihal'), 'sifat' => $sifat,
                'klasifikasi' => $klas, 'lampiran' => post('lampiran'), 'jenis' => $jenis, 'penandatangan' => $ttdNama, 'jabatan_ttd' => $ttdJabatan, 'pangkat_ttd' => $ttdPangkat, 'nip_ttd' => $ttdNip, 'isi_html' => $html, 'status' => $status, 'wa_tujuan' => post('wa_tujuan'), 'updated_at' => now()];
            update('surat_keluar', $id, $d);
            $token = $old['token'];
            log_act('Ubah surat keluar', $d['no_surat']);
        } else {
            $urut = next_urut('surat_keluar', $tahun);
            if ($nomor === '') $nomor = format_nomor_keluar($urut, $klas, $tgl);
            $dupe = (int)val('SELECT COUNT(*) FROM surat_keluar WHERE no_surat=? AND tahun=?', [$nomor, $tahun]);
            if ($dupe) {
                $baru = format_nomor_keluar($urut, $klas, $tgl);
                if ($baru === $nomor) $baru .= '-' . $urut;
                $html = str_replace(e($nomor), e($baru), $html);
                $nomor = $baru;
            }
            $token = bin2hex(random_bytes(12));
            $id = insert('surat_keluar', ['no_urut' => $urut, 'tahun' => $tahun, 'no_surat' => $nomor, 'tgl_surat' => $tgl, 'tujuan' => post('tujuan'), 'perihal' => post('perihal'),
                'sifat' => $sifat, 'klasifikasi' => $klas, 'lampiran' => post('lampiran'), 'jenis' => $jenis, 'penandatangan' => $ttdNama, 'jabatan_ttd' => $ttdJabatan, 'pangkat_ttd' => $ttdPangkat, 'nip_ttd' => $ttdNip, 'isi_html' => $html, 'status' => $status, 'token' => $token,
                'wa_tujuan' => post('wa_tujuan'), 'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]);
            log_act('Buat surat keluar', $nomor . ' · ' . post('perihal'));
        }
        $now = row('SELECT no_surat,status FROM surat_keluar WHERE id=?', [$id]);
        json_out(['ok' => true, 'id' => $id, 'no_surat' => $now['no_surat'], 'status' => $now['status'], 'token' => $token, 'link' => abs_url('lihat.php?t=' . $token)]);
    } catch (Throwable $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 400);
    }
}

/* ---------- Muat data ---------- */
$id = (int)get('id');
$r = $id ? row('SELECT * FROM surat_keluar WHERE id=?', [$id]) : null;
if ($id && !$r) { flash('error', 'Surat tidak ditemukan.'); redirect('admin/surat_keluar.php'); }
$tpls = rows('SELECT id,nama,kategori,isi_html FROM template_surat ORDER BY nama');
$ttdRows = rows("SELECT id,nama,jabatan,pangkat,nip FROM personel WHERE aktif=1 ORDER BY urutan,nama");
$ttdNamaVal = $r['penandatangan'] ?? ((($S['pejabat_nama'] ?? '') === 'NAMA KEPALA SATPOL PP') ? '' : ($S['pejabat_nama'] ?? ''));
$ttdJabatanVal = $r['jabatan_ttd'] ?? ($S['pejabat_jabatan'] ?? '');
$ttdPangkatVal = $r['pangkat_ttd'] ?? ((($S['pejabat_pangkat'] ?? '') === 'Pangkat / Golongan') ? '' : ($S['pejabat_pangkat'] ?? ''));
$ttdNipVal = $r['nip_ttd'] ?? ((preg_match('/^NIP\.?\s*0+$/i', (string)($S['pejabat_nip'] ?? ''))) ? '' : ($S['pejabat_nip'] ?? ''));
$tplMap = []; foreach ($tpls as $t) $tplMap[$t['id']] = paper_in($t['isi_html']);
$startTpl = (int)get('tpl');
if (!$r && !$startTpl) { foreach ($tpls as $t) if ($t['kategori'] === 'Umum') { $startTpl = (int)$t['id']; break; } if (!$startTpl && $tpls) $startTpl = (int)$tpls[0]['id']; }
$startHtml = $r ? paper_in((string)$r['isi_html']) : ($tplMap[$startTpl] ?? kop_html($S) . '<p><br></p>');
$tglVal = $r['tgl_surat'] ?? date('Y-m-d');
$urutNext = next_urut('surat_keluar', (int)date('Y'));
$nomorVal = $r['no_surat'] ?? format_nomor_keluar($urutNext, '', $tglVal);

admin_header($r ? 'Ubah Surat' : 'Buat Surat', 'buat_surat.php');
page_head($r ? 'Ubah surat keluar' : 'Buat surat keluar', 'Isi data di kiri, hasilnya langsung tampil di lembar surat. Klik langsung di lembar untuk mengetik.',
    '<span class="dirty-ind" id="dirty-ind" hidden>● Belum disimpan</span>'
    . '<button type="button" class="btn btn-ghost" id="btn-print">' . icon('printer', 16) . ' Cetak</button>'
    . '<button type="button" class="btn btn-ghost" id="btn-word">' . icon('file', 16) . ' Word</button>'
    . '<button type="button" class="btn btn-wa" id="btn-wa">' . icon('whatsapp', 16) . ' WhatsApp</button>'
    . '<button type="button" class="btn btn-primary" id="btn-save">' . icon('save', 16) . ' Simpan</button>');
?>
<div class="editor-grid">
  <aside class="side-form"><div class="card form">
    <input type="hidden" id="f-id" value="<?= (int)$id ?>">
    <?php if (!$r): ?><div class="field"><label class="lbl">Mulai dari template</label>
      <select class="inp" id="tpl-pick"><?php foreach ($tpls as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === $startTpl ? 'selected' : '' ?>><?= e($t['nama']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="field"><label class="lbl">Nomor surat <small>(otomatis, boleh diubah)</small></label><input class="inp" id="f-nomor" data-field="nomor" value="<?= e($nomorVal) ?>"></div>
    <div class="grid2">
      <div class="field"><label class="lbl">Tanggal</label><input class="inp" type="date" id="f-tgl" data-field="tanggal" value="<?= e($tglVal) ?>"></div>
      <div class="field"><label class="lbl">Sifat</label><select class="inp" data-field="sifat"><?= opt_list(SIFAT_SURAT, $r['sifat'] ?? 'Biasa') ?></select></div>
    </div>
    <div class="field"><label class="lbl">Jenis surat</label><input class="inp" id="f-jenis" list="jenis-surat-keluar" value="<?= e($r['jenis'] ?? 'Umum') ?>" placeholder="Pilih atau ketik jenis surat"><datalist id="jenis-surat-keluar"><option>Undangan</option><option>Tugas</option><option>Perintah</option><option>Edaran</option><option>Pemberitahuan</option><option>Permohonan</option><option>Keterangan</option><option>Rekomendasi</option><option>Jawaban</option><option>Umum</option></datalist></div>
    <div class="field"><label class="lbl">Klasifikasi <small>(kode arsip)</small></label><select class="inp" id="f-klas"><option value="">— tidak diisi —</option><?= opt_list(KLASIFIKASI, $r['klasifikasi'] ?? '', true) ?></select></div>
    <div class="field"><label class="lbl">Lampiran</label><input class="inp" data-field="lampiran" value="<?= e($r['lampiran'] ?? '-') ?>"></div>
    <div class="field"><label class="lbl">Perihal <span class="req">*</span></label><input class="inp" data-field="perihal" value="<?= e($r['perihal'] ?? '') ?>" placeholder="mis. Undangan Rapat Koordinasi"></div>
    <div class="field"><label class="lbl">Tujuan (Yth.) <span class="req">*</span></label><input class="inp" data-field="tujuan" value="<?= e($r['tujuan'] ?? '') ?>" placeholder="mis. Camat Majalengka"></div>
    <div class="field"><label class="lbl">No. WhatsApp tujuan <small>(opsional)</small></label><input class="inp" id="f-wa" inputmode="tel" value="<?= e($r['wa_tujuan'] ?? '') ?>" placeholder="0812…"></div>
    <div class="form-section-label">Penandatangan surat</div>
    <div class="field"><label class="lbl">Ambil dari data personel</label><select class="inp" id="f-ttd-pilih"><option value="">Isi manual / gunakan pejabat profil</option><?php foreach ($ttdRows as $person): ?><option value="<?= (int)$person['id'] ?>" data-nama="<?= e($person['nama']) ?>" data-jabatan="<?= e($person['jabatan'] ?? '') ?>" data-pangkat="<?= e($person['pangkat'] ?? '') ?>" data-nip="<?= e($person['nip'] ?? '') ?>" <?= ($ttdNamaVal === $person['nama']) ? 'selected' : '' ?>><?= e($person['nama']) ?><?= $person['jabatan'] ? ' · ' . e($person['jabatan']) : '' ?></option><?php endforeach; ?></select></div>
    <div class="field"><label class="lbl">Nama penandatangan</label><input class="inp" id="f-ttd-nama" value="<?= e($ttdNamaVal) ?>"></div>
    <div class="field"><label class="lbl">Jabatan penandatangan</label><input class="inp" id="f-ttd-jabatan" value="<?= e($ttdJabatanVal) ?>"></div>
    <div class="grid2"><div class="field"><label class="lbl">Pangkat / golongan</label><input class="inp" id="f-ttd-pangkat" value="<?= e($ttdPangkatVal) ?>"></div><div class="field"><label class="lbl">NIP</label><input class="inp" id="f-ttd-nip" value="<?= e($ttdNipVal) ?>"></div></div>
    <div class="field"><label class="lbl">Status</label><select class="inp" id="f-status"><?= opt_list(['Draft', 'Final', 'Terkirim'], $r['status'] ?? 'Draft') ?></select>
      <p class="hint">Draft = masih disunting. Final/Terkirim = tautan WhatsApp aktif.</p></div>
  </div>
  <div class="card form" id="custom-card" style="margin-top:14px" hidden><div class="card-h"><h3>Data surat ini</h3></div><p class="hint" style="margin:-6px 0 10px">Kolom bertanda <code>{{…}}</code> pada template. Isi di sini, lembar ikut terisi.</p><div id="custom-fields"></div></div>
  </aside>

  <div class="stage">
    <div class="ribbon-wrap"><?= editor_ribbon() ?><?= editor_logo_pop() ?></div>
    <?= editor_logo_tools() ?>
    <div class="paper-wrap" id="paper-wrap">
      <div class="paper-zoomer" id="zoomer"><div class="ruler" id="ruler" aria-hidden="true"></div>
        <div class="paper paged" id="paper" contenteditable="true" spellcheck="false"><?= $startHtml ?></div></div>
    </div>
    <?= editor_statusbar() ?>
  </div>
</div>

<script type="application/json" id="tpl-data"><?= json_encode($tplMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script>
window.EDITOR = {
  kop: <?= json_encode(paper_in(kop_html($S)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
  ttd: <?= json_encode(ttd_html($S), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
  city: <?= json_encode($S['kota'] ?? 'Majalengka', JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>
};
window.NOMOR = {urut: <?= $urutNext ?>, fmt: <?= json_encode(setting('format_nomor', '{klas}/{no}/{kode}/{tahun}')) ?>, kode: <?= json_encode(setting('kode_instansi', 'Satpol PP')) ?>, edit: <?= $r ? 'true' : 'false' ?>};
window.INSTANSI = <?= json_encode(($S['instansi_nama'] ?? '') . ' ' . ucwords(strtolower($S['pemda'] ?? ''))) ?>;
</script>
<?php
$inline = <<<'JSEND'
(function () {
  var $ = function (s) { return document.querySelector(s); };
  var ROM = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
  var manualNomor = NOMOR.edit;
  function nomorBaru() {
    var d = $('#f-tgl').value ? new Date($('#f-tgl').value + 'T00:00:00') : new Date();
    var m = d.getMonth() + 1, k = $('#f-klas').value || '000';
    return NOMOR.fmt.replace('{klas}', k).replace('{no}', ('000' + NOMOR.urut).slice(-3)).replace('{kode}', NOMOR.kode)
      .replace('{bulan}', ('0' + m).slice(-2)).replace('{rom}', ROM[m]).replace('{tahun}', d.getFullYear());
  }
  function applyNomor() {
    if (manualNomor) return;
    var el = $('#f-nomor'); el.value = nomorBaru(); el.dispatchEvent(new Event('input'));
  }
  $('#f-nomor').addEventListener('input', function (e) { if (e.isTrusted) manualNomor = true; });
  $('#f-klas').addEventListener('change', function () { applyNomor(); PaperEditor.dirty(); });
  $('#f-tgl').addEventListener('change', applyNomor);
  ['#f-wa', '#f-status'].forEach(function (s) { $(s).addEventListener('input', PaperEditor.dirty); });
  applyNomor();

  var tp = $('#tpl-pick');
  if (tp) tp.addEventListener('change', function () {
    var T = JSON.parse($('#tpl-data').textContent), go = function () { PaperEditor.setHtml(T[tp.value]); applyNomor(); };
    if (!$('#f-id').value && document.getElementById('paper').innerText.trim().length > 0) {
      confirmBox('Isi lembar saat ini akan diganti dengan template yang dipilih. Lanjutkan?', 'Ganti template?', 'Ya, ganti').then(function (ok) { if (ok) go(); else location.reload(); });
    } else go();
  });

  function val(k) { var e = document.querySelector('[data-field="' + k + '"]'); return e ? e.value : ''; }
  function save(status) {
    var fd = new FormData();
    fd.append('do', 'simpan'); fd.append('_csrf', APP.csrf); fd.append('id', $('#f-id').value);
    fd.append('nomor', val('nomor')); fd.append('tanggal', val('tanggal')); fd.append('sifat', val('sifat')); fd.append('lampiran', val('lampiran'));
    fd.append('perihal', val('perihal')); fd.append('tujuan', val('tujuan')); fd.append('klasifikasi', $('#f-klas').value);
    fd.append('jenis', $('#f-jenis').value); fd.append('penandatangan', $('#f-ttd-nama').value); fd.append('jabatan_ttd', $('#f-ttd-jabatan').value);
    fd.append('pangkat_ttd', $('#f-ttd-pangkat').value); fd.append('nip_ttd', $('#f-ttd-nip').value);
    fd.append('wa_tujuan', $('#f-wa').value); fd.append('status', status || $('#f-status').value);
    PaperEditor.deselect(); fd.append('isi_html', PaperEditor.html());
    return fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r.ok) { toast(r.error || 'Gagal menyimpan.', 'error'); return null; }
      $('#f-id').value = r.id; $('#f-status').value = r.status; $('#f-nomor').value = r.no_surat; manualNomor = true;
      $('#f-nomor').dispatchEvent(new Event('input')); PaperEditor.clean();
      history.replaceState(null, '', location.pathname + '?id=' + r.id);
      return r;
    }).catch(function () { toast('Koneksi bermasalah. Coba lagi.', 'error'); return null; });
  }
  $('#btn-save').addEventListener('click', function () { save().then(function (r) { if (r) toast('Surat tersimpan sebagai ' + r.status + '.'); }); });
  $('#btn-print').addEventListener('click', function () {
    var n = PaperEditor.unresolved();
    var go = function () { PaperEditor.deselect(); window.print(); };
    if (n) confirmBox('Masih ada ' + n + ' kolom {{…}} yang belum diisi dan akan ikut tercetak. Tetap cetak?', 'Surat belum lengkap', 'Tetap cetak').then(function (ok) { if (ok) go(); }); else go();
  });
  $('#btn-word').addEventListener('click', function () {
    save().then(function (r) { if (r) location.href = APP.base + '/admin/cetak.php?id=' + r.id + '&fmt=doc'; });
  });
  $('#btn-wa').addEventListener('click', function () {
    var n = PaperEditor.unresolved();
    var go = function () {
      var st = $('#f-status').value === 'Draft' ? 'Final' : $('#f-status').value;
      save(st).then(function (r) {
        if (!r) return;
        var msg = 'Yth. ' + val('tujuan') + ',\n\nBersama pesan ini kami sampaikan surat ' + r.no_surat + ' perihal "' + val('perihal') + '" dari ' + INSTANSI + '.\n\nSurat dapat dilihat dan diunduh melalui tautan berikut:\n' + r.link + '\n\nTerima kasih.';
        waShare({ num: $('#f-wa').value, msg: msg, hint: 'Tautan di atas bisa dibuka langsung oleh penerima. Surat tetap tercatat di sistem.',
          before: function (num) { $('#f-wa').value = num; var fd = new FormData(); fd.append('_csrf', APP.csrf); fd.append('id', r.id);
            return fetch(APP.base + '/admin/api.php?a=mark_sent', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function () { $('#f-status').value = 'Terkirim'; save('Terkirim'); }); } });
      });
    };
    if (n) confirmBox('Masih ada ' + n + ' kolom {{…}} yang belum diisi. Tetap bagikan?', 'Surat belum lengkap', 'Tetap bagikan').then(function (ok) { if (ok) go(); }); else go();
  });
})();
JSEND;
admin_footer('editor.js', $inline);
