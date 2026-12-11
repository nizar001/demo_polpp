# Website & Sistem Persuratan Damkar Majalengka

PHP native (tanpa framework) + MySQL. Berisi website profil instansi yang modern dan panel admin persuratan lengkap.

## Cara pasang (XAMPP / Laragon / hosting)
1. Salin folder ini ke `htdocs` (XAMPP) atau `www` (Laragon), misal `htdocs/damkar-majalengka`.
2. Buka phpMyAdmin, lalu **Import** file `database.sql` (membuat database `damkar_majalengka` beserta data contoh).
3. Cek `config/config.php` (host, user, password MySQL). Bawaan XAMPP: user `root`, password kosong.
4. Buka `http://localhost/damkar-majalengka/`. Panel admin: `/admin/index.php` (langsung terbuka tanpa formulir login).
5. Pastikan folder `uploads/` dapat ditulis (chmod 755/775 di hosting Linux).

Kebutuhan: PHP 8.0+ dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `zip`.

## Tampilan baru: ruang kerja persuratan
Panel admin kini memakai navigasi atas dengan lima tab utama, sesuai alur kerja kantor:

| Tab | Isi |
|---|---|
| **Penghitungan** | 9 kartu angka (total, masuk, keluar, hari ini, bulan ini, disposisi, selesai, diarsipkan, draf), grafik 12 bulan terakhir, rekap menurut jenis |
| **Terima surat** | Formulir surat masuk di kiri, **pratinjau lembar penerimaan dan disposisi** langsung di kanan. Nomor agenda otomatis (SM/007/X/2026) |
| **Buat surat** | Formulir + editor ala Word di kiri, **pratinjau kertas A4 langsung** di kanan. Contoh naskah (Surat tugas, Undangan, Pemberitahuan, Rekomendasi proteksi, Jawaban surat, Laporan), logo kop (+), Cetak, Unduh Word, Bagikan WhatsApp, Simpan draf / Simpan dan teruskan, impor Excel untuk surat massal |
| **Buku agenda** | Gabungan surat masuk dan keluar, filter Cari / Arah / Status / Jenis, **Unduh Excel** |
| **Arsip** | Arsip surat seperti sebelumnya |

Menu **Lainnya** memuat semua fitur lama: daftar surat masuk/keluar, template, rekap tahunan, laporan warga, berita, galeri, personel, pos, pengaturan, pengguna, log, akun.

Catatan pembaruan dari versi sebelumnya: kolom `jenis`, `data_json`, dan logo kop ditambahkan **otomatis** saat Anda masuk ke admin (tidak perlu impor ulang database). Nomor agenda surat masuk lama (`0001/AGD/2026`) diubah otomatis ke format `SM/001/I/2026`.

## Logo kop yang bisa digeser bebas
Di halaman Buat surat: unggah logo dengan tombol (+), pilih posisi dasar (Kiri/Tengah/Kanan/Tanpa), atur ukuran (40–160 px), lalu **seret logo langsung di kertas pratinjau** atau pakai penggeser kiri–kanan dan atas–bawah. Tombol "Setel ulang posisi" mengembalikan ke posisi awal. Posisi tersimpan per surat.

## Tema kedinasan (terbaru)
Tampilan formal ada di dua berkas tambahan yang dimuat paling akhir, jadi berkas lama tidak diubah:
`assets/css/official.css` (website publik, halaman surat publik) dan `assets/css/official-admin.css` (panel admin dan halaman masuk).
Warna, huruf, dan sudut diatur lewat variabel di bagian atas masing-masing berkas. Untuk kembali ke tampilan lama, hapus baris `official*.css` di `includes/public_header.php`, `includes/admin_header.php`, `admin/login.php`, dan `surat.php`.

## Tema website publik
Website publik memakai tema resmi (navy tua, emas, judul serif) di `assets/css/formal.css`. Hapus baris `formal.css` di `includes/public_header.php` untuk kembali ke tema lama.

## Memperbarui dari versi sebelumnya
Jika database sudah terlanjur diimpor, tidak perlu impor ulang: kolom logo kop ditambahkan otomatis saat halaman **Buat surat** dibuka. Bila hosting menolak `ALTER TABLE`, jalankan `migrasi_logo_kop.sql` lewat phpMyAdmin.

