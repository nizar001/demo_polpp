<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_require();
$GLOBALS['adm_active'] = 'beranda';
require __DIR__ . '/_shell.php';

$vdir = dirname(__DIR__) . '/assets/video/';
$errors = []; $ok = '';
$num = static fn(string $k): int => max(0, min(9999999, (int)preg_replace('/\D/', '', p_in($k))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba lagi.';
    } else {
        $aksi = p_in('aksi');
        if ($aksi === 'angka') {
            $kv = [
                'portal_stat_sp_personel' => $num('sp_personel'),
                'portal_stat_dk_personel' => $num('dk_personel'),
                'portal_stat_dk_laporan'  => $num('dk_laporan'),
                'portal_stat_dk_respon'   => $num('dk_respon'),
                'portal_linmas_anggota'   => $num('lm_personel'),
                'portal_linmas_poskamling'=> $num('lm_pos'),
            ];
            if (portal_setting_save($kv)) $ok = 'Angka beranda berhasil disimpan.';
            else $errors[] = 'Angka belum tersimpan. Buka menu Cek dan perbaiki untuk melihat penyebabnya.';
        } elseif ($aksi === 'video') {
            if (!is_dir($vdir) && !@mkdir($vdir, 0755, true)) $errors[] = 'Folder assets/video tidak ada dan tidak bisa dibuat.';
            elseif (!is_writable($vdir)) $errors[] = 'Folder assets/video tidak bisa ditulis. Ubah izin folder menjadi 755 atau 775.';
            else {
                $fi = new finfo(FILEINFO_MIME_TYPE);
                $saved = 0;
                // 1) Video sambutan transparan: WebM (VP9 alfa) atau MP4. Satu berkas saja, format lain dihapus.
                $f = $_FILES['video'] ?? null;
                if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    if ($f['error'] !== UPLOAD_ERR_OK) $errors[] = 'Video gagal diunggah (kode ' . (int)$f['error'] . '). Cek batas upload_max_filesize dan post_max_size di server.';
                    elseif ($f['size'] > 60 * 1048576) $errors[] = 'Video terlalu besar. Maksimal 60 MB.';
                    else {
                        $mime = (string)$fi->file($f['tmp_name']);
                        $name = in_array($mime, ['video/webm', 'video/x-matroska'], true) ? 'sambutan.webm' : ($mime === 'video/mp4' ? 'sambutan.mp4' : '');
                        if ($name === '') $errors[] = 'Video harus WebM atau MP4.';
                        elseif (move_uploaded_file($f['tmp_name'], $vdir . $name)) {
                            $saved++;
                            $lain = $name === 'sambutan.webm' ? 'sambutan.mp4' : 'sambutan.webm';
                            if (is_file($vdir . $lain)) @unlink($vdir . $lain);
                        } else $errors[] = 'Video gagal disimpan ke folder assets/video.';
                    }
                }
                // 2) Foto akhir PNG
                $f = $_FILES['png'] ?? null;
                if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    if ($f['error'] !== UPLOAD_ERR_OK) $errors[] = 'Foto akhir gagal diunggah (kode ' . (int)$f['error'] . ').';
                    elseif ($f['size'] > 8 * 1048576) $errors[] = 'Foto akhir terlalu besar. Maksimal 8 MB.';
                    elseif ((string)$fi->file($f['tmp_name']) !== 'image/png') $errors[] = 'Foto akhir harus PNG.';
                    elseif (move_uploaded_file($f['tmp_name'], $vdir . 'sambutan-akhir.png')) $saved++;
                    else $errors[] = 'Foto akhir gagal disimpan ke folder assets/video.';
                }
                if ($saved) $ok = $saved . ' berkas sambutan diganti. Muat ulang Beranda untuk melihatnya.';
                elseif (!$errors) $errors[] = 'Pilih video atau foto akhir dulu.';
            }
        } elseif ($aksi === 'hapus_video') {
            foreach (['sambutan.mp4', 'sambutan.webm'] as $n) if (is_file($vdir . $n)) @unlink($vdir . $n);
            $ok = 'Video dihapus. Beranda sekarang menampilkan gambar logo saja.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && p_in('ajax') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => !$errors, 'pesan' => $ok, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
    exit;
}
$d = p_data();
$adaMp4 = is_file($vdir . 'sambutan.mp4'); $adaWeb = is_file($vdir . 'sambutan.webm'); $adaPng = is_file($vdir . 'sambutan-akhir.png');
$vidNow = $adaWeb ? 'sambutan.webm' : ($adaMp4 ? 'sambutan.mp4' : '');
$ukuran = static fn(string $f): string => is_file($f) ? number_format(filesize($f) / 1048576, 1, ',', '.') . ' MB' : '';
$verVid = $vidNow ? (string)filemtime($vdir . $vidNow) : ''; $verPng = $adaPng ? (string)filemtime($vdir . 'sambutan-akhir.png') : '';

