<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_login();
admin_header('Panduan', 'panduan.php');
page_head('Panduan singkat', 'Semua yang perlu diketahui untuk mulai bekerja, tanpa perlu membaca buku panjang.');
$g = [
    ['Mencatat surat masuk', 'inbox', ['Buka <b>Surat Masuk</b> → <b>Catat surat masuk</b>.', 'Isi nomor surat, pengirim, perihal. Nomor agenda dibuat otomatis.', 'Unggah hasil scan (PDF/foto) agar surat bisa dibuka kapan saja.', 'Dari halaman detail, klik <b>Disposisikan</b> untuk meneruskan ke pegawai.']],
    ['Membuat surat keluar', 'edit', ['Buka <b>Buat Surat</b>, pilih template di kiri atas.', 'Isi Perihal dan Tujuan di panel kiri, lembar surat otomatis ikut terisi. Klik langsung di lembar untuk mengubah teks.', '<b>Logo:</b> klik tombol <b>+ Logo</b> di kanan atas lembar, pilih atau unggah logo. Seret logo untuk memindah, geser slider untuk mengubah ukuran, atau pakai tombol Kiri/Kanan.', '<b>Cetak</b> langsung dari tombol Cetak (pilih “Simpan sebagai PDF” untuk PDF). <b>Word</b> mengunduh berkas yang bisa dibuka di Microsoft Word.', '<b>WhatsApp:</b> isi nomor tujuan, sistem menyimpan surat lalu membuka WhatsApp dengan pesan dan tautan surat.']],
    ['Mail merge Word × Excel', 'table', ['Buka <b>Mail Merge</b>. Pilih template di sistem, atau unggah file Word (.docx) Anda sendiri.', 'Pada template tulis penanda seperti <code>{{nama}}</code>, pada Excel buat kolom berjudul <b>Nama</b>.', 'Unduh “contoh Excel” agar judul kolom langsung cocok.', 'Hasil bisa dicetak sekaligus, diunduh ZIP Word, atau disimpan ke Surat Keluar dengan nomor berurutan.']],
    ['Disposisi', 'share', ['Pimpinan/operator membuat disposisi dari detail surat masuk.', 'Penerima melihatnya di <b>Disposisi → Untuk saya</b> (juga muncul di lonceng).', 'Setelah selesai, isi laporan singkat lalu klik <b>Selesaikan</b>. Bila semua disposisi surat selesai, status surat ikut selesai.']],
    ['Keamanan & cadangan', 'shield', ['Gunakan kata sandi unik minimal 8 karakter dan ganti kata sandi bawaan.', 'Akun terkunci 5 menit setelah 5 kali salah masuk.', 'Administrator dapat mengunduh <b>cadangan</b> di Pengaturan. Lakukan rutin.', 'Hapus berkas <code>install.php</code> dari server setelah pemasangan.']],
];
?>
<div class="grid g2"><?php foreach ($g as [$t, $ic, $steps]): ?><div class="card"><div class="card-h"><h3 style="display:flex;gap:10px;align-items:center"><span class="stat-ic ic-blue" style="width:38px;height:38px;border-radius:11px"><?= icon($ic, 20) ?></span><?= e($t) ?></h3></div>
  <ol style="margin:0;padding-left:20px;display:grid;gap:8px;color:var(--ink2)"><?php foreach ($steps as $s): ?><li><?= $s ?></li><?php endforeach; ?></ol></div><?php endforeach; ?></div>
<div class="card mt"><div class="card-h"><h3>Pintasan keyboard</h3></div><div class="row-flex"><span class="chip"><code>/</code> cari di mana saja</span><span class="chip"><code>Ctrl</code>+<code>S</code> simpan surat</span><span class="chip"><code>Ctrl</code>+<code>B</code> / <code>I</code> / <code>U</code> tebal, miring, garis bawah</span><span class="chip"><code>←↑→↓</code> geser logo terpilih (Shift = lebih jauh)</span></div></div>
<?php admin_footer();
