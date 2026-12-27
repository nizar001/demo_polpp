<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
$pdo = adm_tabel();
$super = in_array(adm_peran(), ['super', 'admin'], true); // Super Admin dan Admin boleh hapus permanen

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) adm_pesan('error', 'Sesi formulir berakhir. Muat ulang halaman.');
    else {
        $id = (int)p_in('id'); $do = p_in('do');
        if ($do === 'pulihkan') { [$ok, $msg] = adm_sampah_pulihkan($id); if ($ok) portal_log('sampah-pulih', $msg); adm_pesan($ok ? 'success' : 'error', $msg); }
        elseif ($do === 'permanen' && $super) { adm_sampah_hapus_permanen($id) ? (portal_log('sampah-permanen', '#' . $id) ?: adm_pesan('success', 'Dihapus permanen.')) : adm_pesan('error', 'Item tidak ditemukan.'); }
        else adm_pesan('error', 'Anda tidak punya izin menghapus permanen.');
    }
    adm_kembali('admin/sampah.php');
}
$item = [];
if ($pdo) { try { $item = $pdo->query('SELECT id,unit,tabel,judul,dihapus_oleh,dihapus_pada FROM portal_sampah ORDER BY id DESC LIMIT 300')->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {} }
$jenis = ['berita' => 'Berita', 'galeri' => 'Foto galeri', 'pos_damkar' => 'Pos pemadam'];
adm_buka('Tempat sampah', 'sampah', $admin, 'Akses', 'Berita, foto, dan pos yang dihapus berhenti tampil di website tetapi masih bisa dipulihkan dari sini. Foto baru terhapus dari server saat dihapus permanen.');
if (!$pdo): ?><div class="admin-alert error">Penyimpanan belum tersambung.</div>
<?php elseif (!$item): ?><div class="kosong"><b>Tempat sampah kosong.</b>Item yang Anda hapus akan singgah di sini dulu.</div>
<?php else: ?><div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Item</th><th>Jenis</th><th>Dihapus</th><th></th></tr></thead><tbody>
<?php foreach ($item as $r): ?><tr><td><b><?= e($r['judul']) ?></b><small><?= e($r['unit'] === 'damkar' ? 'Damkar' : 'Satpol PP') ?></small></td><td><?= e($jenis[$r['tabel']] ?? $r['tabel']) ?></td><td><?= e($r['dihapus_pada']) ?><small>oleh <?= e($r['dihapus_oleh']) ?></small></td>
<td><form method="post" class="aksi-sel"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn kecil" name="do" value="pulihkan">Pulihkan</button>
<?php if ($super): ?><button class="btn bahaya kecil" name="do" value="permanen" onclick="return confirm('Hapus permanen “<?= e(addslashes($r['judul'])) ?>”? Tidak bisa dibatalkan.')">Hapus permanen</button><?php endif; ?></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; adm_tutup();
