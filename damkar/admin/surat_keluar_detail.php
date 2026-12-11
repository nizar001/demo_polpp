<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$id = (int) get('id');
$s = row('SELECT s.*, k.kode AS kk, k.nama AS kn FROM surat_keluar s LEFT JOIN klasifikasi k ON k.id = s.klasifikasi_id WHERE s.id = ?', [$id]);
if (!$s) { flash('Surat tidak ditemukan.', 'err'); redirect('surat_keluar.php'); }
$page_title = 'Detail surat keluar'; $active = 'surat_keluar'; $body_class = 'admin-print';
$edit = has_role('admin', 'operator');
if (is_post()) {
    csrf_check(); $act = post('act');
    if ($act === 'shared') { update('surat_keluar', ['dibagikan' => 1, 'no_wa' => nullable(post('no_wa'))], 'id = ?', [$id]); header('Content-Type: application/json'); die('{"ok":true}'); }
    if ($edit) {
        if ($act === 'arsip') { update('surat_keluar', ['arsip' => 1, 'lokasi_arsip' => nullable(post('lokasi')), 'tgl_arsip' => today()], 'id = ?', [$id]); log_act('arsip_surat_keluar', $s['no_surat']); flash('Surat dipindahkan ke arsip.'); }
        elseif ($act === 'final') { update('surat_keluar', ['status' => 'final'], 'id = ?', [$id]); log_act('surat_tercatat', $s['no_surat']); flash('Surat ditetapkan sebagai Tercatat. Tautan WhatsApp kini aktif.'); }
        elseif ($act === 'unarsip') { update('surat_keluar', ['arsip' => 0, 'lokasi_arsip' => null, 'tgl_arsip' => null], 'id = ?', [$id]); flash('Surat dikeluarkan dari arsip.'); }
        elseif ($act === 'scan') {
            $err = null; $f = upload_file('file', 'surat', ['pdf', 'jpg', 'jpeg', 'png'], $err);
            if ($err) flash($err, 'err'); elseif ($f) { hapus_file($s['file']); update('surat_keluar', ['file' => $f], 'id = ?', [$id]); flash('Scan surat bertanda tangan tersimpan.'); } else flash('Pilih file terlebih dahulu.', 'err');
        }
    }
    redirect('surat_keluar_detail.php?id=' . $id);
}
$link = abs_url('surat.php?t=' . $s['token']);
$pesan = "Yth. " . $s['tujuan'] . ",\n\nBersama ini kami kirimkan surat resmi dari " . setting('nama_instansi') . ":\nNomor: " . $s['no_surat'] . "\nPerihal: " . $s['perihal'] . "\n\nSurat dapat dibuka, dicetak, atau diunduh melalui tautan berikut:\n" . $link . "\n\nTerima kasih.\n" . setting('nama_singkat');
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="actionbar no-print">
  <a class="btn btn-line" href="surat_keluar.php">&larr; Daftar</a>
  <button class="btn btn-navy" data-print><?= icon('printer', 18) ?> Cetak</button>
  <a class="btn btn-line" href="../surat.php?t=<?= e($s['token']) ?>&doc=1"><?= icon('word', 18) ?> Unduh Word</a>
  <button class="btn btn-wa" id="btnWa"><?= icon('wa', 18) ?> Bagikan WhatsApp</button>
  <button class="btn btn-line" id="btnCopy"><?= icon('copy', 18) ?> Salin tautan</button>
  <?php if ($edit): ?><a class="btn btn-line sp" href="buat_surat.php?id=<?= $id ?>"><?= icon('edit', 18) ?> Ubah di editor</a><?php endif; ?>
