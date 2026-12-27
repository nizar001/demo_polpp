# Kartu biodata di bagan struktur (V2: semua kotak bisa diklik)

## Yang diperbaiki
Dulu kotak hanya bisa diklik kalau ada data personel yang namanya cocok. Kalau tidak cocok, klik tidak terjadi.
Sekarang SEMUA kotak bagan (biru, putih, kuning, jingga, hijau) membuka kartu biodata. Kotak yang datanya belum diisi
membuka kartu kosong berisi jabatan, dengan tulisan "Belum diisi" pada nama.
Update: yang bisa diklik = Kepala Satuan, kepala bidang, kepala seksi, subbagian dan bawahannya. Mati: Sekretaris, judul Bidang Satpol PP, judul Bidang Pemadam, kuning, jingga, hijau, area, legenda, catatan.

## Admin > Data kartu biodata (CRUD)
- Daftar: semua kotak, filter Satpol PP / Damkar / Belum diisi. Tombol Lihat, Isi/Ubah, Hapus.
- Tambah / Ubah: nama, tempat dan tanggal lahir, NIP/NIK, jabatan, status pernikahan, alamat, foto, tema (Satpol PP / Damkar).
  Pratinjau kartu langsung berubah saat mengetik.
- "Isi cepat dari Data personel": salin data anggota lalu sunting sebelum simpan.
- Hapus: kartu kembali kosong, kotak tetap bisa diklik. Foto lama ikut terhapus.
- Jabatan kosong = pakai tulisan kotak. Alamat kosong = alamat kantor satuan (isi di Tampilan kartu). Jangan isi alamat rumah.

## Admin > Tampilan kartu
Judul, logo, foto latar kantor, motto, dan baris yang tampil. Latar bawaan: assets/img/kta-latar-kantor.jpg (foto kantor).

## Urutan sumber data kartu
1. Data kartu dari admin (kunci = id kotak)  2. Data personel yang cocok  3. Kartu kosong berisi jabatan

## Berkas
Baru: admin/kartu.php, admin/assets/kartu.css. Diubah: portal/kta.php, portal/bagan.php, assets/kta.js, assets/bagan.js,
admin/_nav.php, admin/_lib.php, admin/kta.php. Tidak perlu SQL baru (tabel settings, kunci kta_kartu). Foto: satpolpp/uploads/kartu/.

## Perbaikan V3
- Titik oren berkedip di kotak bagan dihapus.
- Kartu selalu menampilkan 6 baris (Nama, TTL, NIP/NIK, Alamat, Status, Jabatan). Data yang belum diisi tampil "-". Alamat otomatis alamat kantor (menu Kontak).
- Logo kartu: Majalengka, Satpol PP, Damkar (assets/img/kta-logo-*.png), latar transparan tanpa garis tepi. Bila logo lama tersimpan di Tampilan kartu, centang "Kembalikan ke bawaan".
- Menu admin Profil Linmas kini menyala di menu yang benar.
