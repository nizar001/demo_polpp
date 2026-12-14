<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
$pdo = adm_tabel();
$q = p_in('q', 'get');
$baris = [];
if ($pdo) {
    try {
        $st = $q === '' ? $pdo->query('SELECT * FROM portal_log ORDER BY id DESC LIMIT 200')
            : (function () use ($pdo, $q) { $s = $pdo->prepare('SELECT * FROM portal_log WHERE nama LIKE ? OR aksi LIKE ? OR detail LIKE ? ORDER BY id DESC LIMIT 200'); $l = '%' . $q . '%'; $s->execute([$l, $l, $l]); return $s; })();
        $baris = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
}
adm_buka('Log aktivitas', 'log', $admin, 'Akses', 'Siapa mengubah apa dan kapan. Login berhasil dan gagal juga tercatat. Menampilkan 200 catatan terbaru.',
  '<form method="get"><input class="cari" type="search" name="q" placeholder="Cari nama, aksi, atau detail" value="' . e($q) . '"></form>');
if (!$baris): ?><div class="kosong"><b>Belum ada catatan<?= $q !== '' ? ' yang cocok' : '' ?>.</b>Aktivitas admin akan muncul di sini.</div>
<?php else: ?><div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($baris as $r): $gagal = str_contains((string)$r['aksi'], 'gagal'); ?><tr><td><?= e($r['waktu']) ?></td><td><?= e($r['nama']) ?></td><td><span class="lencana <?= $gagal ? 'mati' : 'aktif' ?>"><?= e($r['aksi']) ?></span></td><td><?= e($r['detail']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; adm_tutup();