</div>
<?php if ($s['status'] === 'draft'): ?><div class="alert warn no-print"><?= icon('alert', 20) ?><span style="flex:1">Surat ini masih berstatus <b>Draft</b>. Tautan publik untuk WhatsApp baru aktif setelah ditetapkan sebagai Tercatat.</span><?php if ($edit): ?><form method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="final"><button class="btn btn-navy btn-sm">Tetapkan Tercatat</button></form><?php endif; ?></div><?php endif; ?>
<div class="grid g-main">
  <div class="stage"><div class="paper"><?= surat_full_html($s['isi'], false, $s) ?></div></div>
  <div class="no-print">
    <div class="card"><h3>Informasi surat</h3><dl class="dl" style="grid-template-columns:120px 1fr">
      <dt>Nomor</dt><dd><b><?= e($s['no_surat']) ?></b></dd><dt>Tanggal</dt><dd><?= e(tgl_indo($s['tgl_surat'])) ?></dd><dt>Tujuan</dt><dd><?= e($s['tujuan']) ?></dd><dt>Perihal</dt><dd><?= e($s['perihal']) ?></dd>
      <dt>Jenis</dt><dd><?= e($s['jenis'] ?? 'Lainnya') ?></dd><dt>Status</dt><dd><span class="pill <?= $s['status'] === 'draft' ? 'draft' : 'tercatat' ?>"><?= $s['status'] === 'draft' ? 'Draft' : 'Tercatat' ?></span></dd><dt>Sifat</dt><dd><?= badge($s['sifat']) ?></dd><dt>Klasifikasi</dt><dd><?= $s['kk'] ? e($s['kk'] . ' - ' . $s['kn']) : '-' ?></dd><dt>WA tujuan</dt><dd><?= e($s['no_wa'] ?: '-') ?> <?= $s['dibagikan'] ? badge('terkirim', 'selesai') : '' ?></dd></dl></div>
    <?php if ($edit): ?>
    <div class="card"><h3>Scan surat bertanda tangan</h3>
      <?php if ($s['file']): ?><p><a class="btn btn-line btn-sm" target="_blank" href="<?= e(upload_url($s['file'])) ?>"><?= icon('file', 16) ?> Buka scan</a></p><?php endif; ?>
      <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="act" value="scan"><div class="fg"><input class="in" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required></div><button class="btn btn-navy btn-sm"><?= icon('upload', 16) ?> Unggah</button></form></div>
    <div class="card"><h3>Arsip</h3>
      <?php if ($s['arsip']): ?><p>Diarsipkan <?= e(tgl_indo($s['tgl_arsip'])) ?><br>Lokasi: <b><?= e($s['lokasi_arsip'] ?: '-') ?></b></p><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="unarsip"><button class="btn btn-line btn-sm" data-confirm="Keluarkan dari arsip?">Keluarkan dari arsip</button></form>
      <?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="arsip"><div class="fg"><label for="lokasi">Lokasi arsip fisik</label><input class="in" id="lokasi" name="lokasi" placeholder="mis. Rak B / Box 2"></div><button class="btn btn-navy btn-sm"><?= icon('archive', 16) ?> Arsipkan</button></form><?php endif; ?></div>
    <?php endif; ?>
  </div>
</div>
<div class="modal" id="waModal" role="dialog" aria-modal="true" aria-labelledby="waT"><div class="box">
  <h3 id="waT">Bagikan lewat WhatsApp</h3>
  <p class="muted small">Isi nomor tujuan. Setelah menekan Kirim, WhatsApp akan terbuka otomatis dengan pesan siap kirim.</p>
  <div class="fg"><label for="waNo">Nomor WhatsApp tujuan</label><input class="in" id="waNo" inputmode="tel" placeholder="08xxxxxxxxxx atau 628xxxxxxxxxx" value="<?= e($s['no_wa']) ?>"></div>
  <div class="fg"><label for="waMsg">Pesan</label><textarea class="in" id="waMsg" style="min-height:190px"><?= e($pesan) ?></textarea></div>
  <div class="acts"><button class="btn btn-wa" id="waGo"><?= icon('wa', 18) ?> Kirim ke WhatsApp</button><button class="btn btn-line" id="waX">Batal</button></div>
</div></div>
<?php $extra_foot = '<script>
(function(){
 var m=document.getElementById("waModal"),csrf=' . json_encode(csrf_token()) . ';
 document.getElementById("btnWa").onclick=function(){m.classList.add("open");document.getElementById("waNo").focus()};
 document.getElementById("waX").onclick=function(){m.classList.remove("open")};
 m.addEventListener("click",function(e){if(e.target===m)m.classList.remove("open")});
 document.getElementById("waGo").onclick=function(){
  var no=document.getElementById("waNo").value;
  if(!bukaWA(no,document.getElementById("waMsg").value))return;
  var fd=new FormData();fd.append("_csrf",csrf);fd.append("act","shared");fd.append("no_wa",no);
  fetch(location.href,{method:"POST",body:fd}).then(function(){m.classList.remove("open");toast("Pesan WhatsApp dibuka.")});
 };
 document.getElementById("btnCopy").onclick=function(){var l=' . json_encode($link) . ';(navigator.clipboard?navigator.clipboard.writeText(l):Promise.reject()).then(function(){toast("Tautan disalin.")},function(){prompt("Salin tautan:",l)})};
})();</script>';
require __DIR__ . '/../includes/admin_footer.php'; ?>
