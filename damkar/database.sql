CREATE DATABASE IF NOT EXISTS damkar_majalengka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE damkar_majalengka;

-- =====================================================================
--  DAMKAR MAJALENGKA - Sistem Informasi & Persuratan
--  Skema database MySQL / MariaDB (utf8mb4)
-- =====================================================================

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'operator',
  jabatan VARCHAR(100) NULL,
  aktif TINYINT NOT NULL DEFAULT 1,
  menunggu TINYINT NOT NULL DEFAULT 0,
  nik_hash VARCHAR(64) NULL,
  nik_mask VARCHAR(20) NULL,
  tempat_lahir VARCHAR(80) NULL,
  tgl_lahir DATE NULL,
  jk VARCHAR(12) NULL,
  alamat VARCHAR(255) NULL,
  telp VARCHAR(30) NULL,
  gagal INT NOT NULL DEFAULT 0,
  terkunci_sampai INT NOT NULL DEFAULT 0,
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
  k VARCHAR(60) NOT NULL PRIMARY KEY,
  v TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE klasifikasi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL,
  nama VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE surat_masuk (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  urut INT NOT NULL DEFAULT 0,
  no_agenda VARCHAR(50) NOT NULL,
  no_surat VARCHAR(120) NULL,
  tgl_surat DATE NULL,
  tgl_terima DATE NOT NULL,
  pengirim VARCHAR(200) NOT NULL,
  perihal VARCHAR(255) NOT NULL,
  sifat VARCHAR(20) NOT NULL DEFAULT 'biasa',
  klasifikasi_id INT NULL,
  lampiran VARCHAR(100) NULL,
  ringkasan TEXT NULL,
  file VARCHAR(255) NULL,
  tujuan VARCHAR(150) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'baru',
  sumber VARCHAR(20) NOT NULL DEFAULT 'manual',
  tracking VARCHAR(20) NULL,
  kontak VARCHAR(120) NULL,
  arsip TINYINT NOT NULL DEFAULT 0,
  lokasi_arsip VARCHAR(120) NULL,
  tgl_arsip DATE NULL,
  jenis VARCHAR(40) NOT NULL DEFAULT 'Lainnya',
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_sm_tgl ON surat_masuk (tgl_terima);
CREATE INDEX idx_sm_status ON surat_masuk (status);
CREATE INDEX idx_sm_tracking ON surat_masuk (tracking);

CREATE TABLE disposisi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  surat_id INT UNSIGNED NOT NULL,
  dari VARCHAR(120) NULL,
  kepada VARCHAR(150) NOT NULL,
  instruksi TEXT NOT NULL,
  batas_waktu DATE NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
  catatan TEXT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_disp_surat ON disposisi (surat_id);

CREATE TABLE template_surat (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  kategori VARCHAR(60) NULL,
  perihal VARCHAR(255) NULL,
  isi LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE surat_keluar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  urut INT NOT NULL DEFAULT 0,
  no_surat VARCHAR(120) NOT NULL,
  tgl_surat DATE NOT NULL,
  tujuan VARCHAR(255) NOT NULL,
  perihal VARCHAR(255) NOT NULL,
  sifat VARCHAR(20) NOT NULL DEFAULT 'biasa',
  lampiran VARCHAR(100) NULL,
  klasifikasi_id INT NULL,
  isi LONGTEXT NOT NULL,
  no_wa VARCHAR(30) NULL,
  token VARCHAR(40) NOT NULL UNIQUE,
  status VARCHAR(20) NOT NULL DEFAULT 'final',
  penandatangan VARCHAR(150) NULL,
  file VARCHAR(255) NULL,
  batch VARCHAR(30) NULL,
  arsip TINYINT NOT NULL DEFAULT 0,
  lokasi_arsip VARCHAR(120) NULL,
  tgl_arsip DATE NULL,
  dibagikan TINYINT NOT NULL DEFAULT 0,
  logo_posisi VARCHAR(10) NOT NULL DEFAULT 'kiri',
  logo_x INT NOT NULL DEFAULT 0,
  logo_y INT NOT NULL DEFAULT 0,
  logo_ukuran INT NOT NULL DEFAULT 76,
  logo_file VARCHAR(255) NULL,
  jenis VARCHAR(40) NOT NULL DEFAULT 'Lainnya',
  data_json LONGTEXT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_sk_tgl ON surat_keluar (tgl_surat);

CREATE TABLE personel (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nip VARCHAR(30) NULL,
  nama VARCHAR(120) NOT NULL,
  jabatan VARCHAR(150) NOT NULL,
  kategori VARCHAR(20) NOT NULL DEFAULT 'regu',
  pangkat VARCHAR(80) NULL,
  tempat_lahir VARCHAR(80) NULL,
  tgl_lahir DATE NULL,
  jk VARCHAR(1) NULL,
  agama VARCHAR(30) NULL,
  pendidikan VARCHAR(100) NULL,
  alamat VARCHAR(255) NULL,
  telepon VARCHAR(30) NULL,
  email VARCHAR(100) NULL,
  tmt DATE NULL,
  sertifikasi VARCHAR(255) NULL,
  bio TEXT NULL,
  foto VARCHAR(255) NULL,
  urut INT NOT NULL DEFAULT 99,
  tampil TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE berita (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  kategori VARCHAR(50) NOT NULL DEFAULT 'Kegiatan',
  ringkasan VARCHAR(400) NULL,
  isi LONGTEXT NOT NULL,
  gambar VARCHAR(255) NULL,
  status VARCHAR(15) NOT NULL DEFAULT 'terbit',
  views INT NOT NULL DEFAULT 0,
  penulis VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE galeri (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  kategori VARCHAR(50) NOT NULL DEFAULT 'Kegiatan',
  deskripsi VARCHAR(300) NULL,
  gambar VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pos_damkar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  alamat VARCHAR(255) NULL,
  kecamatan VARCHAR(80) NULL,
  telepon VARCHAR(30) NULL,
  jam VARCHAR(50) NOT NULL DEFAULT '24 Jam',
  urut INT NOT NULL DEFAULT 99
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE laporan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tiket VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  telepon VARCHAR(30) NOT NULL,
  jenis VARCHAR(50) NOT NULL,
  lokasi VARCHAR(255) NULL,
  kecamatan VARCHAR(80) NULL,
  deskripsi TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'baru',
  tanggapan TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_aktivitas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  nama VARCHAR(100) NULL,
  aksi VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== DATA AWAL (CONTOH) =====================

INSERT INTO users (nama, username, password, role, jabatan) VALUES
('Administrator Sistem', 'admin', '$2y$10$cBpjAkkSh03E0DxUdTJANuyWpKI0aR9ZOvtb7JliKUkV4zn2unCS2', 'admin', 'Admin Persuratan'),
('Operator Persuratan', 'operator', '$2y$10$ADeat61Tg3oQgQrZoBjNTui.dXxt5Ci3WhmwY0q6L3l1lFCBQxfLO', 'operator', 'Staf Sekretariat'),
('Pimpinan Damkar', 'pimpinan', '$2y$10$PFs1qykW7s79GsikfxzG1.oXhE8AoF.AKplUPn7Pxy5cOE6/CPxO6', 'pimpinan', 'Kepala');

INSERT INTO settings (k, v) VALUES
('nama_instansi', 'Satuan Polisi Pamong Praja dan Pemadam Kebakaran'),
('nama_singkat', 'Damkar Majalengka'),
('pemda', 'PEMERINTAH KABUPATEN MAJALENGKA'),
('kota', 'Majalengka'),
('alamat', 'Jl. Alamat Kantor No. 1, Majalengka, Jawa Barat 45411'),
('telepon', '(0233) 000000'),
('darurat', '113'),
('darurat_2', '112'),
('wa', '6281200000000'),
('email', 'damkar@majalengkakab.go.id'),
('website', ''),
('instagram', 'damkarmajalengka'),
('jam_operasional', 'Siaga 24 jam, setiap hari'),
('kode_unit', 'DAMKAR'),
('format_nomor', '{urut}/{kode}/{unit}/{romawi}/{tahun}'),
('stat_personel', '120'),
('stat_pos', '6'),
('stat_armada', '18'),
('stat_respon', '8'),
('visi', 'Terwujudnya Kabupaten Majalengka yang aman, tertib, dan tangguh terhadap bencana kebakaran melalui pelayanan yang cepat, tepat, dan profesional.'),
('misi', 'Meningkatkan kesiapsiagaan personel dan sarana prasarana pemadaman serta penyelamatan.
Memperkuat pencegahan kebakaran melalui edukasi, inspeksi, dan pembinaan masyarakat.
Mempercepat waktu tanggap darurat di seluruh wilayah kecamatan.
Membangun tata kelola layanan dan administrasi yang tertib, transparan, dan akuntabel.
Menjalin kemitraan dengan relawan, perusahaan, dan instansi terkait.'),
('sejarah', 'Layanan pemadam kebakaran di Kabupaten Majalengka tumbuh seiring berkembangnya kawasan permukiman, pasar, industri, dan pariwisata. Dari satu unit mobil pemadam dan sedikit personel, layanan ini berkembang menjadi satuan yang melayani pemadaman kebakaran, penyelamatan, evakuasi, dan edukasi keselamatan bagi warga.

Hingga kini Damkar Majalengka siaga 24 jam. Pos-pos pemadam tersebar di wilayah utama agar bantuan sampai lebih cepat ke lokasi kejadian.

(Teks ini contoh. Ganti dengan sejarah resmi di menu Admin > Pengaturan.)'),
('tugas', 'Menyelenggarakan urusan pemerintahan bidang pencegahan, pemadaman, dan penanggulangan kebakaran serta penyelamatan.
Melakukan pemadaman kebakaran dan evakuasi korban.
Melakukan pemeriksaan dan pembinaan sarana proteksi kebakaran.
Memberikan penyuluhan dan simulasi kepada masyarakat, sekolah, dan perusahaan.
Menyelenggarakan administrasi dan persuratan satuan.'),
('dasar_hukum', 'Peraturan Bupati Majalengka tentang Tugas, Fungsi, dan Tata Kerja Satpol PP dan Damkar (isi nomor dan tahun resmi di Pengaturan)'),
('maps_query', 'Pemadam Kebakaran Majalengka'),
('ttd_default', 'Kepala');

INSERT INTO klasifikasi (kode, nama) VALUES
('000', 'Umum'),
('005', 'Undangan dan Kerumahtanggaan'),
('100', 'Pemerintahan'),
('300', 'Keamanan dan Ketertiban'),
('360', 'Pencegahan dan Penanggulangan Kebakaran'),
('400', 'Kesejahteraan Rakyat'),
('500', 'Perekonomian'),
('800', 'Kepegawaian'),
('900', 'Keuangan');

-- Contoh naskah (Surat tugas, Undangan, dst.) dibuat otomatis oleh aplikasi saat pertama kali dibuka.

INSERT INTO personel (nip, nama, jabatan, kategori, pangkat, tempat_lahir, tgl_lahir, jk, agama, pendidikan, tmt, sertifikasi, bio, urut) VALUES
('196801151993031004', 'Drs. H. Rachmat Hidayat, M.Si.', 'Kepala Satuan', 'pimpinan', 'Pembina Tk. I (IV/b)', 'Majalengka', '1968-01-15', 'L', 'Islam', 'S2 Administrasi Publik', '1993-03-01', 'Diklat Kepemimpinan Tingkat II', 'Memimpin satuan dengan latar belakang pemerintahan dan manajemen kebencanaan. Fokus pada penguatan pos wilayah dan kecepatan tanggap darurat.', 1),
('197304122000031002', 'Dedi Supriadi, S.Sos.', 'Sekretaris', 'pimpinan', 'Penata Tk. I (III/d)', 'Cirebon', '1973-04-12', 'L', 'Islam', 'S1 Ilmu Sosial', '2000-03-01', 'Diklat Kepemimpinan Tingkat III', 'Mengelola administrasi, kepegawaian, keuangan, dan persuratan satuan.', 2),
('197709202003122005', 'Siti Nurhaliza, S.T.', 'Kepala Bidang Pencegahan & Kesiapsiagaan', 'struktural', 'Penata (III/c)', 'Bandung', '1977-09-20', 'P', 'Islam', 'S1 Teknik Sipil', '2003-12-01', 'Fire Safety Inspector', 'Bertanggung jawab atas inspeksi bangunan, penyuluhan, dan pembinaan proteksi kebakaran.', 3),
('197411052001121003', 'Asep Kurnia, S.H.', 'Kepala Bidang Pemadaman & Penyelamatan', 'struktural', 'Penata Tk. I (III/d)', 'Majalengka', '1974-11-05', 'L', 'Islam', 'S1 Hukum', '2001-12-01', 'Instruktur Pemadam Kebakaran; Rescue Technician', 'Memimpin operasi pemadaman dan penyelamatan serta pengendalian regu jaga.', 4),
('198206142008011005', 'Budi Santoso, A.Md.', 'Komandan Regu A', 'regu', 'Pengatur Tk. I (II/d)', 'Kuningan', '1982-06-14', 'L', 'Islam', 'D3 Teknik Mesin', '2008-01-01', 'Damkar Tingkat I; Basic Life Support', 'Berpengalaman dalam operasi pemadaman bangunan dan kebakaran lahan.', 5),
('198510232010012009', 'Rina Marlina, S.KM.', 'Komandan Regu B', 'regu', 'Penata Muda (III/a)', 'Sumedang', '1985-10-23', 'P', 'Islam', 'S1 Kesehatan Masyarakat', '2010-01-01', 'Damkar Tingkat I; Emergency First Responder', 'Menangani evakuasi medis dasar dan koordinasi dengan layanan kesehatan.', 6),
('198803172012011004', 'Yoga Pratama', 'Komandan Regu C', 'regu', 'Pengatur (II/c)', 'Majalengka', '1988-03-17', 'L', 'Islam', 'SMA / Sederajat', '2012-01-01', 'Damkar Tingkat I; Swift Water Rescue', 'Spesialis penyelamatan di air dan penanganan hewan berbahaya.', 7),
('199002282015032002', 'Dewi Anggraini, A.Md.', 'Pengelola Persuratan & Arsip', 'struktural', 'Pengatur Tk. I (II/d)', 'Indramayu', '1990-02-28', 'P', 'Islam', 'D3 Kearsipan', '2015-03-01', 'Diklat Kearsipan Dinamis', 'Mengelola surat masuk, surat keluar, disposisi, dan arsip digital satuan.', 8);

INSERT INTO pos_damkar (nama, alamat, kecamatan, telepon, jam, urut) VALUES
('Pos Induk Majalengka', 'Jl. Alamat Kantor No. 1', 'Majalengka', '(0233) 000001', '24 Jam', 1),
('Pos Jatiwangi', 'Kawasan Jatiwangi', 'Jatiwangi', '(0233) 000002', '24 Jam', 2),
('Pos Kadipaten', 'Kawasan Kadipaten', 'Kadipaten', '(0233) 000003', '24 Jam', 3),
('Pos Rajagaluh', 'Kawasan Rajagaluh', 'Rajagaluh', '(0233) 000004', '24 Jam', 4),
('Pos Kertajati', 'Sekitar Bandara Kertajati', 'Kertajati', '(0233) 000005', '24 Jam', 5),
('Pos Talaga', 'Kawasan Talaga', 'Talaga', '(0233) 000006', '24 Jam', 6);

INSERT INTO berita (judul, slug, kategori, ringkasan, isi, penulis, created_at, views) VALUES
('Simulasi Evakuasi Kebakaran di Sekolah Dasar Meningkatkan Kesiapan Siswa', 'simulasi-evakuasi-kebakaran-di-sekolah-dasar-meningkatkan-kesiapan-siswa', 'Edukasi', 'Damkar Majalengka menggelar simulasi evakuasi dan pengenalan alat pemadam api ringan bagi siswa dan guru.', '<p>Damkar Majalengka menggelar simulasi evakuasi kebakaran bagi siswa dan guru. Peserta dikenalkan jalur evakuasi, titik kumpul, dan cara memakai alat pemadam api ringan (APAR).</p><p>Kegiatan ini bagian dari program rutin pencegahan kebakaran. Sekolah yang ingin mengajukan simulasi dapat mengirim surat permohonan secara online lewat menu <b>Kirim Surat</b>.</p>', 'Humas Damkar', '2026-10-21 09:00:00', 694),
('Tips: Lima Langkah Mencegah Korsleting Listrik di Rumah', 'tips-lima-langkah-mencegah-korsleting-listrik-di-rumah', 'Tips', 'Korsleting adalah salah satu penyebab kebakaran permukiman. Berikut langkah sederhana yang bisa dilakukan setiap keluarga.', '<p>Cabut perangkat listrik saat tidak dipakai, jangan menumpuk colokan pada satu terminal, ganti kabel yang terkelupas, gunakan perangkat berstandar SNI, dan periksa instalasi listrik secara berkala oleh teknisi.</p><p>Jika tercium bau terbakar dari stopkontak, matikan MCB utama dan hubungi <b>113</b>.</p>', 'Humas Damkar', '2026-10-10 08:30:00', 154),
('Apel Siaga Musim Kemarau: Personel dan Armada Dicek Menyeluruh', 'apel-siaga-musim-kemarau-personel-dan-armada-dicek-menyeluruh', 'Kegiatan', 'Menghadapi musim kemarau, seluruh armada, selang, dan peralatan penyelamatan diperiksa kesiapannya.', '<p>Apel siaga dipimpin langsung oleh pimpinan satuan. Seluruh regu jaga memeriksa kondisi mobil pemadam, pompa, selang, dan perlengkapan pelindung diri.</p><p>Kebakaran lahan meningkat pada musim kemarau. Warga diminta tidak membakar sampah sembarangan.</p>', 'Humas Damkar', '2026-09-15 07:45:00', 65),
('Damkar Majalengka Evakuasi Sarang Tawon yang Mengancam Permukiman', 'damkar-majalengka-evakuasi-sarang-tawon-yang-mengancam-permukiman', 'Kegiatan', 'Layanan evakuasi hewan berbahaya dapat diminta warga tanpa biaya.', '<p>Regu evakuasi menangani laporan sarang tawon vespa di atap rumah warga. Warga diimbau tidak menyentuh atau membakar sarang sendiri, karena berbahaya.</p>', 'Humas Damkar', '2026-08-28 14:10:00', 799),
('Pelatihan Relawan Kebakaran Tingkat Desa Dibuka untuk Umum', 'pelatihan-relawan-kebakaran-tingkat-desa-dibuka-untuk-umum', 'Pengumuman', 'Pendaftaran relawan kebakaran (Redkar) terbuka bagi warga yang ingin berkontribusi.', '<p>Pelatihan mencakup teknik dasar pemadaman, penggunaan APAR dan hidran, serta pertolongan pertama. Pendaftaran dilakukan melalui surat permohonan online atau datang langsung ke kantor.</p>', 'Humas Damkar', '2026-08-05 10:00:00', 321);

INSERT INTO galeri (judul, kategori, deskripsi) VALUES
('Apel Siaga Pagi', 'Kegiatan', 'Dokumentasi apel siaga pagi'),
('Simulasi di Sekolah', 'Edukasi', 'Dokumentasi simulasi di sekolah'),
('Latihan Penyelamatan', 'Pelatihan', 'Dokumentasi latihan penyelamatan'),
('Pemeriksaan Armada', 'Kegiatan', 'Dokumentasi pemeriksaan armada'),
('Pemadaman Kebakaran Lahan', 'Operasi', 'Dokumentasi pemadaman kebakaran lahan'),
('Kunjungan Pelajar', 'Edukasi', 'Dokumentasi kunjungan pelajar');

INSERT INTO surat_masuk (urut, no_agenda, no_surat, tgl_surat, tgl_terima, pengirim, perihal, sifat, klasifikasi_id, lampiran, ringkasan, tujuan, status, sumber, tracking, kontak, arsip, lokasi_arsip, tgl_arsip, created_by) VALUES
(1, '0001/AGD/2026', '757/TU/2026', '2026-01-06', '2026-01-06', 'Sekretariat Daerah Kab. Majalengka', 'Permohonan rekomendasi keselamatan kebakaran', 'biasa', 1, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'selesai', 'manual', NULL, NULL, 1, 'Rak A / Box 10', '2026-01-06', 1),
(2, '0002/AGD/2026', '687/PP/2026', '2026-01-14', '2026-01-16', 'SMA Negeri 1 Majalengka', 'Pemberitahuan kegiatan keramaian', 'biasa', 1, '1 map', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'baru', 'online', 'SM-575435', 'kontak@example.com', 0, NULL, NULL, 1),
(3, '0003/AGD/2026', '389/SEK/2026', '2026-01-17', '2026-01-18', 'Kodim 0617/Majalengka', 'Permohonan narasumber pelatihan relawan', 'rahasia', 2, '-', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'disposisi', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(4, '0004/AGD/2026', '483/TU/2026', '2026-01-17', '2026-01-19', 'Sekretariat Daerah Kab. Majalengka', 'Permintaan data kejadian kebakaran', 'rahasia', 2, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(5, '0005/AGD/2026', '851/UM/2026', '2026-02-14', '2026-02-16', 'Hotel Grand Majalengka', 'Permohonan narasumber pelatihan relawan', 'biasa', 2, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'baru', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(6, '0006/AGD/2026', '479/PP/2026', '2026-02-17', '2026-02-19', 'PT Maju Jaya Industri', 'Pemberitahuan kegiatan keramaian', 'rahasia', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Kepala', 'selesai', 'online', 'SM-711878', 'kontak@example.com', 1, 'Rak A / Box 7', '2026-02-19', 1),
(7, '0007/AGD/2026', '515/UM/2026', '2026-02-19', '2026-02-19', 'Bank Daerah Cabang Majalengka', 'Undangan rapat koordinasi kesiapsiagaan bencana', 'biasa', 5, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Kepala', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(8, '0008/AGD/2026', '551/SEK/2026', '2026-02-21', '2026-02-21', 'Kodim 0617/Majalengka', 'Pengajuan kunjungan edukasi pelajar', 'biasa', 4, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'selesai', 'manual', NULL, NULL, 1, 'Rak A / Box 2', '2026-02-21', 1),
(9, '0009/AGD/2026', '013/SEK/2026', '2026-02-23', '2026-02-24', 'RSUD Cideres', 'Undangan rapat koordinasi kesiapsiagaan bencana', 'segera', 4, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(10, '0010/AGD/2026', '807/UM/2026', '2026-02-22', '2026-02-24', 'Pasar Induk Cigasong', 'Permohonan penyuluhan dan simulasi kebakaran', 'biasa', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'diproses', 'online', 'SM-351083', 'kontak@example.com', 0, NULL, NULL, 1),
(11, '0011/AGD/2026', '759/TU/2026', '2026-03-15', '2026-03-15', 'Yayasan Pendidikan Al-Hikmah', 'Permohonan peminjaman unit mobil pemadam siaga acara', 'biasa', 1, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Kepala', 'selesai', 'online', 'SM-676510', 'kontak@example.com', 0, NULL, NULL, 1),
(12, '0012/AGD/2026', '226/PP/2026', '2026-03-21', '2026-03-23', 'Hotel Grand Majalengka', 'Permintaan data kejadian kebakaran', 'segera', 4, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Kepala', 'selesai', 'online', 'SM-642717', 'kontak@example.com', 0, NULL, NULL, 1),
(13, '0013/AGD/2026', '075/SEK/2026', '2026-03-25', '2026-03-25', 'PT Sinar Tekstil Nusantara', 'Permohonan peminjaman unit mobil pemadam siaga acara', 'biasa', 2, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Sekretaris', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(14, '0014/AGD/2026', '042/SEK/2026', '2026-04-14', '2026-04-14', 'RSUD Cideres', 'Pemberitahuan kegiatan keramaian', 'biasa', 1, '1 map', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'selesai', 'online', 'SM-665427', 'kontak@example.com', 1, 'Rak A / Box 3', '2026-04-14', 1),
(15, '0015/AGD/2026', '813/TU/2026', '2026-04-20', '2026-04-23', 'Camat Jatiwangi', 'Undangan rapat koordinasi kesiapsiagaan bencana', 'biasa', 2, '1 map', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'selesai', 'manual', NULL, NULL, 1, 'Rak A / Box 7', '2026-04-23', 1),
(16, '0016/AGD/2026', '671/UM/2026', '2026-04-24', '2026-04-24', 'Hotel Grand Majalengka', 'Pengajuan kunjungan edukasi pelajar', 'biasa', 5, '-', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'selesai', 'manual', NULL, NULL, 1, 'Rak A / Box 4', '2026-04-24', 1),
(17, '0017/AGD/2026', '295/TU/2026', '2026-04-24', '2026-04-25', 'Bank Daerah Cabang Majalengka', 'Undangan rapat koordinasi kesiapsiagaan bencana', 'penting', 2, '-', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Sekretaris', 'selesai', 'online', 'SM-783823', 'kontak@example.com', 1, 'Rak A / Box 9', '2026-04-25', 1),
(18, '0018/AGD/2026', '879/PP/2026', '2026-04-26', '2026-04-27', 'Hotel Grand Majalengka', 'Laporan hasil kegiatan bersama', 'penting', 6, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Kepala', 'baru', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(19, '0019/AGD/2026', '012/TU/2026', '2026-04-30', '2026-05-02', 'Sekretariat Daerah Kab. Majalengka', 'Laporan hasil kegiatan bersama', 'biasa', 4, '1 map', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Kepala', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(20, '0020/AGD/2026', '069/UM/2026', '2026-05-06', '2026-05-08', 'Dinas Pendidikan Kab. Majalengka', 'Permohonan penyuluhan dan simulasi kebakaran', 'segera', 2, '1 map', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'disposisi', 'online', 'SM-159642', 'kontak@example.com', 0, NULL, NULL, 1),
(21, '0021/AGD/2026', '200/UM/2026', '2026-05-25', '2026-05-25', 'Kodim 0617/Majalengka', 'Pemberitahuan kegiatan keramaian', 'penting', 6, '-', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'baru', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(22, '0022/AGD/2026', '093/TU/2026', '2026-05-23', '2026-05-25', 'Sekretariat Daerah Kab. Majalengka', 'Permohonan narasumber pelatihan relawan', 'biasa', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'baru', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(23, '0023/AGD/2026', '670/SEK/2026', '2026-06-21', '2026-06-24', 'Kepala Desa Sukahaji', 'Undangan rapat koordinasi kesiapsiagaan bencana', 'biasa', 5, '1 map', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Sekretaris', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(24, '0024/AGD/2026', '281/PP/2026', '2026-06-24', '2026-06-26', 'Sekretariat Daerah Kab. Majalengka', 'Undangan rapat koordinasi kesiapsiagaan bencana', 'biasa', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'diproses', 'online', 'SM-265409', 'kontak@example.com', 0, NULL, NULL, 1),
(25, '0025/AGD/2026', '836/UM/2026', '2026-07-03', '2026-07-05', 'Sekretariat Daerah Kab. Majalengka', 'Permintaan data kejadian kebakaran', 'biasa', 5, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'selesai', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(26, '0026/AGD/2026', '576/PP/2026', '2026-07-14', '2026-07-16', 'Badan Penanggulangan Bencana Daerah', 'Undangan sosialisasi peraturan daerah', 'biasa', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'baru', 'online', 'SM-820892', 'kontak@example.com', 0, NULL, NULL, 1),
(27, '0027/AGD/2026', '510/SEK/2026', '2026-08-05', '2026-08-05', 'SMA Negeri 1 Majalengka', 'Permintaan data kejadian kebakaran', 'penting', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Sekretaris', 'disposisi', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(28, '0028/AGD/2026', '278/PP/2026', '2026-08-04', '2026-08-07', 'RSUD Cideres', 'Pengajuan kunjungan edukasi pelajar', 'penting', 5, '-', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Sekretaris', 'diproses', 'online', 'SM-178898', 'kontak@example.com', 0, NULL, NULL, 1),
(29, '0029/AGD/2026', '046/SEK/2026', '2026-08-06', '2026-08-07', 'Hotel Grand Majalengka', 'Permohonan pemeriksaan APAR gedung', 'biasa', 5, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'selesai', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(30, '0030/AGD/2026', '225/PP/2026', '2026-08-20', '2026-08-20', 'Kepala Desa Sukahaji', 'Permohonan peminjaman unit mobil pemadam siaga acara', 'penting', 3, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'baru', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(31, '0031/AGD/2026', '035/PP/2026', '2026-09-16', '2026-09-18', 'Yayasan Pendidikan Al-Hikmah', 'Permohonan rekomendasi keselamatan kebakaran', 'segera', 4, '1 berkas', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'diproses', 'manual', NULL, NULL, 0, NULL, NULL, 1),
(32, '0032/AGD/2026', '049/TU/2026', '2026-10-08', '2026-10-09', 'Camat Jatiwangi', 'Laporan hasil kegiatan bersama', 'biasa', 6, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pencegahan', 'selesai', 'online', 'SM-333752', 'kontak@example.com', 1, 'Rak A / Box 1', '2026-10-09', 1),
(33, '0033/AGD/2026', '081/SEK/2026', '2026-10-07', '2026-10-09', 'Kodim 0617/Majalengka', 'Permohonan peminjaman unit mobil pemadam siaga acara', 'penting', 6, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Sekretaris', 'selesai', 'manual', NULL, NULL, 1, 'Rak A / Box 2', '2026-10-09', 1),
(34, '0034/AGD/2026', '604/SEK/2026', '2026-10-17', '2026-10-17', 'SMA Negeri 1 Majalengka', 'Undangan sosialisasi peraturan daerah', 'penting', 2, '2 lembar', 'Ringkasan isi surat untuk keperluan arsip dan tindak lanjut.', 'Bidang Pemadaman', 'disposisi', 'manual', NULL, NULL, 0, NULL, NULL, 1);

INSERT INTO disposisi (surat_id, dari, kepada, instruksi, batas_waktu, status, created_by) VALUES
(1, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-01-13', 'selesai', 1),
(3, 'Kepala Satuan', 'Bidang Pencegahan', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-01-25', 'menunggu', 1),
(4, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-01-26', 'menunggu', 1),
(6, 'Kepala Satuan', 'Kepala', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-02-26', 'selesai', 1),
(7, 'Kepala Satuan', 'Kepala', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-02-26', 'menunggu', 1),
(8, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-02-28', 'selesai', 1),
(9, 'Kepala Satuan', 'Bidang Pencegahan', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-03-03', 'menunggu', 1),
(10, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-03-03', 'menunggu', 1),
(11, 'Kepala Satuan', 'Kepala', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-03-22', 'selesai', 1),
(12, 'Kepala Satuan', 'Kepala', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-03-30', 'selesai', 1),
(13, 'Kepala Satuan', 'Sekretaris', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-04-01', 'menunggu', 1),
(14, 'Kepala Satuan', 'Bidang Pencegahan', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-04-21', 'selesai', 1),
(15, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-04-30', 'selesai', 1),
(16, 'Kepala Satuan', 'Bidang Pencegahan', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-05-01', 'selesai', 1),
(17, 'Kepala Satuan', 'Sekretaris', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-05-02', 'selesai', 1),
(19, 'Kepala Satuan', 'Kepala', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-05-09', 'menunggu', 1),
(20, 'Kepala Satuan', 'Bidang Pencegahan', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-05-15', 'menunggu', 1),
(23, 'Kepala Satuan', 'Sekretaris', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-07-01', 'menunggu', 1),
(24, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-07-03', 'menunggu', 1),
(25, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-07-12', 'selesai', 1),
(27, 'Kepala Satuan', 'Sekretaris', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-08-12', 'menunggu', 1),
(28, 'Kepala Satuan', 'Sekretaris', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-08-14', 'menunggu', 1),
(29, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-08-14', 'selesai', 1),
(31, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-09-25', 'menunggu', 1),
(32, 'Kepala Satuan', 'Bidang Pencegahan', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-10-16', 'selesai', 1),
(33, 'Kepala Satuan', 'Sekretaris', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-10-16', 'selesai', 1),
(34, 'Kepala Satuan', 'Bidang Pemadaman', 'Mohon ditindaklanjuti dan dilaporkan hasilnya.', '2026-10-24', 'menunggu', 1);

INSERT INTO surat_keluar (urut, no_surat, tgl_surat, tujuan, perihal, sifat, lampiran, klasifikasi_id, isi, no_wa, token, status, penandatangan, arsip, lokasi_arsip, tgl_arsip, created_by, dibagikan) VALUES
(1, '001/360/DAMKAR/I/2026', '2026-01-05', 'Kepala BPBD Kab. Majalengka', 'Hasil Pemeriksaan APAR', 'biasa', '-', 5, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan hasil pemeriksaan apar, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'b2c61478fcd9492fc648b1f6447b9cc1', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(2, '002/360/DAMKAR/I/2026', '2026-01-27', 'Manajer PT Maju Jaya Industri', 'Jawaban atas Surat Saudara', 'biasa', '-', 5, '<p>Kepada Yth. <b>Manajer PT Maju Jaya Industri</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'a1efdc149fea8f02526ea30cc1b641ff', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(3, '003/360/DAMKAR/II/2026', '2026-02-09', 'Direktur RSUD Cideres', 'Surat Tugas Petugas Siaga', 'biasa', '-', 5, '<p>Kepada Yth. <b>Direktur RSUD Cideres</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan surat tugas petugas siaga, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '480f9b9b6193912be593743292355005', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(4, '004/005/DAMKAR/III/2026', '2026-03-05', 'Camat Jatiwangi', 'Hasil Pemeriksaan APAR', 'penting', '-', 2, '<p>Kepada Yth. <b>Camat Jatiwangi</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan hasil pemeriksaan apar, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '7e6e9d83d259880897a880e9a6661d4a', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(5, '005/360/DAMKAR/III/2026', '2026-03-09', 'Kepala BPBD Kab. Majalengka', 'Jawaban atas Surat Saudara', 'segera', '-', 5, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '172e268384cb142d889f2e75dd73f1d9', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(6, '006/000/DAMKAR/IV/2026', '2026-04-12', 'Manajer PT Maju Jaya Industri', 'Permohonan Data Pendukung', 'penting', '-', 1, '<p>Kepada Yth. <b>Manajer PT Maju Jaya Industri</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan permohonan data pendukung, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '84adc15ed33ac014aa107b919a90c5e2', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 2', '2026-04-12', 1, 0),
(7, '007/360/DAMKAR/IV/2026', '2026-04-15', 'Manajer PT Maju Jaya Industri', 'Permohonan Data Pendukung', 'biasa', '-', 5, '<p>Kepada Yth. <b>Manajer PT Maju Jaya Industri</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan permohonan data pendukung, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'c517fa2ec409c93794c6409536fed2c5', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 3', '2026-04-15', 1, 0),
(8, '008/005/DAMKAR/V/2026', '2026-05-15', 'Kepala SMA Negeri 1 Majalengka', 'Undangan Rapat Koordinasi', 'biasa', '-', 2, '<p>Kepada Yth. <b>Kepala SMA Negeri 1 Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan undangan rapat koordinasi, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'f1bfd9a006e0114f45b282967d4eb775', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(9, '009/300/DAMKAR/VI/2026', '2026-06-07', 'Kepala BPBD Kab. Majalengka', 'Jawaban atas Surat Saudara', 'segera', '-', 4, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '6e7417812c24e7da8afca15de25a44d6', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 8', '2026-06-07', 1, 0),
(10, '010/005/DAMKAR/VI/2026', '2026-06-12', 'Kepala BPBD Kab. Majalengka', 'Pemberitahuan Penyuluhan dan Simulasi Kebakaran', 'biasa', '-', 2, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan pemberitahuan penyuluhan dan simulasi kebakaran, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '545c0e1f901844a6ff69efa11894f09a', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(11, '011/005/DAMKAR/VI/2026', '2026-06-14', 'Kepala SMA Negeri 1 Majalengka', 'Jawaban atas Surat Saudara', 'segera', '-', 2, '<p>Kepada Yth. <b>Kepala SMA Negeri 1 Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '6d4ac292b78e7fd8af4a048c37a0551e', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 1', '2026-06-14', 1, 0),
(12, '012/000/DAMKAR/VI/2026', '2026-06-23', 'Direktur RSUD Cideres', 'Pemberitahuan Penyuluhan dan Simulasi Kebakaran', 'segera', '-', 1, '<p>Kepada Yth. <b>Direktur RSUD Cideres</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan pemberitahuan penyuluhan dan simulasi kebakaran, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '1870cb04b6cbccca92dec972799e45db', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(13, '013/300/DAMKAR/VII/2026', '2026-07-10', 'Direktur RSUD Cideres', 'Surat Tugas Petugas Siaga', 'segera', '-', 4, '<p>Kepada Yth. <b>Direktur RSUD Cideres</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan surat tugas petugas siaga, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '05a3de487e7c48b35fbeb4a2ac93282e', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 9', '2026-07-10', 1, 0),
(14, '014/360/DAMKAR/VII/2026', '2026-07-21', 'Kepala BPBD Kab. Majalengka', 'Surat Tugas Petugas Siaga', 'segera', '-', 5, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan surat tugas petugas siaga, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '335df36e15b6c16c3cf686208e59b792', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(15, '015/005/DAMKAR/VIII/2026', '2026-08-13', 'Kepala BPBD Kab. Majalengka', 'Hasil Pemeriksaan APAR', 'penting', '-', 2, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan hasil pemeriksaan apar, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'e452ec23b9c4e7308822b760423e7c62', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(16, '016/005/DAMKAR/VIII/2026', '2026-08-16', 'Direktur RSUD Cideres', 'Jawaban atas Surat Saudara', 'biasa', '-', 2, '<p>Kepada Yth. <b>Direktur RSUD Cideres</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '65aa4aac2b384cc4011e60c2e3dbfec0', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 5', '2026-08-16', 1, 0),
(17, '017/360/DAMKAR/VIII/2026', '2026-08-16', 'Manajer PT Maju Jaya Industri', 'Hasil Pemeriksaan APAR', 'biasa', '-', 5, '<p>Kepada Yth. <b>Manajer PT Maju Jaya Industri</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan hasil pemeriksaan apar, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '409653dcd8e549ac1e1a88e7827b2c1c', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 3', '2026-08-16', 1, 0),
(18, '018/360/DAMKAR/IX/2026', '2026-09-21', 'Manajer PT Maju Jaya Industri', 'Pemberitahuan Penyuluhan dan Simulasi Kebakaran', 'biasa', '-', 5, '<p>Kepada Yth. <b>Manajer PT Maju Jaya Industri</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan pemberitahuan penyuluhan dan simulasi kebakaran, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'e2a632e29caf28a629d75c14f16b5063', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(19, '019/360/DAMKAR/IX/2026', '2026-09-23', 'Kepala SMA Negeri 1 Majalengka', 'Jawaban atas Surat Saudara', 'segera', '-', 5, '<p>Kepada Yth. <b>Kepala SMA Negeri 1 Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '06d91fa530aef0616f5a0be755523ba7', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 7', '2026-09-23', 1, 0),
(20, '020/360/DAMKAR/IX/2026', '2026-09-28', 'Kepala SMA Negeri 1 Majalengka', 'Pemberitahuan Penyuluhan dan Simulasi Kebakaran', 'biasa', '-', 5, '<p>Kepada Yth. <b>Kepala SMA Negeri 1 Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan pemberitahuan penyuluhan dan simulasi kebakaran, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '3ba2e98f23fd0d5c4311e8de469b1cf6', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0),
(21, '021/360/DAMKAR/X/2026', '2026-10-07', 'Direktur RSUD Cideres', 'Jawaban atas Surat Saudara', 'penting', '-', 5, '<p>Kepada Yth. <b>Direktur RSUD Cideres</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, '037d5433099bb67726fb8cbffa66b3a3', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 1, 'Rak B / Box 5', '2026-10-07', 1, 0),
(22, '022/300/DAMKAR/X/2026', '2026-10-27', 'Kepala BPBD Kab. Majalengka', 'Jawaban atas Surat Saudara', 'biasa', '-', 4, '<p>Kepada Yth. <b>Kepala BPBD Kab. Majalengka</b>,</p><p style="text-align:justify;text-indent:36px">Sehubungan dengan jawaban atas surat saudara, bersama ini kami sampaikan surat resmi dari Damkar Majalengka. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>', NULL, 'a1e6f4aaa66bbf3ce34130c3f10c3852', 'final', 'Drs. H. Rachmat Hidayat, M.Si.', 0, NULL, NULL, 1, 0);

INSERT INTO laporan (tiket, nama, telepon, jenis, lokasi, kecamatan, deskripsi, status, tanggapan, created_at) VALUES
('DMK-260904-7624', 'Lilis', '081232151928', 'Pengaduan / Saran', 'Jl. contoh no. 60', 'Kadipaten', 'Laporan pengaduan / saran di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-09-04 21:01:00'),
('DMK-261013-8564', 'Siti', '081216749089', 'Pengaduan / Saran', 'Jl. contoh no. 34', 'Kertajati', 'Laporan pengaduan / saran di wilayah tersebut, mohon bantuan petugas.', 'diproses', NULL, '2026-10-13 06:05:00'),
('DMK-260803-7906', 'Dedi', '081220993268', 'Pengaduan / Saran', 'Jl. contoh no. 61', 'Majalengka', 'Laporan pengaduan / saran di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-08-03 16:48:00'),
('DMK-261104-1508', 'Siti', '081236757737', 'Kebakaran', 'Jl. contoh no. 3', 'Kadipaten', 'Laporan kebakaran di wilayah tersebut, mohon bantuan petugas.', 'baru', NULL, '2026-11-04 10:15:00'),
('DMK-260701-3749', 'Hendra', '081291503378', 'Evakuasi Hewan Berbahaya', 'Jl. contoh no. 96', 'Jatiwangi', 'Laporan evakuasi hewan berbahaya di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-07-01 12:29:00'),
('DMK-260704-7149', 'Nurul', '081236619372', 'Evakuasi Hewan Berbahaya', 'Jl. contoh no. 10', 'Cigasong', 'Laporan evakuasi hewan berbahaya di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-07-04 06:59:00'),
('DMK-260610-6688', 'Hendra', '081267495923', 'Permintaan Layanan', 'Jl. contoh no. 85', 'Rajagaluh', 'Laporan permintaan layanan di wilayah tersebut, mohon bantuan petugas.', 'baru', NULL, '2026-06-10 09:50:00'),
('DMK-260611-2729', 'Nurul', '081258612055', 'Pengaduan / Saran', 'Jl. contoh no. 82', 'Leuwimunding', 'Laporan pengaduan / saran di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-06-11 06:54:00'),
('DMK-261102-9817', 'Nurul', '081272394301', 'Evakuasi Hewan Berbahaya', 'Jl. contoh no. 56', 'Talaga', 'Laporan evakuasi hewan berbahaya di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-11-02 22:41:00'),
('DMK-260827-8613', 'Hendra', '081291917334', 'Pengaduan / Saran', 'Jl. contoh no. 86', 'Kertajati', 'Laporan pengaduan / saran di wilayah tersebut, mohon bantuan petugas.', 'diproses', NULL, '2026-08-27 08:17:00'),
('DMK-260803-5232', 'Dedi', '081247535126', 'Penyelamatan / Evakuasi', 'Jl. contoh no. 77', 'Talaga', 'Laporan penyelamatan / evakuasi di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-08-03 11:31:00'),
('DMK-261002-4937', 'Lilis', '081273900135', 'Pengaduan / Saran', 'Jl. contoh no. 83', 'Leuwimunding', 'Laporan pengaduan / saran di wilayah tersebut, mohon bantuan petugas.', 'selesai', 'Petugas telah menangani laporan ini.', '2026-10-02 08:15:00');

