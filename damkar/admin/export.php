<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login();
require_once __DIR__ . '/../includes/xlsx.php';
$type = get('type'); $y = get('y', date('Y'));
if (!preg_match('/^\d{4}$/', $y)) $y = date('Y');
$m = get('m', 'all'); if ($m !== 'all' && (!ctype_digit((string) $m) || (int) $m < 1 || (int) $m > 12)) $m = 'all';
$periodSuffix = $m === 'all' ? $y : $y . '_' . str_pad((string) $m, 2, '0', STR_PAD_LEFT);
$nm = setting('nama_singkat');
switch ($type) {
  case 'surat_masuk':
    $w = 'SUBSTR(m.tgl_terima,1,4) = ?'; $p = [$y];
    if ($m !== 'all') { $w .= ' AND SUBSTR(m.tgl_terima,6,2) = ?'; $p[] = str_pad((string) $m, 2, '0', STR_PAD_LEFT); }
    if (get('status') !== '') { $w .= ' AND m.status = ?'; $p[] = get('status'); }
    $data = rows("SELECT m.*, k.kode AS kk FROM surat_masuk m LEFT JOIN klasifikasi k ON k.id = m.klasifikasi_id WHERE $w ORDER BY m.tgl_terima, m.id", $p);
    $out = []; $i = 0;
    foreach ($data as $r) $out[] = [++$i, $r['no_agenda'], $r['no_surat'], tgl_indo($r['tgl_surat']), tgl_indo($r['tgl_terima']), $r['pengirim'], $r['perihal'], $r['jenis'] ?? 'Lainnya', ucfirst($r['sifat']), $r['kk'], $r['lampiran'], $r['tujuan'], status_surat_list()[$r['status']] ?? $r['status'], $r['arsip'] ? ($r['lokasi_arsip'] ?: 'Diarsipkan') : '-'];
    SimpleXlsx::download("Buku_Agenda_Surat_Masuk_$periodSuffix", ['No', 'No. Agenda', 'No. Surat', 'Tgl Surat', 'Tgl Diterima', 'Pengirim', 'Perihal', 'Jenis Surat', 'Sifat', 'Kode Klasifikasi', 'Lampiran', 'Tujuan', 'Status', 'Arsip'], $out, 'Surat Masuk', "Buku Agenda Surat Masuk $nm - Periode $periodSuffix", [5, 16, 24, 16, 16, 30, 44, 20, 10, 12, 14, 18, 16, 20]);
  case 'surat_keluar':
    $w = 'SUBSTR(s.tgl_surat,1,4) = ?'; $p = [$y];
    if ($m !== 'all') { $w .= ' AND SUBSTR(s.tgl_surat,6,2) = ?'; $p[] = str_pad((string) $m, 2, '0', STR_PAD_LEFT); }
    $data = rows("SELECT s.*, k.kode AS kk FROM surat_keluar s LEFT JOIN klasifikasi k ON k.id = s.klasifikasi_id WHERE $w ORDER BY s.tgl_surat, s.id", $p);
    $out = []; $i = 0;
    foreach ($data as $r) $out[] = [++$i, $r['no_surat'], tgl_indo($r['tgl_surat']), $r['tujuan'], $r['perihal'], ucfirst($r['sifat']), $r['kk'], $r['lampiran'], $r['penandatangan'], $r['no_wa'], $r['arsip'] ? ($r['lokasi_arsip'] ?: 'Diarsipkan') : '-'];
    SimpleXlsx::download("Buku_Agenda_Surat_Keluar_$periodSuffix", ['No', 'No. Surat', 'Tanggal', 'Tujuan', 'Perihal', 'Sifat', 'Kode Klasifikasi', 'Lampiran', 'Penandatangan', 'No. WA Tujuan', 'Arsip'], $out, 'Surat Keluar', "Buku Agenda Surat Keluar $nm - Periode $periodSuffix", [5, 28, 16, 32, 44, 10, 12, 14, 28, 16, 20]);
  case 'agenda':
    $data = agenda_gabungan(get('q'), in_array(get('arah'), ['masuk', 'keluar'], true) ? get('arah') : '', get('status'), get('jenis'));
    $out = []; $i = 0;
    foreach ($data as $r) $out[] = [++$i, $r['agenda'], $r['arah'] === 'masuk' ? 'Masuk' : 'Keluar', tgl_indo($r['tgl']), $r['nomor'], $r['pihak'], $r['perihal'], $r['jenis'], $r['sl']];
    SimpleXlsx::download('Buku_Agenda_Surat', ['No', 'Agenda', 'Arah', 'Tanggal', 'Nomor', 'Asal / Tujuan', 'Perihal', 'Jenis', 'Status'], $out, 'Buku Agenda', "Buku Agenda Surat $nm", [5, 18, 10, 18, 28, 34, 46, 16, 14]);
  case 'rekap':
    $bm = bulanan('surat_masuk', 'tgl_terima', $y); $bk = bulanan('surat_keluar', 'tgl_surat', $y);
    $out = []; $tm = $tk = 0;
    for ($monthNo = 1; $monthNo <= 12; $monthNo++) {
      if ($m !== 'all' && $monthNo !== (int) $m) continue;
      $out[] = [BULAN[$monthNo], $bm[$monthNo], $bk[$monthNo], $bm[$monthNo] + $bk[$monthNo]]; $tm += $bm[$monthNo]; $tk += $bk[$monthNo];
    }
    $out[] = ['JUMLAH', $tm, $tk, $tm + $tk];
    SimpleXlsx::download("Rekap_Surat_$periodSuffix", ['Bulan', 'Surat Masuk', 'Surat Keluar', 'Total'], $out, 'Rekap', "Rekapitulasi Surat $nm - Periode $periodSuffix", [18, 16, 16, 12]);
  case 'personel':
    require_role('admin', 'operator');
    $out = []; $i = 0;
    foreach (rows('SELECT * FROM personel ORDER BY urut, id') as $r) $out[] = [++$i, $r['nip'], $r['nama'], $r['jabatan'], $r['pangkat'], trim($r['tempat_lahir'] . ', ' . tgl_indo($r['tgl_lahir']), ', '), $r['jk'] === 'L' ? 'Laki-laki' : ($r['jk'] === 'P' ? 'Perempuan' : ''), $r['agama'], $r['pendidikan'], tgl_indo($r['tmt']), $r['sertifikasi'], $r['telepon']];
    SimpleXlsx::download('Biodata_Personel', ['No', 'NIP', 'Nama', 'Jabatan', 'Pangkat/Gol', 'Tempat, Tgl Lahir', 'JK', 'Agama', 'Pendidikan', 'TMT', 'Sertifikasi', 'Telepon'], $out, 'Personel', "Biodata Personel $nm", [5, 22, 32, 34, 22, 26, 12, 10, 24, 16, 34, 16]);
  case 'laporan':
    require_role('admin', 'operator');
    $out = []; $i = 0;
    foreach (rows('SELECT * FROM laporan ORDER BY created_at DESC') as $r) $out[] = [++$i, $r['tiket'], tgl_indo($r['created_at']), $r['jenis'], $r['nama'], $r['telepon'], $r['kecamatan'], $r['lokasi'], $r['deskripsi'], ucfirst($r['status'])];
    SimpleXlsx::download('Laporan_Warga', ['No', 'Tiket', 'Tanggal', 'Jenis', 'Nama', 'Telepon', 'Kecamatan', 'Lokasi', 'Isi Laporan', 'Status'], $out, 'Laporan', "Laporan dan Pesan Warga $nm", [5, 20, 16, 24, 22, 16, 16, 30, 50, 12]);
  case 'template_penerima':
    SimpleXlsx::download('Template_Data_Penerima_Surat', ['nama', 'jabatan', 'instansi', 'alamat', 'no_wa', 'hari_tanggal', 'waktu', 'tempat', 'acara'], [
      ['H. Ahmad Fauzi, S.Pd.', 'Kepala Sekolah', 'SMA Negeri 1 Majalengka', 'Jl. Raya Majalengka No. 10', '081234567890', 'Senin, 16 November 2026', '08.00 WIB s.d. selesai', 'Aula SMA Negeri 1 Majalengka', 'Penyuluhan dan Simulasi Kebakaran'],
      ['Ir. Rina Kartika', 'Manajer Umum', 'PT Maju Jaya Industri', 'Kawasan Industri Jatiwangi', '081298765432', 'Selasa, 17 November 2026', '09.00 WIB s.d. selesai', 'Halaman Pabrik PT Maju Jaya', 'Pelatihan Tanggap Darurat Kebakaran'],
      ['Drs. Yayan Sopian', 'Camat', 'Kecamatan Jatiwangi', 'Kantor Kecamatan Jatiwangi', '085611112222', 'Rabu, 18 November 2026', '13.00 WIB s.d. selesai', 'Aula Kecamatan Jatiwangi', 'Rapat Koordinasi Kesiapsiagaan'],
    ], 'Data Penerima', null, [26, 22, 30, 32, 16, 26, 24, 32, 38]);
  default: http_response_code(404); die('Jenis ekspor tidak dikenal.');
}
