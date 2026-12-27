# Panduan perubahan portal terpadu Satpol PP & Damkar

## Alur admin

- Masuk melalui `/masuk.php` atau `/admin/login.php`; dashboard utama berada di `/admin/`.
- Kelola anggota Satpol PP atau Damkar melalui **Data Anggota** (`/admin/personel.php`). Form mendukung foto JPG/JPEG/PNG/WebP maksimal 3 MB, nama lengkap, NIP/NRP, jabatan, bidang/kelompok, pangkat, pendidikan, tanggal/tempat lahir, kontak, alamat, dan biodata sesuai kolom database unit.
- Kelola bagan melalui **Struktur Organisasi** (`/admin/struktur.php`). Pilih Satpol PP atau Damkar, lalu atur pimpinan, bidang/cabang, dan jabatan bawahan. Pratinjau bagan berubah langsung saat data diedit. Gunakan `Nama jabatan :: kata kunci` satu baris per jabatan bawahan. Cocokkan kata kunci dengan kolom jabatan/bidang anggota.
- Kelola publikasi dari **Ruang Redaksi** (`/admin/berita.php?unit=satpolpp` atau `?unit=damkar`). Kedua satuan memakai satu editor dan satu halaman admin; tautan artikel selalu mengarah ke `/berita.php` pada portal utama. Rute berita admin lama di `/satpolpp/admin/berita.php` dan `/damkar/admin/berita.php` dialihkan ke ruang redaksi pusat.
- Editor naskah menyediakan gaya judul/paragraf, jenis dan ukuran huruf, tebal/miring/garis bawah/coret, warna teks dan sorotan, perataan, daftar, inden, tautan, gambar dalam isi, gambar utama, tabel, kutipan, HTML sumber, cari/ganti, hitung kata, pratinjau, layar penuh, draf, terbit, dan tanggal publikasi.
- Kelola alamat, nomor telepon, email, WhatsApp, jam layanan, dan profil masing-masing unit melalui **Pengaturan** (`/admin/pengaturan.php`). Tab **Media Sosial** mengelola Facebook, Instagram, YouTube, dan X/Twitter.
- Struktur organisasi tersimpan pada pengaturan portal (`portal_org_satpolpp` dan `portal_org_damkar`) di database Satpol PP atau pada SQLite cadangan portal jika tersedia. Data anggota tetap disimpan pada tabel `personel` masing-masing database.

## Pengaduan dan rute lama

Antarmuka pengaduan warga Satpol PP di dashboard, navigasi, pencarian, dan halaman publik telah dinonaktifkan. `/satpolpp/admin/pengaduan.php` kembali ke dashboard terpadu; `/satpolpp/pengaduan.php` mengarahkan pengunjung ke halaman layanan/kontak. Pelacakan tiket Damkar menggunakan kode `DMK-`. Tabel/kolom dan arsip lama tidak dihapus, sehingga pembaruan ini tidak memusnahkan riwayat data.

## Pembaruan pada instalasi yang sudah ada

1. Buat cadangan database Satpol PP dan Damkar, serta folder `satpolpp/uploads/`, `satpolpp/storage/`, dan `damkar/uploads/`.
2. Ekstrak paket dan timpa file aplikasi yang diperbarui pada folder instalasi yang sama. Tetap gunakan satu domain dan satu document root.
3. **Jangan hapus atau timpa file konfigurasi lokal**, khususnya `satpolpp/config.local.php`, `damkar/config/config.php`, serta direktori penyimpanan dan unggahan di atas.
4. Pastikan PHP 8.1+, `pdo_mysql` atau `pdo_sqlite`, `mbstring`, dan `fileinfo` tersedia. Folder unggahan harus dapat ditulis oleh proses PHP.
5. Masuk ke dashboard dan periksa koneksi database dari menu **Cek & Perbaiki** sebelum mengubah data.

## Kompatibilitas dan verifikasi

Tidak ada tabel database atau direktori dependensi/plugin lama yang dihapus. CRUD berita menggunakan tabel `berita` yang sudah ada pada tiap database; struktur tetap menggunakan tabel `settings`. Tidak ada migrasi skema. Editor menggunakan JavaScript bawaan portal dan tidak menambah ketergantungan CDN WYSIWYG baru. Seluruh file PHP dalam paket diperiksa dengan `php -l`. Uji simpan langsung ke database belum dapat dijalankan di lingkungan pengembangan ini karena tidak tersedia driver PDO; lakukan uji simpan satu anggota dan satu pengaturan setelah paket dipasang pada server yang memiliki driver database.
