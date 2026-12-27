# Website Terpadu Satpol PP, Damkar, dan Aslinmas Kabupaten Majalengka

**Satu situs, satu panel admin.** Pengunjung dan administrator menggunakan portal utama yang sama.
Halaman beranda lama di folder `damkar/` dan `satpolpp/` hanya melakukan **pengalihan otomatis** ke portal utama;
modul internal tetap berada di domain dan instalasi yang sama.

## Halaman publik (semua di root)
| Halaman | Isi |
|---|---|
| `index.php` | Beranda, statistik gabungan, layanan, berita terbaru |
| `profil.php` | Visi, misi, tugas pokok kedua unit + **Struktur Organisasi** (pimpinan, pejabat struktural, dan personel sudah menyatu di sini; ada filter Semua / Satpol PP / Damkar) |
| `lapor.php` | Rute formulir pengaduan Satpol PP lama dinonaktifkan dan diarahkan ke halaman kontak/layanan. Pelacakan tiket yang masih aktif hanya untuk laporan kejadian Damkar (kode DMK-…). |
| `kirim_surat.php` | Kirim surat online, pilih unit tujuan (nomor pelacakan SM-… / SMP-…) |
| `lacak.php` | Lacak tiket laporan kejadian Damkar |
| `layanan.php` | Daftar layanan + pos pemadam |
| `berita.php` | Daftar dan detail berita gabungan |
| `galeri.php`, `kontak.php` | Galeri kegiatan; kontak kedua unit |
| `masuk.php` | Pengalihan ke satu pintu Administrator Website terpadu |

## Panel administrator terpadu

- Satu halaman masuk: `/admin/login.php` (tautan menu **Administrator** dan `/masuk.php` mengarah ke halaman ini).
- Gunakan akun berperan **admin** yang telah terdaftar di database Satpol PP atau Damkar. Akun operator/staf tidak dapat membuka panel utama.
- Setelah masuk, dashboard utama menampilkan dua unit pengelolaan: **Satpol PP** dan **Pemadam Kebakaran**.
- Modul pengaduan warga Satpol PP tidak lagi tersedia pada dashboard, navigasi publik, atau rute lama; rute admin lamanya diarahkan kembali ke dashboard.
- Pengelolaan **Data Anggota**, **Struktur Organisasi**, dan **Pengaturan** untuk kedua unit tersedia dari panel terpadu pada domain yang sama.
- Modul berita, galeri, laporan kejadian Damkar, agenda, CCTV, survei, dan persuratan yang masih digunakan tetap dipertahankan.
- Modul persuratan tidak ditampilkan pada dashboard terpadu. Saat sesi Administrator Website aktif, halaman persuratan lama dialihkan kembali ke dashboard. File, database, dan arsip lama tetap dipertahankan.
- Profil Aslinmas/Linmas dikelola dari `/admin/linmas.php` dan disimpan pada tabel `settings` database Satpol PP.

Situs publik tetap membaca data dari database kedua unit. Perubahan berita, galeri, anggota, struktur organisasi, profil/kontak, dan tautan media sosial akan tampil pada portal sesuai modulnya.

## Cara pasang
1. Salin seluruh folder ke `htdocs` / `public_html` (boleh di subfolder, alamat dideteksi otomatis).
2. **Damkar**: impor `damkar/database.sql` lewat phpMyAdmin; cek `damkar/config/config.php`.
3. **Satpol PP**: bila baru, buka `/satpolpp/install.php`. Bila sudah pernah dipasang, `config.local.php` dan `storage/` bawaan ZIP sudah ada. Hapus `install.php` setelah selesai.
4. Buka `/` untuk melihat portal gabungan.

Kebutuhan: PHP 8.1+, pdo_mysql (atau pdo_sqlite), mbstring, zip, dom, simplexml, fileinfo.
Folder `satpolpp/uploads`, `satpolpp/storage`, dan `damkar/uploads` harus dapat ditulis.

## Cara kerja
- Situs publik membaca **dan menulis** langsung ke database kedua unit memakai konfigurasi yang sudah ada
  (`satpolpp/config.local.php` dan `damkar/config/config.php`), jadi tidak ada konfigurasi ganda.
- Formulir aktif yang masih digunakan dilindungi token CSRF; fitur pengaduan warga Satpol PP telah dinonaktifkan dari antarmuka.
- Bila salah satu database belum siap, portal tetap dapat menampilkan bagian yang datanya tersedia.
- Kolom `tracking` pada tabel `surat_masuk` Satpol PP dibuat otomatis saat surat online pertama dikirim.
- Berkas surat Damkar disimpan di `damkar/uploads/surat/`; berkas surat Satpol PP di `satpolpp/storage/private/surat/`.
- Tabel dan berkas pengaduan Satpol PP lama tidak dihapus agar riwayat/database dan kompatibilitas tetap terjaga.

