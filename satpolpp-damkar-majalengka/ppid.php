<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
require __DIR__ . '/portal/dokumen.php';

$h = p_in('h', 'get');
if (in_array($h, ['logo', 'sejarah', 'tugas'], true)) { header('Location: ' . purl('tentang.php?h=' . $h), true, 301); exit; }
$judulHal = ['informasi' => 'Informasi publik', 'permohonan' => 'Permohonan informasi', 'keberatan' => 'Keberatan atas permohonan', 'regulasi' => 'Regulasi', 'faq' => 'Tanya jawab', 'profil' => 'Profil PPID'];
if (!isset($judulHal[$h])) $h = '';
$dok = ($id = (int)p_in('dok', 'get')) > 0 ? dok_ambil($id) : null;
if ($dok) { $h = 'informasi'; dok_hitung($id, 'dilihat'); }

$set = p_data()['sp'];
$isi = static fn(string $k): string => trim((string)($set['ppid_' . $k] ?? ''));
$wa = preg_replace('/\D+/', '', $isi('wa'));
if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
$waLink = static function (string $pesan) use ($wa): string {
    $dasar = $wa !== '' ? 'https://wa.me/' . $wa : p_cs_wa('satpolpp');
    return $dasar . (str_contains($dasar, '?') ? '&' : '?') . 'text=' . rawurlencode($pesan);
};
$url = static fn(string $s = ''): string => purl('ppid.php' . $s);
$baris = static function (array $rows, string $angka = '', string $kosong = 'Belum ada dokumen.') use ($url): void {
    if (!$rows) { echo '<p class="dok-kosong">' . e($kosong) . '</p>'; return; }
    echo '<ul class="dok-list" data-stagger>';
    foreach ($rows as $d) {
        echo '<li><a href="' . e($url('?dok=' . (int)$d['id'])) . '"><b>' . e($d['judul']) . '</b><span>' . e(DOK_KATEGORI[$d['kategori']][0] ?? '') . ', ' . (int)$d['tahun']
           . ($angka !== '' ? ', ' . (int)$d[$angka] . ' kali ' . $angka : '') . '</span></a></li>';
    }
    echo '</ul>';
};
$faqBaku = "Apa itu PPID?|Pejabat Pengelola Informasi dan Dokumentasi adalah pejabat yang bertanggung jawab menyimpan, mendokumentasikan, menyediakan, dan melayani informasi di badan publik.\nBerapa lama permohonan dijawab?|Pemberitahuan tertulis diberikan paling lambat 10 hari kerja sejak permintaan diterima, dan dapat diperpanjang paling lama 7 hari kerja.\nBagaimana bila permohonan ditolak?|Ajukan keberatan tertulis kepada atasan PPID paling lambat 30 hari kerja setelah alasan keberatan ditemukan.";
$faq = static function (string $teks): void {
    foreach (p_lines($teks) as $b) { [$t, $j] = array_pad(explode('|', $b, 2), 2, ''); echo '<details class="faq"><summary>' . e(trim($t)) . '</summary><p>' . e(trim($j)) . '</p></details>'; }
};

portal_header(($dok ? $dok['judul'] : ($judulHal[$h] ?? 'PPID')) . ' · PPID', 'ppid', ['css' => ['assets/baru.css', 'assets/ppid.css'], 'js' => ['assets/baru.js']]);
$angka = dok_angka();
$q = trim(p_in('q', 'get'));
?>
<section class="pp-hero<?= $h === '' ? ' pp-besar' : '' ?>"><div class="wrap">
  <h1><?= $h === '' ? 'Pejabat Pengelola Informasi dan Dokumentasi' : e($judulHal[$h]) ?></h1>
  <p>Satuan Polisi Pamong Praja dan Pemadam Kebakaran Kabupaten Majalengka</p>
  <form class="pp-cari" action="<?= e($url()) ?>" method="get" role="search">
    <input type="hidden" name="h" value="informasi">
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari dokumen, misalnya laporan kinerja" aria-label="Cari dokumen">
    <button>Cari</button>
  </form>
  <?php if ($h === ''): ?>
  <dl class="pp-angka">
    <div><dt>Dokumen</dt><dd><?= number_format($angka['total'], 0, ',', '.') ?></dd></div>
    <div><dt>Kali dilihat</dt><dd><?= number_format($angka['dilihat'], 0, ',', '.') ?></dd></div>
    <div><dt>Kali diunduh</dt><dd><?= number_format($angka['diunduh'], 0, ',', '.') ?></dd></div>
  </dl>
  <?php endif; ?>
