<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
$d = p_data(); $lm = $d['linmas'];
$misi = p_lines((string)($lm['misi'] ?? ''));
$tugas = is_array($lm['tugas'] ?? null) ? $lm['tugas'] : p_lines((string)($lm['tugas'] ?? ''));
$angka = array_filter([
    ['Kecamatan terlayani', (int)($lm['kecamatan'] ?? 0)], ['Desa dan kelurahan', (int)($lm['desa'] ?? 0)],
    ['Personel aktif Satlinmas', (int)($lm['anggota'] ?? 0)], ['Pos kamling', (int)($lm['poskamling'] ?? 0)],
], static fn($a) => $a[1] > 0);
$info = [
    ['Siapa mereka', 'Warga desa dan kelurahan yang bertugas membantu menjaga ketenteraman dan ketertiban di lingkungannya sendiri.'],
    ['Saat bencana', 'Membantu evakuasi awal, mendata warga terdampak, dan meneruskan laporan ke petugas yang berwenang.'],
    ['Saat kegiatan warga', 'Membantu pengamanan dan pengaturan kegiatan masyarakat, seperti hajatan, peringatan hari besar, dan pemilihan.'],
    ['Bekerja bersama', 'Pembinaan berada di bidang Perlindungan Masyarakat Satpol PP. Laporan kebakaran dan penyelamatan diteruskan ke Damkar.'],
];
portal_header('Satlinmas', 'profil', ['css' => ['assets/satlinmas.css'], 'body' => 'page-linmas']);
?>
<section class="sl-hero" aria-label="Satlinmas">
  <div class="wrap sl-hero-in">
    <div class="sl-copy">
      <span class="sl-eye">Satlinmas Kabupaten Majalengka</span>
      <h1><?= e($lm['nama']) ?></h1>
      <?php if (!empty($lm['subjudul'])): ?><p class="sl-lead"><?= e($lm['subjudul']) ?></p><?php endif; ?>
      <div class="sl-cta"><a class="sl-btn" href="#tentang">Kenali Satlinmas</a><a class="sl-btn line" href="<?= e(purl('struktur.php')) ?>">Struktur organisasi</a></div>
    </div>
    <div class="coin-scene" id="coinScene" data-parallax="50">
      <div class="coin" id="coin"><img class="coin-front" src="<?= e(purl('assets/img/logo-linmas.png')) ?>" alt="Logo Satlinmas, Asosiasi Satuan Pelindungan Masyarakat" width="447" height="447" fetchpriority="high"></div>
      <div class="coin-shadow" aria-hidden="true"></div>
    </div>
  </div>
</section>

<section class="sl-sec" id="tentang"><div class="wrap">
  <div class="sl-two">
    <div data-r>
      <h2>Mengenal Satlinmas</h2>
      <p>Satuan Perlindungan Masyarakat (Satlinmas) beranggotakan warga yang dilatih untuk membantu menjaga ketenteraman, ketertiban, dan keselamatan di lingkungan tempat tinggalnya.</p>
      <?php if (!empty($lm['deskripsi'])): ?><p><?= e($lm['deskripsi']) ?></p><?php endif; ?>
    </div>
    <?php if ($angka): ?>
    <ul class="sl-num" data-r><?php foreach ($angka as [$l, $v]): ?><li><b><?= number_format($v, 0, ',', '.') ?></b><span><?= e($l) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
</div></section>

<?php if (!empty($lm['visi']) || $misi): ?>
<section class="sl-sec alt" id="visi"><div class="wrap">
  <div class="sl-two">
    <?php if (!empty($lm['visi'])): ?><article class="sl-card" data-r><h3>Visi</h3><p><?= e($lm['visi']) ?></p></article><?php endif; ?>
    <?php if ($misi): ?><article class="sl-card" data-r><h3>Misi</h3><ol><?php foreach ($misi as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ol></article><?php endif; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if ($tugas): ?>
<section class="sl-sec" id="tugas"><div class="wrap">
  <h2 data-r>Tugas dan fokus layanan</h2>
  <div class="sl-grid" data-stagger><?php foreach ($tugas as $i => $t): ?><article class="sl-tile"><span><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span><p><?= e($t) ?></p></article><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="sl-sec alt" id="informasi"><div class="wrap">
  <h2 data-r>Informasi lainnya</h2>
  <div class="sl-grid sl-info" data-stagger><?php foreach ($info as [$j, $t]): ?><article class="sl-tile"><h3><?= e($j) ?></h3><p><?= e($t) ?></p></article><?php endforeach; ?></div>
  <div class="sl-cta2" data-r><a class="sl-btn dark" href="<?= e(purl('profil.php')) ?>">Profil tiga satuan</a><a class="sl-btn dark line" href="<?= e(purl('kontak.php')) ?>">Hubungi kami</a></div>
</div></section>
<?php portal_footer(['js' => ['assets/satlinmas.js']]);
