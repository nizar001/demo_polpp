<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

/* Detail berita */
$slug = p_in('s', 'get');
$uDet = p_in('u', 'get');
if ($slug !== '') {
    $b = null;
    foreach (($uDet !== '' ? [$uDet] : ['satpolpp', 'damkar']) as $uu) {
        if ($b = unit_berita_detail($uu, $slug)) break;
    }
    if (!$b) {
        http_response_code(404);
        portal_header('Berita tidak ditemukan', 'berita');
        portal_hero('Berita tidak ditemukan', 'Berita yang Anda cari tidak tersedia atau sudah ditarik.');
        echo '<section class="sec"><div class="wrap"><div class="empty"><p>Silakan kembali ke arsip berita.</p><a class="btn btn-navy" href="' . e(purl('berita.php')) . '">Kembali ke berita</a></div></div></section>';
        portal_footer();
        exit;
    }
    $lain = array_values(array_filter(berita_gabungan(8), static fn($x) => !str_contains($x['url'], 's=' . rawurlencode($slug))));
    portal_header($b['judul'], 'berita');
    ?>
    <section class="news-detail-head"><div class="wrap"><a class="news-back" href="<?= e(purl('berita.php')) ?>">Kembali ke arsip berita</a><div class="news-detail-meta"><span><?= e($b['badge']) ?></span><time><?= e(p_tgl($b['tgl'])) ?></time></div><h1><?= e($b['judul']) ?></h1></div></section>
    <section class="news-layout wrap news-detail-layout">
      <article class="news-archive-main news-article">
        <?php if ($b['img'] !== ''): ?><img class="news-detail-image" src="<?= e($b['img']) ?>" alt="" loading="eager"><?php endif; ?>
        <div class="news-article-body"><?= $b['html'] ?></div>
      </article>
      <aside class="news-sidebar">
        <div class="news-side-card"><h2>Berita terbaru</h2>
          <?php foreach (array_slice($lain, 0, 5) as $item): ?>
            <a class="news-mini" href="<?= e($item['url']) ?>">
              <?php if ($item['img'] !== ''): ?><img src="<?= e($item['img']) ?>" alt="" loading="lazy"><?php else: ?><span class="news-mini-placeholder"></span><?php endif; ?>
              <span><b><?= e($item['judul']) ?></b><time><?= e(p_tgl($item['tgl'])) ?></time></span>
            </a>
          <?php endforeach; ?>
          <?php if (!$lain): ?><p class="news-muted">Belum ada berita lain.</p><?php endif; ?>
        </div>
      </aside>
    </section>
    <?php
    portal_footer();
    exit;
}

$only = $_GET['unit'] ?? '';
if (!in_array($only, ['satpolpp', 'damkar'], true)) $only = '';
$q = trim(p_in('q', 'get'));
$all = berita_gabungan(100, $only);
if ($q !== '') {
    $needle = mb_strtolower($q, 'UTF-8');
    $all = array_values(array_filter($all, static function (array $item) use ($needle): bool {
        $haystack = mb_strtolower($item['judul'] . ' ' . $item['ringkasan'] . ' ' . $item['badge'], 'UTF-8');
        return mb_strpos($haystack, $needle, 0, 'UTF-8') !== false;
    }));
}
$per = 8;
$pages = max(1, (int)ceil(count($all) / $per));
$page = max(1, min($pages, (int)($_GET['p'] ?? 1)));
$list = array_slice($all, ($page - 1) * $per, $per);
$latest = array_slice(berita_gabungan(8), 0, 5);
$qs = static function (array $x): string {
    $x = array_filter($x, static fn($v) => $v !== '' && $v !== null && $v !== 1);
    return '?' . http_build_query($x);
};