</div></section>
<nav class="pp-nav" aria-label="Menu PPID"><div class="wrap">
  <?php foreach (['' => 'Beranda PPID'] + $judulHal as $k => $n): ?><a href="<?= e($url($k !== '' ? '?h=' . $k : '')) ?>"<?= $k === $h ? ' aria-current="page"' : '' ?>><?= e($n) ?></a><?php endforeach; ?>
</div></nav>
<div class="pp-isi"><div class="wrap">

<?php if ($h === ''): ?>
  <section>
    <h2>Informasi publik</h2>
    <div class="pp-map" data-stagger>
      <?php foreach (DOK_KATEGORI as $k => [$n, $ket]): if ($k === 'regulasi') continue; ?>
        <a href="<?= e($url('?h=informasi&k=' . $k)) ?>"><h3><?= e($n) ?></h3><p><?= e($ket) ?></p><strong><?= (int)$angka['kategori'][$k] ?> dokumen</strong></a>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="pp-tiga">
    <div><h2>Terbaru</h2><?php $baris(dok_cari('', '', 'baru', 4)[0]); ?></div>
    <div><h2>Sering dilihat</h2><?php $baris(array_values(array_filter(dok_cari('', '', 'dilihat', 4)[0], static fn($d) => $d['dilihat'] > 0)), 'dilihat', 'Belum ada yang dilihat.'); ?></div>
    <div><h2>Sering diunduh</h2><?php $baris(array_values(array_filter(dok_cari('', '', 'diunduh', 4)[0], static fn($d) => $d['diunduh'] > 0)), 'diunduh', 'Belum ada yang diunduh.'); ?></div>
  </section>
  <section class="pp-minta">
    <div><h2>Butuh informasi yang belum ada di sini?</h2><p>Ajukan permohonan. Pemberitahuan tertulis diberikan paling lambat 10 hari kerja.</p></div>
    <a class="pp-tombol" href="<?= e($url('?h=permohonan')) ?>">Ajukan permohonan</a>
  </section>

<?php elseif ($dok): ?>
  <article class="pp-kartu">
    <h2><?= e($dok['judul']) ?></h2>
    <p class="pp-meta"><?= e(DOK_KATEGORI[$dok['kategori']][0]) ?>, tahun <?= (int)$dok['tahun'] ?></p>
    <?php if (trim((string)$dok['ringkas']) !== ''): ?><p><?= nl2br(e($dok['ringkas'])) ?></p><?php endif; ?>
    <?php if (dok_berkas($dok) !== ''): ?><a class="pp-tombol" href="<?= e(purl('ppid-unduh.php?id=' . (int)$dok['id'])) ?>">Unduh PDF (<?= number_format($dok['ukuran'] / 1048576, 1, ',', '.') ?> MB)</a>
    <?php else: ?><p class="dok-kosong">Dokumen ini tidak disediakan untuk diunduh.</p><?php endif; ?>
    <p><a href="<?= e($url('?h=informasi')) ?>">Kembali ke daftar informasi</a></p>
  </article>