adm_head('Angka dan video beranda', 'Tampilan beranda', 'Angka dan video beranda.', 'Atur jumlah personel, laporan, dan video sambutan yang tampil di Beranda website.', 'index.php', 'Lihat Beranda');
if ($ok): ?><div class="admin-alert success"><?= e($ok) ?></div><?php endif;
foreach ($errors as $er): ?><div class="admin-alert error"><?= e($er) ?></div><?php endforeach; ?>
<form class="linmas-editor" method="post" action="<?= e(purl('admin/beranda.php')) ?>">
  <?= p_csrf_field() ?><input type="hidden" name="aksi" value="angka">
  <div class="editor-title"><div><h2>Jumlah di kartu satuan</h2><p>Isi angka resmi. Isi 0 untuk memakai hitungan otomatis (Satpol PP dan laporan Damkar dihitung dari database).</p></div></div>
  <div class="adm-2">
    <div><label for="sp_personel">Satpol PP: personel aktif</label><input id="sp_personel" name="sp_personel" inputmode="numeric" value="<?= e((string)(int)($d['sp']['portal_stat_sp_personel'] ?? 0)) ?>"><small class="muted">Saat ini tampil: <?= (int)$d['sp_personel'] ?></small></div>
    <div><label for="dk_personel">Damkar: personel siaga</label><input id="dk_personel" name="dk_personel" inputmode="numeric" value="<?= e((string)(int)($d['sp']['portal_stat_dk_personel'] ?? 0)) ?>"><small class="muted">Saat ini tampil: <?= (int)$d['dk_personel'] ?></small></div>
    <div><label for="dk_laporan">Damkar: laporan tercatat</label><input id="dk_laporan" name="dk_laporan" inputmode="numeric" value="<?= e((string)(int)($d['sp']['portal_stat_dk_laporan'] ?? 0)) ?>"><small class="muted">Saat ini tampil: <?= (int)$d['dk_laporan'] ?></small></div>
    <div><label for="dk_respon">Damkar: target tiba (menit)</label><input id="dk_respon" name="dk_respon" inputmode="numeric" value="<?= e((string)(int)($d['sp']['portal_stat_dk_respon'] ?? 0)) ?>"><small class="muted">Saat ini tampil: <?= (int)$d['dk_respon'] ?> menit</small></div>
    <div><label for="lm_personel">Satlinmas: personel aktif</label><input id="lm_personel" name="lm_personel" inputmode="numeric" value="<?= e((string)$d['linmas']['personel']) ?>"></div>
    <div><label for="lm_pos">Satlinmas: pos kamling se-Majalengka</label><input id="lm_pos" name="lm_pos" inputmode="numeric" value="<?= e((string)$d['linmas']['poskamling']) ?>"></div>
  </div>
  <div class="editor-actions"><a class="visit-site secondary" href="<?= e(purl('admin/linmas.php')) ?>">Ubah teks profil Satlinmas</a><button type="submit" class="primary-submit">Simpan angka <span>✓</span></button></div>
