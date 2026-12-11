# Struktur organisasi gabungan Satpol PP + Damkar

## Berkas baru / diubah
- `portal/bagan.php`        : data bagan (templat, validasi, simpan ke tabel `settings` kunci `portal_bagan`, render publik)
- `assets/bagan.js`         : penggambar bagan (dipakai publik dan admin)
- `assets/bagan.css`        : gaya kotak & garis (pita biru, kolom kuning/jingga, area krem)
- `admin/struktur.php`      : editor bagan (satu untuk dua satuan)
- `admin/assets/bagan-editor.js|css` : logika & tampilan editor
- `struktur.php`, `profil.php` : pakai bagan gabungan, tanpa foto
- `admin/_nav.php`, `admin/index.php`, `admin/personel.php`, `portal/layout.php` : tautan ke editor baru

## Pakai editor (Admin > Struktur organisasi)
- Seret kotak = pindah letak. Pegangan kuning sudut kanan bawah = ubah ukuran.
- Klik kotak = ubah jabatan, nama, keterangan, gaya, atasan, X/Y/lebar/tinggi.
- Shift+klik = pilih banyak, lalu ratakan / samakan jarak / samakan ukuran.
- "Hubungkan garis" (atau tombol C) = klik kotak asal lalu tujuan. Klik garis untuk ganti jenis
  (pelaporan, pengawasan, komunikasi, koordinasi) dan seret bulatan untuk geser belokan.
- Tab "Daftar kelas" = tambah, cari, ubah cepat, hapus.
- Tab "Pengaturan" = judul, ukuran kanvas, cadangan JSON, templat awal.
- Ctrl+Z / Ctrl+Y urung-ulang, Ctrl+D duplikat, Delete hapus, Ctrl+S simpan.
- Tidak perlu SQL baru: memakai tabel `settings` yang sudah ada (MySQL Satpol PP atau SQLite cadangan).

Catatan: susunan awal adalah templat. Sesuaikan dengan Perbup SOTK yang berlaku.
