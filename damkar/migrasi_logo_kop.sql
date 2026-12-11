-- Opsional. Hanya untuk database LAMA yang sudah diimpor sebelum fitur logo kop ada.
-- (Aplikasi juga menambahkan kolom ini otomatis saat halaman Buat Surat dibuka.)
USE damkar_majalengka;
ALTER TABLE surat_keluar ADD COLUMN logo_posisi VARCHAR(10) NOT NULL DEFAULT 'kiri';
ALTER TABLE surat_keluar ADD COLUMN logo_ukuran INT NOT NULL DEFAULT 76;
ALTER TABLE surat_keluar ADD COLUMN logo_file VARCHAR(255) NULL;