</form>

<link rel="stylesheet" href="<?= e(purl('admin/assets/upload-sambutan.css')) ?>?v=1">
<form class="linmas-editor us" id="usForm" method="post" enctype="multipart/form-data" action="<?= e(purl('admin/beranda.php')) ?>" style="margin-top:26px" novalidate>
  <?= p_csrf_field() ?><input type="hidden" name="aksi" value="video">
  <div class="editor-title"><div><h2>Video sambutan</h2><p>Video transparan diputar senyap di Beranda, lalu berhenti di foto akhir. Ganti salah satu atau keduanya.</p></div></div>

  <div class="us-grid">
    <?php foreach ([
      ['video', 'Video sambutan transparan', 'WebM (latar transparan) atau MP4 · maks 60 MB · tanpa suara', 'video/webm,video/mp4,.webm,.mp4', 60, $vidNow ? purl('assets/video/' . $vidNow) . '?v=' . $verVid : '', $vidNow ? strtoupper(pathinfo($vidNow, PATHINFO_EXTENSION)) . ' · ' . $ukuran($vdir . $vidNow) : '', 'video'],
      ['png', 'Foto akhir', 'PNG transparan · rasio 16:9 · maks 8 MB', 'image/png,.png', 8, $adaPng ? purl('assets/video/sambutan-akhir.png') . '?v=' . $verPng : '', $adaPng ? 'PNG · ' . $ukuran($vdir . 'sambutan-akhir.png') : '', 'img'],
    ] as [$field, $judul, $aturan, $accept, $mb, $src, $info, $kind]): ?>
    <div class="us-card" data-us="<?= $field ?>" data-max="<?= $mb ?>" data-kind="<?= $kind ?>">
      <div class="us-top"><b><?= e($judul) ?></b><span class="us-tag<?= $src ? '' : ' none' ?>"><?= $src ? 'Terpasang' : 'Belum ada' ?></span></div>
      <label class="us-drop" for="us_<?= $field ?>">
        <span class="us-prev">
          <?php if ($src && $kind === 'video'): ?><video src="<?= e($src) ?>" muted loop autoplay playsinline preload="metadata"></video>
          <?php elseif ($src): ?><img src="<?= e($src) ?>" alt="Foto akhir saat ini"><?php endif; ?>
        </span>
        <span class="us-cta">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
          <b>Tarik berkas ke sini</b><small>atau klik untuk memilih</small>
        </span>
        <input id="us_<?= $field ?>" type="file" name="<?= $field ?>" accept="<?= e($accept) ?>">
      </label>
      <div class="us-meta"><span class="us-info" data-now="<?= e($info) ?>"><?= e($info ?: 'Belum ada berkas') ?></span><button type="button" class="us-undo" hidden>Batal pilih</button></div>
      <p class="us-rule"><?= e($aturan) ?></p>
      <p class="us-err" role="alert" hidden></p>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="us-bar" hidden><span class="us-fill"></span></div>
  <div class="editor-actions us-act">
    <span class="us-status" aria-live="polite">Pilih berkas yang ingin diganti.</span>
    <button type="submit" class="primary-submit" disabled>Unggah dan pasang <span>↑</span></button>
  </div>
</form>
<?php if ($vidNow): ?>
<form method="post" action="<?= e(purl('admin/beranda.php')) ?>" onsubmit="return confirm('Hapus video sambutan dari Beranda? Foto akhir tetap tampil.')" style="margin-top:14px"><?= p_csrf_field() ?><input type="hidden" name="aksi" value="hapus_video"><button class="small-action danger" type="submit">Hapus video sambutan</button></form>
<?php endif; ?>
<script src="<?= e(purl('admin/assets/upload-sambutan.js')) ?>?v=1" defer></script>
<?php
adm_foot();
