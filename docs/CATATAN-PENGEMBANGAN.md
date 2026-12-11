# Catatan Pengembangan

## Sesi 2026-12-11 · Inventaris dan audit awal (baca saja)

### Perlindungan proyek
- Sumber: `satpolpp-damkar-majalengka.zip` unggahan pengguna (tidak diubah).
- Proyek belum memakai git. Dibuat repo git, commit awal `kondisi awal`, branch kerja `lanjutan/audit`.
- Salinan cadangan utuh: `cadangan-2026-12-11/` (di lingkungan kerja sesi ini).
- Belum ada perubahan kode. Satu-satunya berkas baru: catatan ini.
- Rollback: `git checkout master` (kondisi awal persis seperti zip).

### Inventaris
- Stack: PHP native (8.1+), PDO MySQL (cadangan SQLite), tanpa framework, tanpa Composer/npm.
- Tiga bagian: portal terpadu (root + `admin/` + `portal/`), aplikasi lama `satpolpp/`, aplikasi lama `damkar/` (persuratan, laporan kejadian).
- 146 berkas PHP, ±11.600 baris. Semua lolos `php -l` (PHP 8.3.6).
- Database: `satpolpp_majalengka` dan `damkar_majalengka` (MySQL, user `root`, sandi kosong di config bawaan).
- Kontak dari berkas pengguna: Call center Damkar 0811 2316 113; Call center Satpol PP 0821 1609 9995.

### Uji jalan (php -S, tanpa MySQL)
- 200: `/`, profil, layanan, berita, galeri, kontak, struktur, masuk.
- `admin/` -> 302 ke masuk.php (benar). `satpolpp/`, `damkar/` -> 302 ke portal (benar).
- 500: `damkar/admin/login.php`, `satpolpp/install.php` (PDOException tanpa penanganan saat DB mati).
- Catatan: server bawaan PHP tidak membaca `.htaccess`; perilaku akses berkas harus diuji ulang di Apache/Nginx staging.

### Temuan keamanan
| # | Tingkat | Temuan | Lokasi |
|---|---|---|---|
| K1 | Kritis | Akun admin bawaan `praja wibawa` / `praja wibawa123` ditanam di kode dan **dibuat ulang otomatis** setiap kali tidak ditemukan (dihapus/diganti nama -> muncul lagi dengan sandi bawaan). Sandi tertulis di PANDUAN-GABUNGAN.md. | admin/auth.php:85-91, portal/akun.php:59-64 |
| K2 | Kritis | `damkar/database.sql` menanam akun admin/operator/pimpinan dengan sandi `admin123` dkk. (didokumentasikan di README). Login lama `damkar/admin/login.php` masih aktif. Perlu cek apakah sandi ini masih dipakai di server. | damkar/database.sql:212-214 |
| T1 | Tinggi | Tanpa 2FA untuk admin. | admin/auth.php |
| T2 | Tinggi | Pendaftaran akun publik di masuk.php langsung aktif (peran anggota) tanpa persetujuan. Perlu dipastikan apa yang bisa diakses peran anggota. | portal/akun.php:128 |
| T3 | Tinggi | Koneksi DB memakai `root` sandi kosong (bawaan XAMPP). | satpolpp/config.local.php, damkar/config/config.php |
| S1 | Sedang | Batas laju formulir publik disimpan di sesi -> lolos dengan membuang cookie. Belum ada CAPTCHA. | portal/bootstrap.php:422 |
| S2 | Sedang | HTTPS/HSTS belum aktif (masih dikomentari), CSP belum ada, Permissions-Policy belum ada. | .htaccess |
| S3 | Sedang | Font/skrip dari CDN pihak ketiga (Google Fonts, jsDelivr, cdnjs) termasuk GSAP/Lenis/Vanta; Bootstrap Icons CDN. | assets, portal/layout.php |
| S4 | Sedang | `install.php` masih ada (terkunci oleh installed.lock, tapi 500 saat DB mati). | satpolpp/install.php |
| S5 | Sedang | Halaman error 500 tanpa penanganan saat DB mati. | damkar/admin/login.php, satpolpp/includes/helpers.php:50 |
| R1 | Rendah | `.txt`/berkas panduan dapat diakses publik di Apache (hanya .md/.sql diblokir di root). | .htaccess |
| R2 | Rendah | Sanitizer isi berita mengizinkan `src` gambar eksternal https (piksel pelacak). | portal/bootstrap.php p_clean_html |
| R3 | Info | `php_flag engine off` di damkar/uploads/.htaccess bisa memicu 500 di hosting PHP-FPM. | damkar/uploads/.htaccess |

Yang sudah baik: query PDO berparameter (kolom dinamis di admin/berita.php berasal dari daftar tetap), CSRF ada di semua berkas yang menerima POST, password_hash + kunci 5x/5 menit + session_regenerate_id, cookie HttpOnly+SameSite, sanitizer HTML berbasis allowlist DOM, upload: allowlist ekstensi + getimagesize + nama acak + folder upload memblokir PHP.

Belum diuji: pindai statis (semgrep), pindai rahasia riwayat (tidak ada riwayat git sebelumnya), pindai dinamis ZAP, header/TLS di server nyata, uji simpan ke MySQL.

### Peta kondisi panel admin (terhadap checklist skill)
- Ada: berita (Draf/Terbit), agenda, struktur organisasi, personel, angka & video beranda, survei + ekspor CSV, kontak & media sosial, profil, akun admin, cek & perbaiki, Linmas.
- Setengah jadi: peran (hanya satu peran "admin"), hapus berita permanen (tanpa tempat sampah), galeri dan laporan kejadian masih di panel lama.
- Belum ada: pengumuman, dokumen/PPID, layanan & persyaratan, menu navigasi, banner, tautan terkait, log aktivitas di panel terpadu, tempat sampah, riwayat revisi, 2FA, pencarian global.

### Peta kondisi halaman publik
- Ada: beranda, profil, struktur, layanan, berita, galeri, kontak, agenda, survei, cuaca, CCTV, aksesibilitas.
- Belum ada: PPID/Informasi Publik, standar pelayanan & maklumat, edukasi, kebijakan privasi, syarat penggunaan, peta situs, robots.txt, sitemap.xml.

### Rencana bertahap (menunggu persetujuan)
1. Keamanan kritis: hapus akun bawaan tertanam (K1), ganti dengan wizard "buat admin pertama" sekali pakai; panduan ganti sandi akun lama Damkar (K2); tutup pendaftaran publik atau jadikan menunggu persetujuan (T2); penanganan error DB; header keamanan.
2. Panel admin: peran (Super Admin/Admin/Editor/Operator), tempat sampah, log aktivitas, 2FA.
3. Layanan inti: halaman layanan dengan alur & persyaratan, standar pelayanan.
4. Konten & PPID: modul dokumen/PPID, pengumuman, kebijakan privasi.
5. Polesan visual: host sendiri font/ikon/skrip.
6. Dokumentasi: README, LISENSI.md, LAPORAN-KEAMANAN.md.