## Akun contoh (segera ganti di menu Akun saya / Pengguna)
| Peran | Username | Kata sandi |
|---|---|---|
| Admin | `admin` | `admin123` |
| Operator | `operator` | `operator123` |
| Pimpinan | `pimpinan` | `pimpinan123` |

## Fitur
**Website publik**: beranda (nomor darurat 113, statistik, layanan, pos pemadam, berita, FAQ), profil & biodata instansi (visi misi, tugas, struktur organisasi), biodata personel, layanan, berita, galeri, kontak + peta, lapor kejadian, **kirim surat online**, **cek status** laporan/surat dengan nomor pelacakan.

**Panel admin**
- **Penerimaan surat masuk**: nomor agenda otomatis, unggah scan, status, **disposisi**, cetak lembar disposisi. Surat dari website masuk otomatis.
- **Penghitungan surat**: dasbor + halaman statistik (per bulan, sifat, status, klasifikasi, pengirim teratas), cetak rekap, ekspor Excel (.xlsx asli).
- **Penyimpanan/arsip surat**: arsip digital surat masuk & keluar, lokasi rak, pencarian, scan surat bertanda tangan.
- **Buat surat metode Word-Excel** (`admin/buat_surat.php`):
  - Editor **bergaya Microsoft Word**: bilah judul, pita alat (jenis & ukuran huruf, tebal/miring/garis bawah/coret, subskrip/superskrip, warna huruf & sorot, rata teks, daftar, indentasi, jarak baris, tabel, pemisah halaman), penggaris, kertas A4 dengan garis batas halaman, hitung halaman/kata/karakter, zoom 60–130%, pintasan Ctrl+S (simpan) dan Ctrl+P (cetak).
  - Template surat dengan kolom `{{nama}}`, `{{jabatan}}`, `{{instansi}}`, `{{alamat}}`, `{{acara}}`, dst.
  - **Impor Excel/CSV**: satu baris = satu surat (mail merge). Unduh template Excel dari halaman yang sama.
  - **Logo kop surat (+)**: unggah logo sendiri, pilih posisi **Kiri / Tengah / Kanan / Tanpa**, atur ukuran 40–160 px. Pengaturan tersimpan per surat dan ikut tampil di pratinjau, cetak, Word, dan tautan WhatsApp.
  - Nomor surat otomatis & berurutan, **Cetak langsung dari web**, **Unduh Word (.doc)**.
  - **Bagikan WhatsApp**: isi nomor tujuan (08xx otomatis jadi 628xx), WhatsApp terbuka otomatis dengan pesan + tautan surat (`surat.php?t=...`) yang bisa dibuka/dicetak/diunduh penerima.
- Konten: berita, galeri, personel & biodata, pos pemadam, laporan warga (balas via WhatsApp), pengguna & peran, pengaturan instansi/kop/logo/format nomor, log aktivitas.

## Penting: data contoh
Nama pejabat, alamat, nomor telepon, jumlah personel/armada, sejarah, dan seluruh surat dalam database adalah **data contoh**. Ganti di **Admin → Pengaturan** dan **Personel**. Nama instansi pada kop (Satpol PP dan Damkar) juga dapat diubah di Pengaturan. Nomor darurat 113 / 112 adalah nomor nasional.

## Catatan teknis
- Impor `.xlsx` memakai SheetJS dari CDN, dengan pembaca cadangan bawaan jika CDN tidak termuat. `.csv` selalu didukung. Grafik memakai Chart.js (CDN) dan font Google Fonts, jadi perlu internet saat dibuka.
- Logo pada file Word diambil lewat alamat web absolut; di `localhost` gambar logo bisa tidak muncul saat Word dibuka di komputer lain. Setelah website online, logo ikut tampil.
- Tautan WhatsApp hanya berfungsi bila website dapat diakses online oleh penerima (bukan `localhost`).
- Keamanan: password di-hash (bcrypt), query terparameter (PDO), token CSRF, validasi unggahan, pembatasan percobaan login, honeypot & pembatas laporan publik. Aktifkan HTTPS di server produksi.
