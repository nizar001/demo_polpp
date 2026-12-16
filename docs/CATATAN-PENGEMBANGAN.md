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

## Sesi 2026-12-11 · Tahap 1 keamanan (branch `lanjutan/keamanan-tahap1`)
Commit terpisah, masing-masing bisa di-`git revert`.
- K1 selesai: seed akun `praja wibawa` dihapus dari `admin/auth.php` dan `portal/akun.php`. Instalasi lama yang masih punya akun itu dipaksa ganti sandi (hanya halaman Akun terbuka sampai diganti). Di `portal_akun`, sandi bawaan ditolak.
- K2 sebagian: login admin lama Damkar/Satpol PP (jalur "kompatibilitas") dimatikan secara bawaan; sandi `admin123`/`operator123`/`pimpinan123` ditolak. **Sandi di database Damkar tetap perlu diganti oleh pengelola** (kode tidak mengubah database).
- Temuan baru: `masuk.php` memakai tabel `portal_akun` (butuh NIP), sedangkan menu "Akun administrator" mengelola `portal_admin_accounts` yang tidak dipakai login. Sudah disambungkan: login dengan NIP kosong = administrator website.
- T2 selesai: pendaftaran mandiri ditutup.
- Baru: `admin/setup.php` (admin pertama, wajib berkas token di server).
- S5: penangan galat global di bootstrap satpolpp dan damkar (halaman 503 ramah, memuat nomor darurat, detail hanya di log).
- S2 sebagian: Permissions-Policy, COOP, HSTS (hanya HTTPS), CSP mode **Report-Only**, X-Powered-By dilepas. R1: berkas .txt/.log/.bak diblokir.
- Diuji (PHP 8.3 + SQLite lokal): setup token salah/lemah/benar, setup tertutup setelah ada akun, pendaftaran ditolak, sandi bawaan lama dipaksa ganti lalu admin terbuka, sandi bawaan ditolak sesudahnya. Lint semua PHP.
- Belum: 2FA (T1), sandi DB root (T3), batas laju berbasis IP + CAPTCHA (S1), CDN -> host sendiri (S3), hapus install.php (S4), CSP enforce, uji di Apache/MySQL nyata.
- Rollback: `git checkout master` atau `git revert <commit>`.
- Catatan: berkas `portal-cadangan.sqlite` sempat berubah karena uji lokal; sudah dikembalikan ke kondisi awal.

## Sesi 2026-12-12 · Tahap 2 + login baru (branch `lanjutan/tahap2`)
- Login/daftar (`masuk.php`, `assets/masuk.css`): tata letak panel lengkung seperti contoh pengguna, dua logo (Satpol PP, Damkar), tampilan desktop dan ponsel berbeda. Tombol login sosial (Google, Facebook, GitHub, LinkedIn) pada contoh sengaja tidak dibuat: tidak ada layanan itu di sistem ini.
- Daftar akun anggota dibuka lagi, tetapi akun baru berstatus menunggu dan tidak langsung masuk. Admin menyetujui di menu Pendaftar anggota.
- Galeri dipindah ke panel terpadu (`admin/galeri.php`): kartu foto, filter kategori, tambah/ubah lewat dialog di halaman yang sama, pratinjau, tarik-lepas. `damkar/admin/galeri.php` dan `pos.php` kini mengalihkan ke panel terpadu.
- Laporan kejadian Damkar dihapus dari dasbor dan menu. `damkar/admin/laporan.php` mengalihkan ke dasbor. Tabel `laporan` dan datanya TIDAK dihapus. Halaman publik pelacakan laporan tidak diubah.
- Menu baru di sidebar utama: Galeri foto, Pos pemadam, Profil Linmas (sebelumnya tersembunyi), Pendaftar anggota (dengan lencana jumlah), Tempat sampah, Log aktivitas.
- Peran admin: Super Admin (semua), Admin (konten dan pengaturan, tanpa akun/log/profil admin), Editor (berita, agenda, galeri, pos). Kolom `peran` ditambah otomatis (bawaan `super`, jadi admin lama tidak berubah). Pembatasan dicek di server tiap halaman, bukan hanya disembunyikan di menu. Harus tersisa satu Super Admin aktif.
- Tempat sampah: hapus berita, foto, dan pos memindahkan baris ke `portal_sampah` (JSON). Bisa dipulihkan. Berkas foto baru dihapus dari server saat Super Admin menghapus permanen.
- Log aktivitas (`portal_log`): login berhasil dan gagal, tambah/ubah/hapus berita, galeri, pos, akun, persetujuan anggota, pemulihan sampah.
- Diuji (PHP 8.3, SQLite lokal, Chromium): setup, login, semua halaman baru, tambah foto, tolak berkas .php, hapus lalu pulihkan, pos, pendaftaran menunggu lalu setujui, editor ditolak di halaman terbatas, tangkapan layar desktop dan ponsel.
- Belum: 2FA, agenda ke tempat sampah, peran Operator (tidak ada modul pengaduan lagi), CAPTCHA, CDN ke host sendiri.
- Rollback: `git checkout lanjutan/keamanan-tahap1` atau `git revert` per commit.

