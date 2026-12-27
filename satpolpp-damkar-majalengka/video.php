<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
require_once __DIR__ . '/portal/konten.php';

$semua = konten_list('video', 100);
$id = (int)p_in('id', 'get');
$v = null;
foreach ($semua as $x) if ((int)$x['id'] === $id) $v = $x;
if ($id && !$v) http_response_code(404);
$kunci = static fn(array $x): string => 'video' . $x['id'];

portal_header($v ? $v['judul'] : 'Publikasi Video', 'video', ['css' => ['assets/baru.css'], 'js' => ['assets/baru.js']]);
portal_hero('Publikasi Video', 'Video kegiatan, sosialisasi, dan prosedur kerja.');
?>
<section class="sec"><div class="wrap">
<?php if ($v): ?>
  <div class="dua">
    <article class="vd">
      <h2><?= e($v['judul']) ?></h2><p class="meta"><?= e(p_tgl($v['dibuat'])) ?></p>
      <div class="vd-bingkai"<?= vt($kunci($v)) ?>><iframe src="https://www.youtube-nocookie.com/embed/<?= e(youtube_id($v['url'])) ?>" title="<?= e($v['judul']) ?>" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></div>
      <?php foreach (preg_split('/\R\s*\R/', trim((string)$v['isi'])) ?: [] as $p): if ($p !== ''): ?><p><?= nl2br(e($p)) ?></p><?php endif; endforeach; ?>
    </article>
    <aside class="kotak"><h2>Video lainnya</h2><ul class="mini" data-stagger>
      <?php foreach (array_slice(array_filter($semua, static fn($x) => $x['id'] != $v['id']), 0, 8) as $x): ?>
      <li><a href="<?= e(purl('video.php?id=' . $x['id'])) ?>"><img src="https://i.ytimg.com/vi/<?= e(youtube_id($x['url'])) ?>/mqdefault.jpg" alt="" loading="lazy"><span><b><?= e($x['judul']) ?></b><small><?= e(p_tgl($x['dibuat'])) ?></small></span></a></li>
      <?php endforeach; ?></ul></aside>
  </div>
<?php elseif (!$semua): ?>
  <div class="empty">Belum ada video yang diterbitkan.</div>
<?php else: ?>
  <div class="kisi" data-stagger><?php foreach ($semua as $x): ?>
    <a class="kartu" href="<?= e(purl('video.php?id=' . $x['id'])) ?>"><img src="https://i.ytimg.com/vi/<?= e(youtube_id($x['url'])) ?>/hqdefault.jpg" alt="" loading="lazy"<?= vt($kunci($x)) ?>><b><?= e($x['judul']) ?></b><small><?= e(p_tgl($x['dibuat'])) ?></small></a>
  <?php endforeach; ?></div>
<?php endif; ?>
</div></section>
<?php portal_footer();
