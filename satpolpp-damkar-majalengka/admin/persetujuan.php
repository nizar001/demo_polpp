<?php
declare(strict_types=1);
// Persetujuan login admin. Hanya Super Admin (dijaga adm_boleh di portal_admin_require).
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        $id = (int)p_in('id'); $do = p_in('do');
        if ($id < 1 || !in_array($do, ['setujui', 'tolak'], true)) throw new RuntimeException('Permintaan tidak ditemukan.');
        [$ok, $pesan] = adm_minta_putuskan($id, $do === 'setujui', (string)$admin['nama']);
        adm_pesan($ok ? 'success' : 'error', $pesan);
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Keputusan belum tersimpan.'); }
    adm_kembali('admin/persetujuan.php');
}

$daftar = adm_minta_daftar();
adm_buka('Persetujuan login', 'persetujuan', $admin, 'Akses', 'Admin yang baru memasukkan sandi menunggu di sini. Setujui hanya bila Anda kenal orangnya dan IP serta peramban tampak wajar. Permintaan berlaku 5 menit.');
if (!$daftar): ?>
<div class="kosong"><b>Belum ada permintaan login.</b>Saat seorang Admin masuk, permintaannya muncul di sini.</div>
<?php else: ?>
<div class="chips"><span class="chip on">Menunggu keputusan<b><?= count($daftar) ?></b></span></div>
<div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Admin</th><th>Waktu</th><th>IP</th><th>Peramban</th><th></th></tr></thead><tbody>
<?php foreach ($daftar as $r): $sisa = max(0, ADM_MINTA_KADALUWARSA - (time() - (int)$r['dibuat'])); ?>
<tr><td><b><?= e((string)$r['nama']) ?></b><small><?= e((string)$r['username']) ?></small></td>
<td><?= e(date('H:i:s', (int)$r['dibuat'])) ?><small>berlaku <?= (int)ceil($sisa / 60) ?> menit lagi</small></td>
<td><?= e((string)$r['ip']) ?></td><td><small><?= e(mb_substr((string)$r['ua'], 0, 80)) ?></small></td>
<td><form method="post" class="aksi-sel"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="btn kecil" name="do" value="setujui">Setujui</button><button class="btn bahaya kecil" name="do" value="tolak" onclick="return confirm('Tolak login ini?')">Tolak</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<script>setInterval(function () { if (!document.hidden) location.reload(); }, 10000);</script>
<?php endif; adm_tutup();
