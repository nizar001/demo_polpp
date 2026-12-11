# SI-PRAJA — Website & Sistem Persuratan Satpol PP Kabupaten Majalengka

PHP native (8.1+) · MySQL/MariaDB atau SQLite · tanpa framework, tanpa Composer.

## Cara pasang (XAMPP / Laragon / hosting)
Untuk memperbarui instalasi yang sudah berjalan, ekstrak ZIP ke folder website yang sama dan izinkan penggantian file. Jangan hapus `config.local.php`, `storage/`, atau `uploads/` karena dapat berisi koneksi database dan data lokal. Versi aset saat ini `1.0.2` agar browser memuat ulang CSS/JavaScript terbaru.

1. Salin folder ini ke `htdocs/satpolpp` (atau `public_html`).
2. Buka `http://localhost/satpolpp/install.php` → ikuti 3 langkah (cek server, database, akun admin).
   - Pilih **MySQL** untuk pemakaian sungguhan, atau **SQLite** untuk mencoba tanpa MySQL.
   - Centang "data contoh" jika ingin langsung mencoba; hapus nanti lewat Pengaturan → Kosongkan data.
3. **Hapus `install.php`** setelah selesai. Masuk lewat `/login.php`.

Ekstensi PHP: pdo_mysql (atau pdo_sqlite), zip, mbstring, dom, simplexml, gd (opsional).
Folder `uploads/` dan `storage/` harus bisa ditulis.

## Fitur
- **Website publik**: modul lama SI-PRAJA; pada paket portal terpadu, halaman publik Satpol PP dialihkan ke situs utama Majalengka. Fitur pengaduan warga Satpol PP tidak lagi tersedia di portal.
- **Surat masuk**: nomor agenda otomatis, unggah scan, disposisi, status, arsip.
- **Surat keluar / Buat Surat**: editor lembar A4 dengan kop, template, kolom `{{...}}` terisi otomatis,
  tombol **+ Logo** (pilih/unggah, seret, atur ukuran & posisi), cetak langsung / simpan PDF,
  unduh **Word (.docx)**, bagikan **WhatsApp** (isi nomor → WhatsApp terbuka dengan tautan surat).
- **Mail merge Word × Excel**: template sistem atau file .docx sendiri + Excel/CSV → cetak massal, ZIP Word, atau simpan ke Surat Keluar.
- **Disposisi** + lembar disposisi cetak, **Arsip** dengan ekspor Excel, **Laporan & statistik**, **Personel** (impor/ekspor Excel).
- **Pengguna & peran** (Administrator, Operator, Pimpinan, Staf), log aktivitas, cadangan data (ZIP), mode gelap.

## Keamanan
- Kata sandi di-hash, akun terkunci 5 menit setelah 5 kali salah, perlindungan CSRF, isi surat dibersihkan (anti-XSS).
- Berkas surat masuk disimpan di `storage/private` dan hanya dibuka lewat login. Arsip pengaduan historis yang mungkin masih tersimpan tidak dihapus oleh pembaruan portal.
- Apache: `.htaccess` sudah menutup `config.local.php`, `storage/`, `includes/`.
  **Nginx**: tambahkan aturan `deny` untuk `/storage`, `/includes`, `config.local.php`, dan larang eksekusi PHP di `/uploads`.
- Aktifkan HTTPS di server produksi (lihat komentar di `.htaccess`).

## Pembaruan: verifikasi NIK pelapor, editor surat, tampilan

**Verifikasi KTP pegawai** (`includes/nik.php`, `login.php`)
- Halaman login punya tab "Masuk" dan "Verifikasi KTP". Pegawai dapat mengunggah foto KTP (JPG/PNG/WEBP); Tesseract.js membaca NIK, nama, alamat, serta tempat lahir di browser. Hasilnya diteruskan ke formulir agar bisa diperiksa/dikoreksi. Tanggal lahir dan jenis kelamin juga diperiksa terhadap pola NIK.
- Foto KTP tidak diunggah atau disimpan oleh aplikasi. Mesin OCR dan data bahasa dimuat dari CDN saat dipakai, sehingga proses pembacaan membutuhkan koneksi internet. Jika OCR gagal, kolom tetap dapat diisi secara manual.
- Akun baru berstatus *menunggu persetujuan* sampai administrator menekan "Setujui" di menu Pengguna. Masuk dapat memakai nama pengguna **atau NIK**, selalu dengan kata sandi. Pegawai lama dapat memindai KTP lewat menu Akun saya (Pengaturan).
- Pemeriksaan lokal hanya mengecek format NIK dan membaca tulisan di foto; itu **bukan** bukti keaslian KTP atau status NIK pada Dukcapil. NIK disimpan hanya sebagai sidik HMAC + versi tersamar. Percobaan salah dibatasi 8x / 15 menit per IP.
- Untuk memastikan NIK terdaftar dan mengambil data resmi, dibutuhkan akses resmi Dukcapil. Tambahkan di `config.local.php`:
  `'nik_api' => ['url' => 'https://.../verifikasi', 'key' => 'TOKEN']`
  Kontrak: POST `{"nik":"..."}` → `{"valid":true,"nama":"...","alamat":"...","tempat_lahir":"..."}`.
- Fitur pengaduan warga pada antarmuka portal telah dinonaktifkan; tabel dan arsip lama tetap dipertahankan untuk kompatibilitas.

**Editor surat**: tampilan ala Word (ribbon, penggaris, lembar A4 berhalaman otomatis, zoom, hitung halaman/kata). Margin A4 3 cm kiri, 2 cm lainnya; sama pada cetak dan Word. Template bawaan diganti ke susunan surat dinas resmi (Surat Dinas Umum, Undangan, Surat Perintah Tugas, Teguran/Peringatan). Template lama yang belum pernah Anda ubah diganti otomatis; yang sudah diubah dibiarkan.