<?php elseif ($h === 'informasi' || $h === 'regulasi'):
    $k = $h === 'regulasi' ? 'regulasi' : p_in('k', 'get'); if (!isset(DOK_KATEGORI[$k])) $k = '';
    $hal = max(1, (int)p_in('p', 'get')); [$rows, $n] = dok_cari($q, $k, 'baru', 10, $hal); $akhir = max(1, (int)ceil($n / 10)); ?>
  <?php if ($h === 'regulasi'): ?>
    <ul class="pp-atur">
      <li><a href="https://jdih.kemenkeu.go.id/fulltext/2008/14TAHUN2008UU.htm" target="_blank" rel="noopener noreferrer">UU 14 Tahun 2008 tentang Keterbukaan Informasi Publik</a></li>
      <li>PP 61 Tahun 2010 tentang Pelaksanaan UU 14 Tahun 2008</li>
      <li>Peraturan Komisi Informasi 1 Tahun 2021 tentang Standar Layanan Informasi Publik</li>
    </ul>
  <?php else: ?>
    <div class="pp-saring">
      <a href="<?= e($url('?h=informasi')) ?>"<?= $k === '' ? ' aria-current="true"' : '' ?>>Semua</a>
      <?php foreach (DOK_KATEGORI as $key => [$nm]): ?><a href="<?= e($url('?h=informasi&k=' . $key)) ?>"<?= $k === $key ? ' aria-current="true"' : '' ?>><?= e($nm) ?></a><?php endforeach; ?>
    </div>
    <?php if ($k !== ''): ?><p><?= e(DOK_KATEGORI[$k][1]) ?></p><?php endif; ?>
  <?php endif; ?>
  <?php if ($q !== ''): ?><p><?= $n ?> dokumen cocok dengan "<?= e($q) ?>".</p><?php endif; ?>
  <?php $baris($rows); ?>
  <?php if ($akhir > 1): ?><nav class="pp-hal" aria-label="Halaman"><?php for ($i = 1; $i <= $akhir; $i++): ?><a href="<?= e($url('?h=' . $h . '&k=' . rawurlencode($k) . '&q=' . rawurlencode($q) . '&p=' . $i)) ?>"<?= $i === $hal ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>

<?php elseif ($h === 'permohonan' || $h === 'keberatan'): $minta = $h === 'permohonan'; ?>
  <div class="pp-dua">
    <ol class="pp-langkah" data-stagger>
    <?php foreach ($minta ? [
        ['Kirim permohonan', 'Sebutkan nama, alamat, informasi yang diminta, dan tujuan penggunaannya.'],
        ['Terima tanda bukti', 'PPID mencatat permohonan Anda.'],
        ['Tunggu jawaban', 'Paling lambat 10 hari kerja, dapat diperpanjang paling lama 7 hari kerja.'],
        ['Terima informasi', 'Atau pemberitahuan penolakan beserta alasannya.'],
    ] : [
        ['Periksa alasannya', 'Misalnya permohonan ditolak, tidak ditanggapi, atau dipenuhi tidak sesuai permintaan.'],
        ['Kirim keberatan tertulis', 'Kepada atasan PPID, paling lambat 30 hari kerja setelah alasan ditemukan.'],
        ['Tunggu tanggapan', 'Atasan PPID menanggapi paling lambat 30 hari kerja.'],
        ['Sengketa informasi', 'Bila belum puas, ajukan ke Komisi Informasi.'],
    ] as [$t, $k2]): ?><li><h3><?= e($t) ?></h3><p><?= e($k2) ?></p></li><?php endforeach; ?>
    </ol>
    <aside class="pp-kartu">
      <h2><?= $minta ? 'Ajukan lewat WhatsApp' : 'Kirim keberatan lewat WhatsApp' ?></h2>
      <p>Pesan sudah berisi formatnya. Lengkapi lalu kirim. Situs ini tidak menyimpan isi pesan Anda.</p>
      <a class="pp-tombol" target="_blank" rel="noopener noreferrer" href="<?= e($waLink($minta
          ? "PERMOHONAN INFORMASI PUBLIK\nNama:\nAlamat:\nInformasi yang diminta:\nTujuan penggunaan:\nCara menerima (salinan digital/cetak):"
          : "KEBERATAN INFORMASI PUBLIK\nNama:\nAlamat:\nTanggal permohonan:\nInformasi yang diminta:\nAlasan keberatan:")) ?>">Buka WhatsApp</a>
      <p class="pp-meta">Dapat juga disampaikan langsung ke <a href="<?= e(purl('kontak.php')) ?>">kantor</a>.</p>
    </aside>
  </div>

<?php elseif ($h === 'faq'): $faq($isi('faq') ?: $faqBaku); ?>

<?php else: ?>
  <article class="pp-kartu">
    <h2>Tentang PPID</h2>
    <?php if ($isi('profil') !== ''): ?><p><?= nl2br(e($isi('profil'))) ?></p><?php else: ?><p class="dok-kosong">Profil dan susunan petugas PPID belum diisi.</p><?php endif; ?>
    <p><a href="<?= e(purl('kontak.php')) ?>">Alamat dan kontak kantor</a></p>
  </article>
<?php endif; ?>
</div></div>
<?php portal_footer();