## Sesi 2026-12-15 · Gerak, parallax, dan login berputar (branch `lanjutan/animasi`)
- GSAP 3.13.0 + ScrollTrigger, Lenis 1.3.27, Motion 14.14.0 kini disimpan lokal di `assets/vendor/` (lisensi: `LISENSI-PUSTAKA.txt`) dan dimuat di semua halaman publik. Tidak lagi dari CDN jsDelivr untuk tiga pustaka ini (mengurangi temuan S3).
- `assets/motion.js` + `assets/motion.css`: smooth scroll Lenis yang tersambung ke ticker GSAP; parallax scrub via ScrollTrigger memakai properti CSS `translate` (tidak bentrok dengan `transform` komponen) pada latar, teks, dan bola video hero, judul halaman dalam, judul seksi, logo satuan, serta elemen `[data-parallax="px"]`; Motion untuk bilah progres gulir, kartu `[data-motion-card]` miring mengikuti kursor (spring), efek tekan tombol, dan kemunculan berurutan `[data-stagger]`.
- Semua gerak mati bila pengguna memilih "kurangi gerak" (sistem atau menu aksesibilitas). Layar sentuh tidak memakai Lenis dan tilt.
- Login: bentuk biru berputar 360 derajat sambil pindah sisi (GSAP timeline), tanpa muat ulang halaman; URL diperbarui lewat `history.replaceState`. Di ponsel, spanduk biru berputar di tempat. Pilihan Satuan dihapus dari form Daftar; kolom `unit` tersimpan kosong dan admin yang mengatur sistem.
- Diuji (Chromium + PHP lokal): parallax bergerak sesuai gulir, bilah progres 0..1, Lenis aktif, tilt kartu dan kembali ke posisi awal, tidak ada galat JavaScript, frame animasi login desktop dan ponsel.
- Catatan: font Inter/Plus Jakarta Sans dan Bootstrap Icons masih dari CDN (sandbox uji tanpa internet, jadi tampilan font belum diuji persis).

## Sesi 2026-12-15 · Menu Profil dipisah (branch `lanjutan/profil-menu`)
- `profil.php`: hanya visi, misi, dan tugas tiga satuan (Satpol PP, Damkar, Satlinmas). Bagan dan daftar personel dipindah dari halaman ini; tersedia tautan ke Struktur dan Satlinmas.
- `struktur.php` (+ `portal/bagan.php`, `assets/bagan.js`): klik kotak pejabat (Kasat, Sekretaris, Kabid, Kasi, Kasubag, dst.) membuka kartu biodata. Data diambil dari menu admin **Data personel** dan dicocokkan lewat nama pada kotak bagan (nama kotak diisi otomatis dari personel atau diketik di editor Struktur organisasi). Yang tampil: foto, nama, jabatan, NIP, pangkat/golongan, tempat dan tanggal lahir, pendidikan, menjabat sejak (Damkar), sertifikasi (Damkar), dan keterangan. Alamat rumah, telepon pribadi, agama, dan jenis kelamin SENGAJA tidak tampil di publik.
- `satlinmas.php` baru: hero dengan logo 3D (koin dari lapisan gambar, berputar pelan, mengikuti kursor, klik untuk berputar penuh), mengenal Satlinmas, angka, visi/misi, tugas (dari admin Profil Linmas), dan informasi umum. Menu Profil, footer, dan tombol di beranda kini menuju halaman ini.
- Teks pada bagian "Informasi lainnya" di Satlinmas adalah uraian umum; sesuaikan bila perlu.
- Kecocokan nama: kotak bagan tanpa nama tidak punya kartu. Satpol PP belum punya kolom sertifikasi dan keterangan di tabel personelnya, jadi kartu pejabat Satpol PP lebih ringkas.

## Sesi 2026-12-16 · Kartu biodata (KTA) Satpol PP dan Damkar (branch `lanjutan/kta`)
- Struktur organisasi hanya Satpol PP dan Damkar. Kotak Bupati dan Sekretaris Daerah dibuang dari bagan bawaan, dan dari bagan lama yang sudah tersimpan (dibersihkan otomatis saat dibaca, tanpa mengubah data tersimpan sampai admin menyimpan ulang). Kepala Satuan di puncak.
- Klik kotak pejabat membuka kartu biodata ala contoh pengguna, dibuat HTML/CSS (bukan gambar), dua tema: Satpol PP (navy + emas, label panah) dan Damkar (navy + merah). Ukuran kartu memakai satuan `cqw` sehingga skalanya sama di layar apa pun.
- Latar kartu: foto kantor asli milik proyek (`kantor-hd.jpg`, dipotong potret jadi `assets/img/kta-latar-kantor.jpg`). Foto detik.com yang diunggah TIDAK dipakai karena ada watermark dan resolusinya kecil. Gedungnya sama (papan "Satuan Polisi Pamong Praja dan Pemadam Kebakaran").
- Lambang Kabupaten: `assets/img/lambang-majalengka.png` dipotong sementara dari contoh kartu pengguna (kualitas sedang). GANTI dengan berkas resmi lewat admin > Kartu biodata.
- Admin baru `admin/kta.php` (menu Kartu biodata): per satuan atur judul 3 baris, motto, alamat kantor, logo kiri/kanan, foto latar, dan saklar baris yang tampil, dengan pratinjau. Unggahan disimpan di `satpolpp/uploads/kta/`; berkas lama dihapus saat diganti.
- Data per anggota tetap diubah di Data personel. Kolom baru `status_nikah` dibuat otomatis (ALTER aman, tanpa impor SQL) dan ada di formulir anggota.
- Editor bagan: tiap kotak pejabat punya pilihan "Anggota untuk kartu biodata" (field `orang`, divalidasi `unit:id`). Bila kosong, kartu dicocokkan dari nama.
- Alamat di kartu adalah alamat KANTOR (setting per satuan), bukan alamat rumah anggota. Alamat rumah, telepon pribadi, agama tidak pernah dikirim ke publik.
- Diuji: dua tema pada 900px dan 360px, klik asli dari bagan, simpan pengaturan beserta unggah logo, saklar baris, status pernikahan tersimpan, field `orang` valid dan injeksi ditolak.
- Belum: kartu Satpol PP asli belum diuji dengan data MySQL nyata (uji memakai SQLite Damkar). Nama "Drs. Toto Prihatno" di bagan bawaan perlu dipastikan masih benar.
