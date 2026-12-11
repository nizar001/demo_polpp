<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_require();
$pdo = portal_settings_pdo();
$lokal = !unit_pdo('satpolpp') && $pdo;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.';
    } elseif (!$pdo) {
        $errors[] = 'Penyimpanan belum tersedia. ' . (unit_last_error('satpolpp') ?: 'Periksa koneksi database') . ' Pastikan folder satpolpp/storage dapat ditulis.';
    } else {
        $fields = [
            'portal_linmas_nama' => mb_substr(p_in('nama'), 0, 140),
            'portal_linmas_subjudul' => mb_substr(p_in('subjudul'), 0, 180),
            'portal_linmas_deskripsi' => mb_substr(p_in('deskripsi'), 0, 900),
            'portal_linmas_visi' => mb_substr(p_in('visi'), 0, 900),
            'portal_linmas_misi' => mb_substr(p_in('misi'), 0, 1600),
            'portal_linmas_tugas' => mb_substr(p_in('tugas'), 0, 1600),
            'portal_linmas_kecamatan' => (string)max(0, (int)preg_replace('/\D/', '', p_in('kecamatan'))),
            'portal_linmas_desa' => (string)max(0, (int)preg_replace('/\D/', '', p_in('desa'))),
            'portal_linmas_anggota' => (string)max(0, (int)preg_replace('/\D/', '', p_in('anggota'))),
            'portal_linmas_poskamling' => (string)max(0, (int)preg_replace('/\D/', '', p_in('poskamling'))),
        ];
        try {
            $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $sql = 'INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v';
            } else {
                $sql = 'INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)';
            }
            $st = $pdo->prepare($sql);
            foreach ($fields as $key => $value) $st->execute([$key, $value]);
            $_SESSION['portal_admin_flash'] = ['type' => 'success', 'message' => 'Profil Aslinmas / Linmas berhasil diperbarui.'];
            header('Location: ' . purl('admin/'));
            exit;
        } catch (Throwable $e) {
            $errors[] = 'Profil belum dapat disimpan. Periksa tabel pengaturan pada database Satpol PP.';
        }
    }
}
$d = p_data(); $lm = $d['linmas'];
function linmas_lines_value(array $lines): string { return implode("\n", $lines); }
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Profil Linmas · Administrator Website</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
</head><body class="portal-admin">
<?php require_once __DIR__ . '/_nav.php'; adm_topbar($admin ?? null, 'beranda'); ?>
<main class="admin-main narrow-admin"><section class="admin-welcome"><div><span class="eyebrow">Pengelolaan Aslinmas / Linmas</span><h1>Profil Aslinmas.</h1><p>Perbarui informasi yang ditampilkan pada halaman profil dan kartu satuan di website utama.</p></div><a class="visit-site" href="<?= e(purl('profil.php#linmas')) ?>" target="_blank" rel="noopener">Lihat profil <span>↗</span></a></section>
<?php foreach ($errors as $err): ?><div class="admin-alert error"><?= e($err) ?></div><?php endforeach; ?>
<?php if ($lokal): ?><div class="admin-alert"><b>MySQL Satpol PP belum terhubung.</b> Perubahan disimpan di penyimpanan lokal website dan tetap tampil di halaman publik.<?php if (unit_last_error('satpolpp') !== ''): ?> <small>Sebab: <?= e(unit_last_error('satpolpp')) ?></small><?php endif; ?></div><?php endif; ?>
<form class="linmas-editor" method="post" action="<?= e(purl('admin/linmas.php')) ?>">
  <?= p_csrf_field() ?>
  <div class="editor-title"><img src="<?= e(purl('assets/img/logo-aslinmas.png')) ?>" alt="Logo Linmas"><div><h2>Informasi publik Aslinmas / Linmas</h2><p>Gunakan informasi resmi yang sudah disetujui instansi.</p></div></div>
  <label for="nama">Nama satuan</label><input id="nama" name="nama" maxlength="140" required value="<?= e($lm['nama']) ?>">
  <label for="subjudul">Keterangan singkat</label><input id="subjudul" name="subjudul" maxlength="180" value="<?= e($lm['subjudul']) ?>">
  <label for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi" rows="4" maxlength="900"><?= e($lm['deskripsi']) ?></textarea>
  <label for="visi">Visi</label><textarea id="visi" name="visi" rows="3" maxlength="900"><?= e($lm['visi']) ?></textarea>
  <label for="misi">Misi <small>(satu butir per baris)</small></label><textarea id="misi" name="misi" rows="5" maxlength="1600"><?= e($lm['misi']) ?></textarea>
  <label for="tugas">Tugas / fokus layanan <small>(satu butir per baris)</small></label><textarea id="tugas" name="tugas" rows="5" maxlength="1600"><?= e(linmas_lines_value($lm['tugas'])) ?></textarea>
  <label for="kecamatan">Jumlah kecamatan terlayani</label><input id="kecamatan" name="kecamatan" inputmode="numeric" maxlength="4" value="<?= e((string)($lm['angka'][0]['n'] ?? 26)) ?>">
  <label for="desa">Jumlah desa dan kelurahan</label><input id="desa" name="desa" inputmode="numeric" maxlength="5" value="<?= e((string)($lm['angka'][1]['n'] ?? 343)) ?>">
  <label for="anggota">Jumlah personel aktif Satlinmas <small>(tampil di kartu Satlinmas di Beranda)</small></label><input id="anggota" name="anggota" inputmode="numeric" maxlength="7" value="<?= e((string)$lm['personel']) ?>">
  <label for="poskamling">Jumlah pos kamling se-Kabupaten Majalengka <small>(tampil di kartu Satlinmas di Beranda)</small></label><input id="poskamling" name="poskamling" inputmode="numeric" maxlength="7" value="<?= e((string)$lm['poskamling']) ?>">
  <div class="editor-actions"><a class="visit-site secondary" href="<?= e(purl('admin/')) ?>">Batal</a><button type="submit" class="primary-submit">Simpan perubahan <span>✓</span></button></div>
</form><footer class="admin-footer">© <?= date('Y') ?> Pemerintah Kabupaten Majalengka</footer></main></body></html>