## Catatan
- File lama Damkar (`buat-surat.php`, `surat-masuk.php`, `detail-surat.php`, `agenda.php`, `actions/`, `config/database.php`)
  adalah sisa versi SQLite lama dan tidak dipakai versi sekarang; dibiarkan agar tidak mengubah apa pun.
- Nginx: tambahkan aturan `deny` untuk `/satpolpp/storage`, `/satpolpp/includes`, `/portal`, `config.local.php`,
  serta larang eksekusi PHP di folder `uploads`.
- Aktifkan HTTPS di server produksi (lihat komentar di `.htaccess`).

## Pembaruan beranda (konsep sinematik)
- Hero menampilkan tiga karakter: Satpol PP, Damkar, dan Linmas. Aset maskot transparan tersedia pada `assets/img/maskot-tiga.webp` (salinan PNG juga disertakan).
- Kartu nomor darurat dan status siaga berada di kolom teks hero, terpisah dari gambar karakter agar tidak menutupi maskot atau tombol utama.
- Video sambutan ditempatkan tepat setelah hero dan membesar ketika halaman digulir. Paket ini belum berisi rekaman sambutan; letakkan `sambutan.mp4` (opsional `sambutan.webm` dan `poster.jpg`) di `assets/video/` agar video aktual diputar. Tanpa file video, area tersebut menampilkan animasi visual bawaan. Lihat `assets/video/README.txt`.
- Animasi menggunakan GSAP + ScrollTrigger untuk judul perkata, Motion untuk kartu, Lenis untuk smooth scroll, dan Vanta.js NET pada hero dengan warna navy-emas. Lottie tidak ditambahkan karena tidak ada animasi Lottie khusus yang dibutuhkan.
- **Cuaca** (chip di navigasi): `cuaca.php` memakai BMKG (kode desa `CUACA_ADM4`) dengan cadangan Open-Meteo. Ubah lokasi di bagian atas `cuaca.php`. Folder `portal/cache` harus dapat ditulis; server butuh akses keluar ke api.bmkg.go.id / api.open-meteo.com.
- File beranda utama: `assets/home.css`, `assets/home.js`, `portal/layout.php`, dan `index.php`. Navigasi/footer di `portal/layout.php` berlaku untuk semua halaman portal.

## Pembaruan panel administrator terpadu

Tidak ada akun bawaan. Untuk membuat administrator pertama:

1. Di server, buat berkas `portal/data/SETUP-TOKEN.txt` berisi satu kode acak panjang (minimal 20 karakter).
2. Buka `/admin/setup.php`, masukkan kode itu, lalu isi nama, username, dan kata sandi (minimal 12 karakter).
3. Berkas kode dihapus otomatis setelah akun dibuat. Halaman setup tertutup begitu ada akun.

Masuk lewat `/masuk.php` dengan **NIP/NIS dikosongkan**. Akun lain dikelola di **Akun administrator**.
Instalasi lama yang masih memakai kata sandi bawaan lama akan dipaksa mengganti kata sandi saat masuk berikutnya.
Pendaftaran akun anggota mandiri ditutup (`PORTAL_DAFTAR_TERBUKA`) sampai ada alur persetujuan admin.

## Mengubah bagan organisasi

Buka **Panel Admin → Struktur Organisasi**. Pilih tab **Satpol PP** atau **Pemadam Kebakaran**. Di halaman tersebut, admin dapat mengubah judul pimpinan, menambah/menghapus cabang, mengubah nama bidang, dan menulis jabatan bawahan. Format jabatan bawahan satu baris per item:

`Nama jabatan :: kata kunci personel`

Bagian setelah `::` dipakai untuk mencocokkan jabatan pada menu **Data Anggota**. Pisahkan beberapa kata kunci dengan titik koma. Nama, foto, jabatan, dan biodata pejabat dikelola dari Data Anggota, sehingga bagan menggunakan data yang sama. Susunan awal adalah template yang harus diverifikasi dan disesuaikan dengan SOTK resmi Kabupaten Majalengka.

## Pengaturan kontak dan media sosial

Kontak, email, telepon, WhatsApp, alamat, jam layanan, dan profil Satpol PP/Damkar diperbarui melalui **Panel Admin → Pengaturan**. Tautan Facebook, Instagram, YouTube, dan X/Twitter diperbarui melalui tab **Media Sosial**.
