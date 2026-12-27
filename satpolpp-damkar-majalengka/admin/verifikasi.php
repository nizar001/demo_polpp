<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();           // hanya Super Admin (lihat adm_boleh)
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/konten.php';
header('Cache-Control: no-store');
$pdo = verif_pdo();

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        $id = (int)p_in('id'); $do = p_in('do');
        $st = $pdo->prepare("SELECT username FROM portal_akun WHERE id=? AND role='anggota'"); $st->execute([$id]);
        $u = $st->fetchColumn();
        if ($u === false) throw new RuntimeException('Akun tidak ditemukan.');
        if ($do === 'sandi') {
            $s = (string)($_POST['sandi'] ?? '');
            if (mb_strlen($s) < 8 || in_array($s, PORTAL_SANDI_DILARANG, true)) throw new RuntimeException('Kata sandi baru minimal 8 karakter dan bukan sandi bawaan.');
            $pdo->prepare('UPDATE portal_akun SET password=?, gagal=0, terkunci_sampai=0 WHERE id=?')->execute([password_hash($s, PASSWORD_DEFAULT), $id]);
            portal_log('sandi-reset', (string)$u);
            adm_pesan('success', 'Kata sandi ' . $u . ' sudah diganti. Sampaikan lewat jalur yang aman.');
        } elseif ($do === 'email') {
            $m = mb_strtolower(p_in('email'));
            if (!filter_var($m, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email tidak sah.');
            $pdo->prepare('UPDATE portal_verifikasi SET email=? WHERE akun_id=?')->execute([$m, $id]);
            portal_log('email-ubah', (string)$u); adm_pesan('success', 'Email ' . $u . ' diubah menjadi ' . $m . '.');
        }
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Belum tersimpan. Email mungkin sudah dipakai akun lain.'); }
    adm_kembali('admin/verifikasi.php');
}
$daftar = $log = [];
if ($pdo) {
    $daftar = $pdo->query("SELECT a.id,a.nama,a.username,a.nip_nis,a.aktif,v.email,v.tempat_lahir,v.tgl_lahir,v.foto_ktp,v.foto_wajah FROM portal_akun a LEFT JOIN portal_verifikasi v ON v.akun_id=a.id WHERE a.role='anggota' ORDER BY a.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $log = $pdo->query('SELECT tipe,username,waktu,ip,berkas FROM portal_foto_login ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
}
$foto = static fn(string $n, string $alt): string => '<a href="' . e(purl('admin/foto.php?f=' . $n)) . '" target="_blank" rel="noopener">' . e($alt) . '</a>';
adm_buka('Lupa sandi dan verifikasi', 'verifikasi', $admin, 'Khusus Super Admin', 'Lihat email, ganti kata sandi, dan cocokkan KTP dengan foto wajah. Pastikan pemohon benar orangnya sebelum mengganti apa pun.'); ?>
<style>.vr{border:1px solid var(--line);border-radius:18px;padding:18px;margin-bottom:14px}.vr form{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.vr input{font:inherit;padding:9px 12px;border-radius:10px;border:1px solid var(--line);background:transparent;color:inherit;min-width:230px}.vr a{color:var(--gold);margin-right:16px;font-weight:700}</style>
<?php if (!$daftar): ?><div class="kosong"><b>Belum ada akun anggota.</b>Pendaftar baru akan muncul di sini.</div><?php endif; ?>
<?php foreach ($daftar as $r): ?>
<article class="vr">
  <h3><?= e($r['nama']) ?> <small>(<?= e($r['username']) ?>, <?= (int)$r['aktif'] ? 'aktif' : 'belum aktif' ?>)</small></h3>
  <p>NIP/NIS: <?= e($r['nip_nis']) ?><br>Email: <?= e($r['email'] ?? 'belum ada (akun lama)') ?><?php if ($r['tempat_lahir']): ?><br>Lahir: <?= e($r['tempat_lahir']) ?>, <?= e(p_tgl($r['tgl_lahir'])) ?><?php endif; ?></p>
  <?php if ($r['foto_ktp']): ?><p><?= $foto($r['foto_ktp'], 'Lihat foto KTP') . $foto($r['foto_wajah'], 'Lihat foto wajah') ?></p><?php endif; ?>
  <form method="post" onsubmit="return confirm(<?= e(json_encode('Ganti kata sandi ' . $r['nama'] . ' (' . $r['username'] . ')? Sandi lama tidak bisa dikembalikan.')) ?>)"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="password" name="sandi" minlength="8" required autocomplete="new-password" placeholder="Kata sandi baru" aria-label="Kata sandi baru untuk <?= e($r['username']) ?>"><button class="btn kecil" name="do" value="sandi">Ganti kata sandi</button></form>
  <?php if ($r['email']): ?><form method="post" onsubmit="return confirm(<?= e(json_encode('Ubah email ' . $r['nama'] . ' (' . $r['username'] . ')? Akun ini akan masuk memakai email baru.')) ?>)"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="email" name="email" value="<?= e($r['email']) ?>" required aria-label="Email <?= e($r['username']) ?>"><button class="btn line kecil" name="do" value="email">Ubah email</button></form><?php endif; ?>
</article>
<?php endforeach; ?>
<h2>Foto saat masuk (disimpan <?= FOTO_LOGIN_HARI ?> hari)</h2>
<?php if (!$log): ?><div class="kosong">Belum ada catatan.</div><?php else: ?>
<div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Waktu</th><th>Akun</th><th>Jenis</th><th>IP</th><th>Foto</th></tr></thead><tbody>
<?php foreach ($log as $r): ?><tr><td><?= e($r['waktu']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['tipe']) ?></td><td><?= e($r['ip']) ?></td><td><?= $foto($r['berkas'], 'Lihat') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; adm_tutup();
