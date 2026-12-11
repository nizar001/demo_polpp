-- Sistem Informasi Surat Dinas Pemadam Kebakaran Kabupaten Majalengka
-- SQLite Schema

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS surat (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    arah TEXT NOT NULL CHECK(arah IN ('masuk','keluar')),
    nomor TEXT,
    nomor_agenda TEXT,
    nomor_urut INTEGER,
    tahun INTEGER NOT NULL,
    tanggal DATE NOT NULL,
    instansi TEXT NOT NULL,
    perihal TEXT NOT NULL,
    jenis TEXT DEFAULT 'Biasa',
    sifat TEXT DEFAULT 'Biasa',
    lampiran TEXT,
    isi TEXT,
    status TEXT DEFAULT 'draft' CHECK(status IN ('draft','terkirim','arsip','disposisi')),
    penandatangan TEXT,
    jabatan_ttd TEXT,
    disposisi_kepada TEXT,
    disposisi_isi TEXT,
    klasifikasi TEXT DEFAULT 'Biasa',
    -- Logo kop surat
    logo_path TEXT,
    logo_posisi TEXT DEFAULT 'kiri' CHECK(logo_posisi IN ('kiri','tengah','kanan')),
    logo_ukuran INTEGER DEFAULT 80, -- pixel width
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_surat_tahun ON surat(tahun);
CREATE INDEX IF NOT EXISTS idx_surat_arah ON surat(arah);
CREATE INDEX IF NOT EXISTS idx_surat_tanggal ON surat(tanggal);

-- Settings / profil
CREATE TABLE IF NOT EXISTS settings (
    key TEXT PRIMARY KEY,
    value TEXT
);

INSERT OR IGNORE INTO settings (key, value) VALUES
('nama_instansi', 'Bidang Pemadam Kebakaran Kabupaten Majalengka'),
('alamat', 'Jl. Raya Majalengka - Cirebon No. 1, Majalengka, Jawa Barat 45411'),
('telepon', '(0233) 281234'),
('emergency', '113'),
('email', 'damkar@majalengka.go.id'),
('website', 'https://damkar.majalengka.go.id'),
('kepala_bidang', 'Drs. H. Ahmad Fauzi, M.Si.'),
('nip_kepala', '19650815 199003 1 012'),
('sekretaris', 'Siti Nurhaliza, S.Sos.'),
('nip_sekretaris', '19720312 199803 2 005'),
('visi', 'Terwujudnya Kabupaten Majalengka yang aman dari ancaman kebakaran dan bencana melalui pelayanan pemadam kebakaran yang profesional, cepat, dan tanggap.'),
('misi', '1. Meningkatkan kesiapsiagaan dan kemampuan personel pemadam kebakaran.\n2. Menyediakan sarana dan prasarana pemadam kebakaran yang memadai.\n3. Memberikan edukasi dan sosialisasi pencegahan kebakaran kepada masyarakat.\n4. Membangun kerjasama lintas sektor dalam penanggulangan kebakaran dan bencana.'),
('logo_default', 'assets/img/logo-damkar.png');

-- Seed data contoh 2026
INSERT INTO surat (arah, nomor, nomor_agenda, nomor_urut, tahun, tanggal, instansi, perihal, jenis, sifat, isi, status, penandatangan, jabatan_ttd, klasifikasi) VALUES
('keluar', '001/DAMKAR/I/2026', 'AG-001/2026', 1, 2026, '2026-01-08', 'Dinas Pendidikan Kabupaten Majalengka', 'Permohonan Kerjasama Edukasi Pencegahan Kebakaran di Sekolah', 'Undangan', 'Penting', 'Dengan hormat,\n\nSehubungan dengan program peningkatan kesadaran masyarakat tentang pencegahan kebakaran, kami mengundang Bapak/Ibu untuk menghadiri pertemuan koordinasi pada tanggal 15 Januari 2026.\n\nDemikian surat ini kami sampaikan, atas perhatian dan kerjasamanya diucapkan terima kasih.', 'terkirim', 'Drs. H. Ahmad Fauzi, M.Si.', 'Kepala Bidang Pemadam Kebakaran', 'Penting'),
('masuk', '045/DISDIK/I/2026', 'AG-002/2026', 2, 2026, '2026-01-10', 'Dinas Pendidikan Kabupaten Majalengka', 'Konfirmasi Kehadiran Edukasi Pencegahan Kebakaran', 'Biasa', 'Biasa', 'Menindaklanjuti surat undangan, kami konfirmasi kehadiran perwakilan Dinas Pendidikan.', 'disposisi', NULL, NULL, 'Biasa'),
('keluar', '002/DAMKAR/I/2026', 'AG-003/2026', 3, 2026, '2026-01-15', 'Camat Majalengka', 'Laporan Kegiatan Pemadaman Kebakaran Bulan Desember 2025', 'Laporan', 'Biasa', 'Bersama ini kami sampaikan laporan kegiatan pemadaman kebakaran selama bulan Desember 2025.\n\nTotal kejadian: 12 kasus.\n\nDemikian untuk menjadi maklum.', 'arsip', 'Drs. H. Ahmad Fauzi, M.Si.', 'Kepala Bidang Pemadam Kebakaran', 'Biasa'),
('masuk', '012/BPBD/I/2026', 'AG-004/2026', 4, 2026, '2026-01-18', 'BPBD Kabupaten Majalengka', 'Permintaan Data Inventaris Armada Pemadam', 'Permintaan', 'Penting', 'Mohon data inventaris armada pemadam kebakaran untuk keperluan koordinasi bencana.', 'disposisi', NULL, NULL, 'Penting'),
('keluar', '003/DAMKAR/I/2026', 'AG-005/2026', 5, 2026, '2026-01-22', 'BPBD Kabupaten Majalengka', 'Penyampaian Data Inventaris Armada', 'Jawaban', 'Biasa', 'Berikut data inventaris armada pemadam kebakaran Kabupaten Majalengka per Januari 2026.', 'terkirim', 'Drs. H. Ahmad Fauzi, M.Si.', 'Kepala Bidang Pemadam Kebakaran', 'Biasa'),
('keluar', '004/DAMKAR/II/2026', 'AG-006/2026', 6, 2026, '2026-02-03', 'Kepala Desa Cigasong', 'Sosialisasi Pencegahan Kebakaran di Wilayah Desa', 'Undangan', 'Biasa', 'Kami mengundang untuk mengikuti sosialisasi pencegahan kebakaran pada 10 Februari 2026 di Aula Damkar.', 'terkirim', 'Siti Nurhaliza, S.Sos.', 'Sekretaris Bidang', 'Biasa'),
('masuk', '088/POLRES/II/2026', 'AG-007/2026', 7, 2026, '2026-02-05', 'Polres Majalengka', 'Koordinasi Pengamanan Kegiatan', 'Koordinasi', 'Penting', 'Permohonan dukungan pengamanan kegiatan pemadaman dan latihan bersama.', 'disposisi', NULL, NULL, 'Penting'),
('keluar', '005/DAMKAR/II/2026', 'AG-008/2026', 8, 2026, '2026-02-12', 'Bupati Majalengka', 'Laporan Kinerja Triwulan IV Tahun 2025', 'Laporan', 'Penting', 'Dengan hormat, bersama ini kami sampaikan laporan kinerja Bidang Pemadam Kebakaran Triwulan IV Tahun 2025.', 'terkirim', 'Drs. H. Ahmad Fauzi, M.Si.', 'Kepala Bidang Pemadam Kebakaran', 'Rahasia'),
('masuk', '021/SETDA/II/2026', 'AG-009/2026', 9, 2026, '2026-02-14', 'Sekretariat Daerah Kabupaten Majalengka', 'Undangan Rapat Koordinasi SKPD', 'Undangan', 'Penting', 'Undangan menghadiri rapat koordinasi SKPD terkait kesiapsiagaan bencana.', 'disposisi', NULL, NULL, 'Penting'),
('keluar', '006/DAMKAR/II/2026', 'AG-010/2026', 10, 2026, '2026-02-20', 'Dinas Perhubungan Kabupaten Majalengka', 'Permohonan Izin Penggunaan Jalan untuk Latihan Pemadam', 'Permohonan', 'Biasa', 'Mohon izin penggunaan sebagian ruas jalan untuk keperluan latihan simulasi pemadaman kebakaran.', 'draft', 'Drs. H. Ahmad Fauzi, M.Si.', 'Kepala Bidang Pemadam Kebakaran', 'Biasa'),
('masuk', '033/DISHUB/II/2026', 'AG-011/2026', 11, 2026, '2026-02-25', 'Dinas Perhubungan Kabupaten Majalengka', 'Persetujuan Izin Penggunaan Jalan', 'Jawaban', 'Biasa', 'Izin penggunaan jalan disetujui dengan catatan tertentu.', 'arsip', NULL, NULL, 'Biasa'),
('keluar', '007/DAMKAR/III/2026', 'AG-012/2026', 12, 2026, '2026-03-05', 'Masyarakat Umum / Pengusaha', 'Imbauan Pencegahan Kebakaran Menjelang Musim Kemarau', 'Imbauan', 'Penting', 'Dalam rangka mengantisipasi musim kemarau, kami menghimbau seluruh warga dan pengusaha untuk meningkatkan kewaspadaan terhadap bahaya kebakaran.', 'terkirim', 'Drs. H. Ahmad Fauzi, M.Si.', 'Kepala Bidang Pemadam Kebakaran', 'Penting'),
('masuk', '015/RSUD/III/2026', 'AG-013/2026', 13, 2026, '2026-03-10', 'RSUD Majalengka', 'Permohonan Pemeriksaan Instalasi Proteksi Kebakaran', 'Permohonan', 'Penting', 'Mohon dilakukan pemeriksaan dan pengujian instalasi proteksi kebakaran di gedung RSUD.', 'disposisi', NULL, NULL, 'Penting'),
('keluar', '008/DAMKAR/III/2026', 'AG-014/2026', 14, 2026, '2026-03-15', 'RSUD Majalengka', 'Jadwal Pemeriksaan Instalasi Proteksi Kebakaran', 'Jawaban', 'Biasa', 'Pemeriksaan akan dilaksanakan pada tanggal 20 Maret 2026 pukul 09.00 WIB.', 'terkirim', 'Siti Nurhaliza, S.Sos.', 'Sekretaris Bidang', 'Biasa');
