<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
require_once __DIR__ . '/portal/konten.php';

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
    $kunci = purl('berita.php?u=' . $uu . '&s=' . rawurlencode($slug));
    baca_tambah($kunci);
    portal_header($b['judul'], 'berita', ['css' => ['assets/baru.css'], 'js' => ['assets/baru.js']]);
    ?>
    <section class="news-detail-head"><div class="wrap"><a class="news-back" href="<?= e(purl('berita.php')) ?>">Kembali ke arsip berita</a><div class="news-detail-meta"><span><?= e($b['badge']) ?></span><time><?= e(p_tgl($b['tgl'])) ?></time></div><h1><?= e($b['judul']) ?></h1></div></section>
    <section class="news-layout wrap news-detail-layout">
      <article class="news-archive-main news-article">
        <?php if ($b['img'] !== ''): ?><img class="news-detail-image" src="<?= e($b['img']) ?>" alt="" loading="eager"<?= vt($kunci) ?>><?php endif; ?>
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
$per = 7;
$pages = max(1, (int)ceil(count($all) / $per));
$page = max(1, min($pages, (int)($_GET['p'] ?? 1)));
$list = array_slice($all, ($page - 1) * $per, $per);
$dibaca = baca_semua();
$populer = berita_gabungan(100);
usort($populer, static fn($a, $b) => (int)($dibaca[md5($b['url'])] ?? 0) <=> (int)($dibaca[md5($a['url'])] ?? 0));
$populer = array_slice($populer, 0, 5);
$qs = static function (array $x): string {
    $x = array_filter($x, static fn($v) => $v !== '' && $v !== null && $v !== 1);
    return $x ? '?' . http_build_query($x) : '';
};

portal_header('Berita', 'berita', ['css' => ['assets/baru.css'], 'js' => ['assets/baru.js']]);
portal_hero('Berita & Informasi', 'Kabar kegiatan, informasi, dan publikasi resmi Satpol PP dan Damkar Kabupaten Majalengka.');
?>
<section class="sec"><div class="wrap">
  <form class="cari" method="get" action="<?= e(purl('berita.php')) ?>" role="search">
    <?php if ($only !== ''): ?><input type="hidden" name="unit" value="<?= e($only) ?>"><?php endif; ?>
    <input name="q" type="search" value="<?= e($q) ?>" placeholder="Cari judul atau kata kunci" aria-label="Cari berita">
    <button type="submit">Cari</button>
  </form>
  <nav class="urut" aria-label="Filter berita">
    <?php foreach (['' => 'Semua', 'satpolpp' => 'Satpol PP', 'damkar' => 'Damkar'] as $u => $n): ?>
    <a href="<?= e(purl('berita.php') . $qs(['unit' => $u, 'q' => $q])) ?>"<?= $only === $u ? ' aria-current="true"' : '' ?>><?= e($n) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="dua">
    <div>
    <?php if ($list): ?>
      <div class="berita-kisi" data-stagger><?php foreach ($list as $i => $item): ?>
        <a class="kartu<?= $i === 0 ? ' utama' : '' ?>" href="<?= e($item['url']) ?>">
          <?php if ($item['img'] !== ''): ?><img src="<?= e($item['img']) ?>" alt="" loading="lazy"<?= vt($item['url']) ?>><?php else: ?><span class="tanpa-foto"><?= e($item['badge']) ?></span><?php endif; ?>
          <b><?= e($item['judul']) ?></b>
          <small><?= e($item['badge']) ?>, <?= e(p_tgl($item['tgl'])) ?>, dibaca <?= (int)($dibaca[md5($item['url'])] ?? 0) ?> kali</small>
        </a>
      <?php endforeach; ?></div>
      <?php if ($pages > 1): ?>
      <nav class="halaman" aria-label="Halaman berita">
        <?php for ($i = 1; $i <= $pages; $i++): ?><a href="<?= e(purl('berita.php') . $qs(['unit' => $only, 'q' => $q, 'p' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= e(purl('berita.php') . $qs(['unit' => $only, 'q' => $q, 'p' => $page + 1])) ?>">Berikutnya</a><a href="<?= e(purl('berita.php') . $qs(['unit' => $only, 'q' => $q, 'p' => $pages])) ?>">Terakhir</a><?php endif; ?>
      </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="empty"><?= $q !== '' ? 'Berita tidak ditemukan. Coba kata kunci lain.' : 'Belum ada berita diterbitkan.' ?></div>
    <?php endif; ?>
    </div>
    <aside class="kotak"><h2>Terpopuler</h2><ul class="mini" data-stagger>
      <?php foreach ($populer as $item): ?>
      <li><a href="<?= e($item['url']) ?>"><?php if ($item['img'] !== ''): ?><img src="<?= e($item['img']) ?>" alt="" loading="lazy"><?php else: ?><i></i><?php endif; ?><span><b><?= e($item['judul']) ?></b><small><?= e(p_tgl($item['tgl'])) ?></small></span></a></li>
      <?php endforeach; ?></ul>
      <?php if (!$populer): ?><p class="meta">Belum ada berita.</p><?php endif; ?></aside>
  </div>
</div></section>
<?php portal_footer();