portal_header('Berita', 'berita');
portal_hero('Berita & Informasi', 'Kabar kegiatan, informasi, dan publikasi resmi Satpol PP dan Damkar Kabupaten Majalengka.');
?>
<section class="news-layout wrap">
  <aside class="news-sidebar">
    <div class="news-side-card">
      <h2>Berita terbaru</h2>
      <?php foreach ($latest as $item): ?>
        <a class="news-mini" href="<?= e($item['url']) ?>">
          <?php if ($item['img'] !== ''): ?><img src="<?= e($item['img']) ?>" alt="" loading="lazy"><?php else: ?><span class="news-mini-placeholder"></span><?php endif; ?>
          <span><b><?= e($item['judul']) ?></b><time><?= e(p_tgl($item['tgl'])) ?></time></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$latest): ?><p class="news-muted">Belum ada berita diterbitkan.</p><?php endif; ?>
    </div>
    <div class="news-side-note"><b>Informasi resmi</b><p>Ikuti publikasi kegiatan dan informasi dari Satpol PP serta Damkar Kabupaten Majalengka.</p><a href="<?= e(purl('kontak.php')) ?>">Kontak instansi</a></div>
  </aside>

  <div class="news-archive-main">
    <div class="news-archive-title">
      <div><h2>Arsip Berita</h2><p>Temukan berita dan kegiatan terbaru dari instansi kami.</p></div>
      <span class="news-total"><?= count($all) ?> berita</span>
    </div>
    <form class="news-search" method="get" action="<?= e(purl('berita.php')) ?>">
      <?php if ($only !== ''): ?><input type="hidden" name="unit" value="<?= e($only) ?>"><?php endif; ?>
      <label for="news-q">Cari berita</label>
      <input id="news-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Ketik judul atau kata kunci berita">
      <button type="submit"><?= pic('search', 18) ?><span>Cari</span></button>
      <?php if ($q !== ''): ?><a class="news-clear" href="<?= e(purl('berita.php' . ($only !== '' ? '?unit=' . rawurlencode($only) : ''))) ?>">Hapus pencarian</a><?php endif; ?>
    </form>
    <nav class="news-filters" aria-label="Filter kategori berita">
      <a class="<?= $only === '' ? 'active' : '' ?>" href="<?= e(purl('berita.php' . ($q !== '' ? '?q=' . rawurlencode($q) : ''))) ?>">Semua</a>
      <a class="<?= $only === 'satpolpp' ? 'active' : '' ?>" href="<?= e(purl('berita.php' . $qs(['unit' => 'satpolpp', 'q' => $q]))) ?>">Satpol PP</a>
      <a class="<?= $only === 'damkar' ? 'active' : '' ?>" href="<?= e(purl('berita.php' . $qs(['unit' => 'damkar', 'q' => $q]))) ?>">Damkar</a>
    </nav>

    <?php if ($list): ?>
      <div class="news-list">
        <?php foreach ($list as $item): ?>
          <article class="news-row">
            <a class="news-row-image" href="<?= e($item['url']) ?>" aria-label="Baca <?= e($item['judul']) ?>">
              <?php if ($item['img'] !== ''): ?><img src="<?= e($item['img']) ?>" alt="" loading="lazy"><?php else: ?><span class="news-image-empty"><?= e($item['badge']) ?></span><?php endif; ?>
            </a>
            <div class="news-row-body">
              <div class="news-row-meta"><span><?= e($item['badge']) ?></span><time><?= e(p_tgl($item['tgl'])) ?></time></div>
              <h3><a href="<?= e($item['url']) ?>"><?= e($item['judul']) ?></a></h3>
              <?php if ($item['ringkasan'] !== ''): ?><p><?= e(mb_strimwidth($item['ringkasan'], 0, 190, '…', 'UTF-8')) ?></p><?php endif; ?>
              <a class="news-read" href="<?= e($item['url']) ?>">Baca selengkapnya</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="news-pagination" aria-label="Navigasi halaman berita">
          <?php if ($page > 1): ?><a href="<?= e(purl('berita.php') . $qs(['unit' => $only, 'q' => $q, 'p' => $page - 1])) ?>" aria-label="Halaman sebelumnya">‹</a><?php endif; ?>
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?><span aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e(purl('berita.php') . $qs(['unit' => $only, 'q' => $q, 'p' => $i])) ?>"><?= $i ?></a><?php endif; ?>
          <?php endfor; ?>
          <?php if ($page < $pages): ?><a href="<?= e(purl('berita.php') . $qs(['unit' => $only, 'q' => $q, 'p' => $page + 1])) ?>" aria-label="Halaman berikutnya">›</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="news-empty"><h3>Berita tidak ditemukan</h3><p>Coba kata kunci lain atau pilih kategori Semua.</p><a href="<?= e(purl('berita.php')) ?>">Tampilkan semua berita</a></div>
    <?php endif; ?>
  </div>
</section>
<?php portal_footer();
