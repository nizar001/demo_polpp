# DESIGN.md · Portal Satpol PP, Damkar, dan Linmas Majalengka

Arah: resmi, tenang, mudah dipakai warga. Dasar: gaya yang sudah ada, foto contoh nav DLH Jabar,
dan contoh tombol sosmed dari pemilik. Tidak dibandingkan dengan situs lain (UXKIN tidak tersambung).

## Warna
| Token | Nilai | Peran |
|---|---|---|
| --navy / --navy2 | #0c2347 / #143a73 | Identitas, latar foto, tombol survei |
| --accent | #0071e3 | Tombol utama dan tautan |
| --hd-gold | #f5c94f | Garis fokus keyboard |
| --red | #d12b20 | Damkar dan darurat saja |
| --text / --muted | #1d1d1f / #6e6e73 | Teks utama / pendukung |
| --paper / --white | #f5f5f7 / #fff | Latar |
| --glass | rgba(10,18,32,.42) | Nav di atas foto |
| --glass-solid | rgba(10,18,32,.82) | Nav saat digulir atau tanpa foto |
| --foto-gelap | .56 | Lapisan gelap foto beranda agar teks putih terbaca |
| --sos-bg | #000 | Tombol media sosial |

## Huruf
Inter. Isi 17px / 1.55. Judul beranda besar, tebal 700. Menu 14.5px, 400.

## Jarak dan bentuk
Kelipatan 4px. Lebar konten maks 1280px. Radius: pil 999px (menu, tombol), 16px (nav), 22px (kartu).
Bayangan hanya pada elemen melayang.

## Komponen
- Nav: bilah kaca, menu putih, aktif/hover berupa pil putih tipis.
- Kiri bawah: aksesibilitas (atas, ikon orang rentang tangan, biru), survei (bawah, ikon papan + pensil, navy). Bulat 52px (HP 46px).
- Panel aksesibilitas: putih, kepala navy, aksen biru, tanpa blur/filter agar ringan (assets/ax-premium.css).
- Kanan tengah: Facebook, Twitter, YouTube, Instagram, beranda. Lingkaran 48px (HP 36px).
- Survei: satu saja, Google Form (SURVEI_FORM_URL di portal/fitur.php).
- Tombol: utama biru penuh, kedua garis tepi. Semua punya garis fokus.

## Gambar dan ikon
Foto kantor (assets/img/kantor.jpg), di beranda memutih ke bawah. Ikon garis buatan proyek;
ikon sosmed dari Bootstrap Icons (CDN).

## Aturan
Portal tidak menaut ke website resmi Satpol PP atau Damkar Majalengka.
