<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin', 'operator');
$page_title = 'Buat surat'; $active = 'buat_surat'; $body_class = 'admin-print'; $own_head = true;

$tpls = rows("SELECT id, nama, kategori, perihal, isi FROM template_surat WHERE isi NOT LIKE '%{{nomor}}%' ORDER BY id");
$klas = rows('SELECT id, kode, nama FROM klasifikasi ORDER BY kode');
$ttd = rows("SELECT nama, jabatan, pangkat, nip FROM personel WHERE kategori IN ('pimpinan','struktural') ORDER BY urut, id");
$existing = null; $exData = null;
if ($id = (int) get('id')) {
    $existing = row('SELECT * FROM surat_keluar WHERE id = ?', [$id]);
    if (!$existing) { flash('Surat tidak ditemukan.', 'err'); redirect('surat_keluar.php'); }
    if (!empty($existing['data_json'])) $exData = json_decode($existing['data_json'], true) ?: null;
    unset($existing['data_json']);
}
$cfg = [
    'csrf' => csrf_token(), 'ajax' => url('admin/ajax_surat.php'), 'publicBase' => abs_url('surat.php'), 'listUrl' => url('admin/surat_keluar.php'), 'detailUrl' => url('admin/surat_keluar_detail.php'),
    'kota' => setting('kota', 'Majalengka'), 'instansi' => setting('nama_instansi'), 'singkat' => setting('nama_singkat'),
    'fmt' => setting('format_nomor', '{urut}/{kode}/{unit}/{romawi}/{tahun}'), 'unit' => setting('kode_unit', 'DAMKAR'),
    'klas' => array_column($klas, 'kode', 'id'), 'klasNama' => array_column($klas, 'nama', 'id'), 'tpl' => array_column($tpls, null, 'id'), 'today' => today(),
    'sifat' => sifat_list(), 'existing' => $existing, 'exData' => $exData, 'ttdDefault' => setting('ttd_default', 'Kepala'),
    'kopTeks' => kop_teks_html(), 'logoUrl' => logo_url(false), 'logoAbs' => logo_url(true), 'uploadBase' => url('uploads/'), 'uploadAbs' => abs_url('uploads/'),
];
$extra_head = '<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js" defer></script>';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="work">
<!-- ================= FORMULIR ================= -->
<div class="panel" id="fBuat">
  <p class="eyebrow">Penyusunan</p>
  <h1 class="disp"><?= $existing ? 'Ubah surat keluar' : 'Buat surat seperti di Word' ?></h1>
  <p class="lede">Pilih contoh naskah, sunting isinya, lalu simpan. Cetak, unduh Word, dan WhatsApp ada setelah surat jadi.</p>
  <div id="legacyNote" class="alert warn" style="display:none"><?= icon('alert', 20) ?>Surat ini dibuat dengan format lama. Isi ditampilkan apa adanya; bagian nomor, tujuan, dan tanda tangan ada di dalam isi.</div>

  <div class="f"><span class="lbl">Contoh naskah</span>
    <div class="fchips" id="naskah"><?php foreach ($tpls as $t): ?><button type="button" data-id="<?= $t['id'] ?>"><?= e($t['nama']) ?></button><?php endforeach; ?></div></div>

  <div class="f2">
    <div class="f"><label for="f_nomor">Nomor surat</label><input class="in" id="f_nomor" maxlength="120" placeholder="Kosongkan = otomatis" autocomplete="off"></div>
    <div class="f"><label for="tgl">Tanggal surat</label><input class="in" type="date" id="tgl" value="<?= e(today()) ?>"></div>
  </div>
  <div class="f"><label for="tujuan">Tujuan surat</label><textarea class="in" id="tujuan" rows="2" placeholder="Nama dan jabatan penerima (satu baris per bagian)"></textarea></div>
  <div class="f"><label for="perihal">Perihal</label><input class="in" id="perihal" maxlength="250"></div>
  <div class="f2">
    <div class="f"><label for="jenis">Jenis</label><select class="in" id="jenis"><?php foreach (jenis_list() as $j): ?><option><?= e($j) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="sifat">Sifat</label><select class="in" id="sifat"><?php foreach (sifat_list() as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="f2">
    <div class="f"><label for="klas">Klasifikasi</label><select class="in" id="klas"><?php foreach ($klas as $k): ?><option value="<?= $k['id'] ?>"><?= e($k['nama']) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="lampiran">Lampiran</label><input class="in" id="lampiran" maxlength="100" value="-" placeholder="mis. 1 (satu) berkas"></div>
  </div>
  <div class="f"><label for="ttd">Pejabat penandatangan</label>
    <select class="in" id="ttd"><?php foreach ($ttd as $k => $t): ?><option value="<?= $k ?>"><?= e($t['nama']) ?></option><?php endforeach; ?><option value="x">Isi manual…</option></select>
    <details id="ttdBox" style="margin-top:8px"><summary class="small muted" style="cursor:pointer">Ubah jabatan, pangkat, dan NIP</summary>
      <div class="f2" style="margin-top:10px"><div class="f"><label for="ttdNama">Nama</label><input class="in" id="ttdNama"></div><div class="f"><label for="ttdJab">Jabatan</label><input class="in" id="ttdJab"></div></div>
      <div class="f2"><div class="f"><label for="ttdPangkat">Pangkat / golongan</label><input class="in" id="ttdPangkat"></div><div class="f"><label for="ttdNip">NIP</label><input class="in" id="ttdNip"></div></div></details></div>

  <div class="f" id="logoCard"><span class="lbl">Logo di Kop Surat</span>
    <div class="logo-prev">
      <button class="logo-plus" type="button" id="logoAdd" aria-label="Tambah logo (unggah)" title="Klik (+) untuk unggah logo"><span>+</span></button>
      <img id="logoThumb" src="<?= e(logo_url()) ?>" alt="Logo kop saat ini" width="56" height="56">
      <div><b>Klik (+) untuk unggah logo</b>
        <div class="hint" style="margin:2px 0 6px">PNG/JPG, maksimal 2 MB. Berlaku untuk surat ini.</div>
        <button class="btn btn-line btn-sm" type="button" id="logoReset">Pakai logo bawaan</button>
        <input type="file" id="logoFile" accept=".png,.jpg,.jpeg,.webp" hidden></div></div>
    <div class="seg" id="logoPos" role="group" aria-label="Posisi logo"><button type="button" data-pos="kiri" class="on">Kiri</button><button type="button" data-pos="tengah">Tengah</button><button type="button" data-pos="kanan">Kanan</button><button type="button" data-pos="tanpa">Tanpa</button></div>
    <div style="margin-top:12px"><label for="logoSize" style="text-transform:none;letter-spacing:0;font-size:14px">Ukuran logo: <b id="logoSizeOut">76</b> px <span class="muted small">(40–160)</span></label><input type="range" id="logoSize" min="40" max="160" step="2" value="76"></div>
    <div class="f2" style="margin-top:12px">
      <div><label for="logoX" style="text-transform:none;letter-spacing:0;font-size:14px">Geser kiri–kanan: <b id="logoXOut">0</b> px</label><input type="range" id="logoX" min="-200" max="200" step="2" value="0" style="width:100%"></div>
      <div><label for="logoY" style="text-transform:none;letter-spacing:0;font-size:14px">Geser atas–bawah: <b id="logoYOut">0</b> px</label><input type="range" id="logoY" min="-60" max="120" step="2" value="0" style="width:100%"></div>
    </div>
    <div style="margin-top:8px"><button class="btn btn-line btn-sm" type="button" id="logoHome">Setel ulang posisi</button></div>
    <div class="hint"><b>Seret logo langsung di kertas pratinjau</b> untuk memindahkannya, atau pakai penggeser di atas. Logo tampil di pratinjau, hasil cetak, dan file Word (.doc); di Word, pergeseran ke kiri/atas (nilai negatif) tidak diterapkan.</div>
  </div>

  <div class="f"><span class="lbl">Isi surat — seperti di Word</span>
    <div class="wtb" id="tb" role="toolbar" aria-label="Pemformatan isi surat">
      <button class="tb" data-cmd="undo" title="Urungkan (Ctrl+Z)" type="button">&#8630;</button><button class="tb" data-cmd="redo" title="Ulangi (Ctrl+Y)" type="button">&#8631;</button><span class="sep"></span>
      <select id="ff" aria-label="Jenis huruf"><option value="">Huruf</option><?php foreach (['Times New Roman', 'Arial', 'Calibri', 'Cambria', 'Tahoma', 'Georgia'] as $ft): ?><option value="<?= e($ft) ?>" style="font-family:'<?= e($ft) ?>'"><?= e($ft) ?></option><?php endforeach; ?></select>
      <select id="fs" aria-label="Ukuran huruf"><option value="">Ukuran</option><?php foreach ([8, 9, 10, 11, 12, 13, 14, 16, 18, 20, 24] as $z): ?><option value="<?= $z ?>"><?= $z ?> pt</option><?php endforeach; ?></select><span class="sep"></span>
      <button class="tb" data-cmd="bold" title="Tebal (Ctrl+B)" type="button"><?= icon('bold', 18) ?></button>
      <button class="tb" data-cmd="italic" title="Miring (Ctrl+I)" type="button"><?= icon('italic', 18) ?></button>
      <button class="tb" data-cmd="underline" title="Garis bawah (Ctrl+U)" type="button"><?= icon('underline', 18) ?></button>
      <button class="tb" data-cmd="strikeThrough" title="Coret" type="button"><s>S</s></button>
      <label class="tb clr" title="Warna huruf"><span class="clr-a" id="fcolBar">A</span><input type="color" id="fcol" value="#c4321b" aria-label="Warna huruf"></label>
      <label class="tb clr" title="Sorot teks"><span class="clr-h" id="hcolBar">ab</span><input type="color" id="hcol" value="#fff176" aria-label="Warna sorot"></label><span class="sep"></span>
      <button class="tb" data-cmd="justifyLeft" title="Rata kiri" type="button"><?= icon('alignl', 18) ?></button>
      <button class="tb" data-cmd="justifyCenter" title="Rata tengah" type="button"><?= icon('alignc', 18) ?></button>
      <button class="tb" data-cmd="justifyRight" title="Rata kanan" type="button"><?= icon('alignr', 18) ?></button>
      <button class="tb" data-cmd="justifyFull" title="Rata kiri-kanan" type="button"><?= icon('alignj', 18) ?></button><span class="sep"></span>
      <button class="tb" data-cmd="insertUnorderedList" title="Daftar butir" type="button"><?= icon('listul', 18) ?></button>
      <button class="tb" data-cmd="insertOrderedList" title="Daftar nomor" type="button"><?= icon('listol', 18) ?></button>
      <button class="tb" data-cmd="outdent" title="Kurangi indentasi" type="button">&#8676;</button>
      <button class="tb" data-cmd="indent" title="Tambah indentasi" type="button">&#8677;</button>
      <select id="lh" aria-label="Jarak antarbaris"><option value="">Jarak</option><option value="1">1,0</option><option value="1.15">1,15</option><option value="1.5">1,5</option><option value="2">2,0</option></select><span class="sep"></span>
      <button class="tb" id="tbTable" title="Sisipkan tabel" type="button"><?= icon('table', 18) ?></button>
      <button class="tb" id="tbBreak" title="Sisipkan pemisah halaman" type="button">&#8628;</button>
      <button class="tb" data-cmd="removeFormat" title="Hapus format" type="button"><?= icon('x', 18) ?></button>
    </div>
    <div id="editor" contenteditable="true" spellcheck="true" aria-label="Isi surat" data-ph="Tulis isi surat di sini, atau pilih contoh naskah di atas."></div>
    <div class="hint"><button class="btn btn-line btn-sm" id="bTpl" type="button" style="margin-top:6px"><?= icon('layers', 16) ?> Simpan isi sebagai contoh naskah</button></div>
  </div>

  <details class="xl"><summary>Surat massal dari Excel (opsional)</summary>
    <div class="dropzone" id="drop" tabindex="0" role="button" aria-label="Pilih file Excel">
      <?= icon('excel', 30) ?><b>Impor dari Excel</b><span class="small muted">Tarik file .xlsx / .xls / .csv ke sini, atau klik untuk memilih. Setiap baris menjadi satu surat.</span>
      <input type="file" id="xl" accept=".xlsx,.xls,.csv" hidden>
    </div>
    <p style="margin:10px 0 0"><a class="btn btn-line btn-sm" href="export.php?type=template_penerima"><?= icon('download', 16) ?> Unduh template Excel</a></p>
    <div id="recBox" style="display:none;margin-top:14px">
      <div class="card-h" style="margin-bottom:8px"><b id="recCount"></b><button class="btn btn-line btn-sm" id="recClear" type="button">Hapus data</button></div>
      <div class="preview-table" id="recList"></div>
    </div>
    <details id="manualBox" open style="margin-top:14px"><summary style="cursor:pointer;font-weight:500">Isi manual (satu penerima)</summary>
      <div style="margin-top:12px">
        <div class="f"><label for="m_nama">Nama penerima</label><input class="in" id="m_nama"></div>
        <div class="f2"><div class="f"><label for="m_jabatan">Jabatan</label><input class="in" id="m_jabatan"></div><div class="f"><label for="m_instansi">Instansi</label><input class="in" id="m_instansi"></div></div>
        <div class="f"><label for="m_alamat">Alamat</label><input class="in" id="m_alamat"></div>
        <div class="f"><label for="m_no_wa">No. WhatsApp</label><input class="in" id="m_no_wa" inputmode="tel" placeholder="08xxxxxxxxxx"></div>
        <div class="f"><label for="m_acara">Acara / kegiatan</label><input class="in" id="m_acara"></div>
        <div class="f2"><div class="f"><label for="m_hari_tanggal">Hari/tanggal</label><input class="in" id="m_hari_tanggal"></div><div class="f"><label for="m_waktu">Waktu</label><input class="in" id="m_waktu"></div></div>
        <div class="f"><label for="m_tempat">Tempat</label><input class="in" id="m_tempat"></div>
      </div>
    </details>
    <p class="small muted" style="margin:14px 0 0">Klik kolom untuk menyisipkannya di posisi kursor pada isi surat. Isinya diganti otomatis dari data penerima.</p>
    <div class="fields" id="chips"></div>
  </details>

  <div class="f" style="max-width:240px"><label for="statusSel">Status simpan</label><select class="in" id="statusSel"><option value="draft">Draft</option><option value="final">Tercatat</option></select></div>
  <div class="fbtns"><button class="btn btn-red" id="bTeruskan" type="button">Simpan dan teruskan</button><button class="btn btn-line" id="bDraf" type="button">Simpan draf</button></div>
</div>

<!-- ================= PRATINJAU ================= -->
<div class="pvcol">
  <p class="pvcap">Lembar ini yang nanti dicetak. Nomor resmi diberikan saat disimpan. <span id="status" class="muted"></span></p>
  <div class="pvbar">
    <button class="btn btn-navy btn-sm" id="bPrint" type="button"><?= icon('printer', 16) ?> Cetak</button>
    <button class="btn btn-line btn-sm" id="bWord" type="button"><?= icon('word', 16) ?> Unduh Word (.doc)</button>
    <button class="btn btn-wa btn-sm" id="bWa" type="button"><?= icon('wa', 16) ?> Bagikan WhatsApp</button>
    <span class="sp"></span>
    <div class="seg" id="scopeSeg" style="display:none" role="group" aria-label="Cakupan"><button type="button" id="sOne" class="on">Surat ini</button><button type="button" id="sAll">Semua</button></div>
    <label class="sr-only" for="pvZoom">Perbesar</label><select class="in" id="pvZoom" style="width:auto"><option value="fit">Pas lebar</option><option value="0.8">80%</option><option value="1">100%</option><option value="1.2">120%</option></select>
  </div>
  <div class="recnav" id="recNav" style="display:none"><button type="button" id="rPrev" aria-label="Sebelumnya">&lsaquo;</button><span id="recLabel"></span><button type="button" id="rNext" aria-label="Berikutnya">&rsaquo;</button></div>
  <div class="pvstage" id="pvStage"><div class="pvpaper" id="pvPaper">
    <div id="kop"><?= kop_surat_html(false, $existing) ?></div>
    <div id="letter"></div>
    <div class="pvnote" id="pvNote"></div>
  </div></div>
  <div class="pvstat"><span id="stInfo"></span><span>Garis putus-putus pada kertas = batas halaman</span><span>Ctrl+S simpan draf · Ctrl+P cetak</span></div>
</div>
</div>

<!-- Modal WhatsApp -->
<div class="modal" id="waModal" role="dialog" aria-modal="true" aria-labelledby="waT"><div class="box" style="width:min(620px,100%)">
  <h3 id="waT">Bagikan lewat WhatsApp</h3>
  <p class="muted small">Isi nomor tujuan lalu tekan kirim. WhatsApp terbuka otomatis dengan pesan dan tautan surat siap kirim.</p>
  <div id="waBody"></div>
  <div class="acts" style="margin-top:14px"><button class="btn btn-line" id="waX" type="button">Tutup</button></div>
</div></div>

<script>window.SURAT = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
window.SURAT.ttdList = <?= json_encode($ttd, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php $extra_foot = '<script src="' . e(url('assets/js/ws.js')) . '?v=3"></script><script src="' . e(url('assets/js/buat.js')) . '?v=3"></script>';
require __DIR__ . '/../includes/admin_footer.php'; ?>
