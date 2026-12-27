<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_require();
require __DIR__ . '/_shell.php';

$terbaru = p_fitur_rows('SELECT * FROM portal_survei ORDER BY id DESC LIMIT 500');
$unitL = ['satpolpp' => 'Satpol PP', 'damkar' => 'Damkar', 'satlinmas' => 'Satlinmas'];

$GLOBALS['adm_active'] = 'survei';
adm_head('Survei kepuasan', 'Umpan balik masyarakat', 'Survei kepuasan.', 'Jawaban baru masuk ke Google Form. Buka formulirnya di akun Google pemilik, lalu pilih tab Jawaban.', 'survei.php', 'Buka formulir');
?>
<section class="adm-list"><h2>Jawaban survei</h2>
  <p><a class="visit-site" href="https://docs.google.com/forms/" target="_blank" rel="noopener">Buka Google Forms <span>↗</span></a></p>
</section>
<?php if ($terbaru): ?>
<section class="adm-list"><h2>Arsip survei lama di website</h2>
<?php if (!$terbaru): ?><p class="adm-empty">Belum ada tanggapan masuk.</p><?php else: ?>
<div class="adm-table"><table><thead><tr><th>Waktu</th><th>Nama pengirim</th><th>Jenis</th><th>Nilai</th><th>Saran</th></tr></thead><tbody>
<?php foreach ($terbaru as $r): ?><tr><td><?= e(p_tgl(substr($r['created_at'], 0, 10))) ?><small><?= e(substr($r['created_at'], 11, 5)) ?></small></td>
  <td><?= ($r['nama'] ?? '') !== '' ? '<b>' . e($r['nama']) . '</b>' : '<span class="muted">Tanpa nama</span>' ?><?php if (($r['kontak'] ?? '') !== ''): ?><small><?= e($r['kontak']) ?></small><?php endif; ?></td>
  <td><?= $r['jenis'] === 'website' ? 'Website' : 'Pelayanan ' . e($unitL[$r['unit']] ?? '') ?></td>
  <td><b><?= (int)$r['nilai'] ?>/5</b><small><?= e(SURVEI_SKALA[(int)$r['nilai']] ?? '') ?></small></td>
  <td><?= $r['saran'] !== '' && $r['saran'] !== null ? e($r['saran']) : '<span class="muted">–</span>' ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php endif; adm_foot();
