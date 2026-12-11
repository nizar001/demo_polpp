<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_login('admin');
$qv = get('q'); $w = ['1=1']; $p = [];
if ($qv !== '') { $w[] = '(nama LIKE ? OR aksi LIKE ? OR detail LIKE ?)'; array_push($p, "%$qv%", "%$qv%", "%$qv%"); }
$pg = paginate('log_aktivitas WHERE ' . implode(' AND ', $w), $p, 25, '*', 'ORDER BY id DESC');
admin_header('Log Aktivitas', 'log.php');
page_head('Log aktivitas', 'Jejak siapa melakukan apa di dalam sistem.');
?>
<form class="filters" method="get"><div class="search grow"><?= icon('search', 16) ?><input type="search" name="q" placeholder="Cari nama, aksi, atau detail…" value="<?= e($qv) ?>"></div><button class="btn btn-ghost">Cari</button></form>
<div class="card p0"><?php if (!$pg['rows']): ?><div class="empty"><div class="empty-ic"><?= icon('activity', 32) ?></div><h2>Belum ada aktivitas</h2></div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?><tr><td class="t-sub" style="white-space:nowrap"><?= e(dt_id($r['created_at'])) ?></td><td class="t-main"><?= e($r['nama']) ?></td><td><span class="badge b-blue"><?= e($r['aksi']) ?></span></td><td><?= e($r['detail']) ?></td><td class="t-sub"><?= e($r['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php admin_footer();
