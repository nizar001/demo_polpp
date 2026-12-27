-- Migrasi tambahan portal Satpol PP, Damkar, dan Aslinmas Kabupaten Majalengka
-- Jalankan pada database utama Satpol PP yang dipakai oleh portal (atau database
-- yang dipakai bersama oleh fungsi akun portal). Aman dijalankan ulang.

CREATE TABLE IF NOT EXISTS portal_agenda (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(160) NOT NULL,
  deskripsi TEXT NULL,
  tanggal DATE NOT NULL,
  waktu VARCHAR(5) NULL,
  lokasi VARCHAR(180) NULL,
  unit VARCHAR(24) NOT NULL DEFAULT 'gabungan',
  diterbitkan TINYINT NOT NULL DEFAULT 1,
  created_at VARCHAR(19) NOT NULL,
  updated_at VARCHAR(19) NOT NULL,
  KEY idx_portal_agenda_tanggal (tanggal, diterbitkan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portal_survei_website (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kemudahan TINYINT NOT NULL,
  informasi TINYINT NOT NULL,
  aksesibilitas TINYINT NOT NULL,
  kecepatan TINYINT NOT NULL,
  kepuasan TINYINT NOT NULL,
  saran TEXT NULL,
  created_at VARCHAR(19) NOT NULL,
  KEY idx_survei_website_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portal_survei_pelayanan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  jenis_layanan VARCHAR(80) NOT NULL,
  respons TINYINT NOT NULL,
  keramahan TINYINT NOT NULL,
  kejelasan TINYINT NOT NULL,
  kepuasan TINYINT NOT NULL,
  saran TEXT NULL,
  created_at VARCHAR(19) NOT NULL,
  KEY idx_survei_pelayanan_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
