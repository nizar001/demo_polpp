<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
$page_title = 'Log aktivitas'; $active = 'log';
$pg = paginate((int) val('SELECT COUNT(*) FROM log_aktivitas'), 25, (int) get('page', 1));
$list = rows("SELECT * FROM log_aktivitas ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
require __DIR__ . '/../includes/admin_header.php';
?>
<?php if (!$list): ?><div class="empty">Belum ada aktivitas.</div><?php else: ?><div class="table-wrap"><table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($list as $l): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td><td><?= e($l['nama']) ?></td><td><?= e($l['aksi']) ?></td><td><?= e($l['detail']) ?></td><td class="muted"><?= e($l['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pagination_html($pg) ?><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
