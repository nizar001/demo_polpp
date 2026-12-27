<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/akun.php';
$pdo = akun_init();

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        $id = (int)p_in('id'); $do = p_in('do');
        $st = $pdo->prepare('SELECT username FROM portal_akun WHERE id=? AND role=?'); $st->execute([$id, 'anggota']);
        $nama = $st->fetchColumn();
        if ($nama === false) throw new RuntimeException('Akun tidak ditemukan.');
        if ($do === 'setujui' || $do === 'aktifkan') { $pdo->prepare('UPDATE portal_akun SET aktif=1 WHERE id=?')->execute([$id]); portal_log('anggota-' . $do, (string)$nama); adm_pesan('success', 'Akun ' . $nama . ' aktif. Anggota sudah bisa masuk.'); }
        elseif ($do === 'nonaktifkan') { $pdo->prepare('UPDATE portal_akun SET aktif=0 WHERE id=?')->execute([$id]); portal_log('anggota-nonaktif', (string)$nama); adm_pesan('success', 'Akun ' . $nama . ' dinonaktifkan.'); }
        elseif ($do === 'tolak') { $hapus = $pdo->prepare('DELETE FROM portal_akun WHERE id=? AND aktif=0 AND last_login IS NULL'); $hapus->execute([$id]); if ($hapus->rowCount()) { require_once __DIR__ . '/../portal/konten.php'; verif_hapus($id); } portal_log('anggota-tolak', (string)$nama); adm_pesan('success', 'Pendaftaran ' . $nama . ' ditolak dan dihapus.'); }
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Perubahan belum tersimpan.'); }
    adm_kembali('admin/anggota.php');
}
$daftar = [];
if ($pdo) { try { $daftar = $pdo->query("SELECT id,username,nip_nis,unit,aktif,last_login,created_at FROM portal_akun WHERE role='anggota' ORDER BY (CASE WHEN aktif=0 AND last_login IS NULL THEN 0 ELSE 1 END), id DESC")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {} }
$menunggu = count(array_filter($daftar, static fn($r) => !(int)$r['aktif'] && $r['last_login'] === null));
adm_buka('Pendaftar anggota', 'anggota', $admin, 'Akses', 'Orang yang mendaftar lewat halaman Masuk menunggu di sini sampai Anda menyetujuinya. Cocokkan NIP/NIS dengan data kepegawaian sebelum menyetujui.');
if (!$pdo): ?><div class="admin-alert error">Penyimpanan akun belum tersambung. Buka <a href="<?= e(purl('admin/perbaiki.php')) ?>"><u>Cek dan perbaiki</u></a>.</div>
<?php elseif (!$daftar): ?><div class="kosong"><b>Belum ada pendaftar.</b>Akun baru dari halaman Masuk akan muncul di sini.</div>
<?php else: ?>
<div class="chips"><span class="chip on">Menunggu persetujuan<b><?= $menunggu ?></b></span><span class="chip">Semua anggota<b><?= count($daftar) ?></b></span></div>
<div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Nama pengguna</th><th>NIP / NIS</th><th>Satuan</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($daftar as $r): $tunggu = !(int)$r['aktif'] && $r['last_login'] === null; ?>
<tr><td><b><?= e($r['username']) ?></b><small>Daftar <?= e(substr((string)$r['created_at'], 0, 10)) ?></small></td><td><?= e($r['nip_nis']) ?></td><td><?= e(AKUN_UNIT[$r['unit']] ?? '—') ?></td>
<td><span class="lencana <?= $tunggu ? 'tunggu' : ((int)$r['aktif'] ? 'aktif' : 'mati') ?>"><?= $tunggu ? 'Menunggu' : ((int)$r['aktif'] ? 'Aktif' : 'Nonaktif') ?></span></td>
<td><form method="post" class="aksi-sel"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<?php if ($tunggu): ?><button class="btn kecil" name="do" value="setujui">Setujui</button><button class="btn bahaya kecil" name="do" value="tolak" onclick="return confirm('Tolak dan hapus pendaftaran ini?')">Tolak</button>
<?php elseif ((int)$r['aktif']): ?><button class="btn line kecil" name="do" value="nonaktifkan">Nonaktifkan</button>
<?php else: ?><button class="btn line kecil" name="do" value="aktifkan">Aktifkan</button><?php endif; ?></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; adm_tutup();
