<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$isAdmin = can('admin'); $isOp = can('operator');

/** Cadangan: seluruh data sebagai berkas SQL (INSERT) yang bisa diimpor ulang. */
function dump_sql(): string {
    $out = "-- Cadangan SI-PRAJA " . date('c') . "\n-- Impor ke database kosong yang sudah memiliki tabel (jalankan install.php dulu).\nSET NAMES utf8mb4;\n\n";
    foreach (['settings', 'users', 'surat_masuk', 'surat_keluar', 'disposisi', 'template_surat', 'logos', 'personel', 'pengaduan', 'berita', 'log_aktivitas'] as $t) {
        $out .= "-- Tabel $t\nDELETE FROM $t;\n";
        foreach (db()->query("SELECT * FROM $t") as $r) {
            $cols = implode(',', array_keys($r));
            $vals = implode(',', array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string)$v), array_values($r)));
            $out .= "INSERT INTO $t ($cols) VALUES ($vals);\n";
        }
        $out .= "\n";
    }
    return $out;
}

if ($isAdmin && get('backup') === '1') {
    log_act('Cadangan data', 'Unduh SQL');
    $tmp = tempnam(sys_get_temp_dir(), 'bk'); file_put_contents($tmp, dump_sql());
    $z = new ZipArchive(); $zf = tempnam(sys_get_temp_dir(), 'bz'); $z->open($zf, ZipArchive::OVERWRITE);
    $z->addFile($tmp, 'database.sql');
    foreach (['uploads', 'storage/private'] as $dir) {
        $base = APP_ROOT . '/' . $dir;
        if (!is_dir($base)) continue;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $f) if ($f->isFile()) $z->addFile($f->getPathname(), $dir . '/' . substr($f->getPathname(), strlen($base) + 1));
    }
    $z->close(); @unlink($tmp);
    send_temp_file($zf, 'Cadangan_SIPRAJA_' . date('Ymd_His') . '.zip');
}

if (is_post()) {
    csrf_check();
    try {
        $do = post('do');
        if ($do === 'akun') {
            $nama = post('nama'); if ($nama === '') throw new RuntimeException('Nama wajib diisi.');
            $lahir = post('tgl_lahir');
            $d = ['nama' => $nama, 'jabatan' => post('jabatan'), 'telp' => post('telp'), 'tempat_lahir' => post('tempat_lahir'), 'alamat' => post('alamat'),
                  'tgl_lahir' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $lahir) ? $lahir : null, 'jk' => in_array(post('jk'), ['Laki-laki', 'Perempuan'], true) ? post('jk') : null];
            $up = save_upload('foto', 'foto', ['jpg', 'jpeg', 'png', 'webp'], 2);
            if ($up) { delete_file($u['foto']); $d['foto'] = $up['path']; }
            update('users', (int)$u['id'], $d); flash('success', 'Data akun diperbarui.');
        } elseif ($do === 'nik') {
            [$okN, $res] = nik_verify(post('nik'));
            if (!$okN) throw new RuntimeException($res);
            $ocrNik = nik_clean(post('ktp_ocr_nik'));
            if ($ocrNik !== '' && !hash_equals($res['nik'], $ocrNik)) throw new RuntimeException('NIK yang terbaca dari foto berbeda dengan NIK yang diverifikasi. Periksa foto atau nomor NIK.');
            if (val('SELECT 1 FROM users WHERE nik_hash=? AND id<>?', [$res['hash'], $u['id']])) throw new RuntimeException('NIK ini sudah terdaftar pada akun lain.');

            // Jika API Dukcapil resmi tersedia, datanya menjadi sumber utama. Jika belum,
            // gunakan hasil OCR lokal yang sudah diperiksa/dapat dikoreksi oleh pengguna.
            $namaOcr = trim(post('ktp_nama'));
            $alamatOcr = trim(post('ktp_alamat'));
            $tempatOcr = trim(post('ktp_tempat_lahir'));
            $tanggalOcr = trim(post('ktp_tgl_lahir'));
            $jkOcr = trim(post('ktp_jk'));
            if ($namaOcr !== '' && (mb_strlen($namaOcr) < 3 || mb_strlen($namaOcr) > 120)) throw new RuntimeException('Nama hasil pembacaan KTP harus 3–120 karakter.');
            if ($tanggalOcr !== '' && $tanggalOcr !== $res['lahir']) throw new RuntimeException('Tanggal lahir pada foto tidak sama dengan tanggal yang terbaca dari NIK. Periksa atau koreksi tanggal lahir.');
            if ($jkOcr !== '' && !in_array($jkOcr, ['Laki-laki', 'Perempuan'], true)) throw new RuntimeException('Jenis kelamin hasil pembacaan tidak dikenali.');
            if ($jkOcr !== '' && $jkOcr !== $res['jk']) throw new RuntimeException('Jenis kelamin pada foto berbeda dengan informasi yang terbaca dari NIK. Periksa kembali.');
            $d = ['nik_hash' => $res['hash'], 'nik_mask' => $res['mask'], 'tgl_lahir' => $res['lahir'], 'jk' => $res['jk']];
            $namaFinal = $res['nama'] !== '' ? $res['nama'] : $namaOcr;
            $alamatFinal = $res['alamat'] !== '' ? $res['alamat'] : $alamatOcr;
            $tempatFinal = $res['tempat_lahir'] !== '' ? $res['tempat_lahir'] : $tempatOcr;
            if ($namaFinal !== '') $d['nama'] = mb_substr($namaFinal, 0, 120);
            if ($alamatFinal !== '') $d['alamat'] = mb_substr($alamatFinal, 0, 255);
            if ($tempatFinal !== '') $d['tempat_lahir'] = mb_substr($tempatFinal, 0, 80);
            update('users', (int)$u['id'], $d); log_act('Verifikasi KTP', $res['mask']);
            flash('success', $res['via'] === 'dukcapil'
                ? 'NIK cocok dengan layanan Dukcapil. Data profil diperbarui; periksa kembali hasilnya.'
                : 'Format NIK berhasil diperiksa dan data teks foto KTP diterapkan. Ini bukan validasi keaslian/registrasi Dukcapil; periksa kembali hasil pembacaan.');
        } elseif ($do === 'sandi') {
            $row = row('SELECT password FROM users WHERE id=?', [$u['id']]);
            if (!password_verify((string)($_POST['lama'] ?? ''), $row['password'])) throw new RuntimeException('Kata sandi lama tidak cocok.');
            $baru = (string)($_POST['baru'] ?? '');
            if (strlen($baru) < 8) throw new RuntimeException('Kata sandi baru minimal 8 karakter.');
            if ($baru !== (string)($_POST['baru2'] ?? '')) throw new RuntimeException('Pengulangan kata sandi baru tidak sama.');
            q('UPDATE users SET password=? WHERE id=?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
            log_act('Ganti kata sandi'); flash('success', 'Kata sandi berhasil diganti.');
        } elseif ($do === 'instansi' && $isOp) {
            foreach (['pejabat_jabatan', 'pejabat_nama', 'pejabat_pangkat', 'pejabat_nip', 'kode_instansi', 'format_nomor'] as $k) if (isset($_POST[$k])) set_setting($k, trim((string)$_POST[$k]));
            log_act('Ubah pengaturan surat'); flash('success', 'Pengaturan surat disimpan.');
        } elseif ($do === 'kosongkan' && $isAdmin) {
            if (post('konfirmasi') !== 'KOSONGKAN') throw new RuntimeException('Ketik KOSONGKAN (huruf besar) untuk memastikan.');
            foreach (['disposisi', 'surat_masuk', 'surat_keluar', 'pengaduan', 'berita', 'personel', 'log_aktivitas'] as $t) q("DELETE FROM $t");
            foreach (['storage/private', 'uploads/berita', 'uploads/foto'] as $d) foreach (glob(APP_ROOT . "/$d/*/*") ?: [] as $f) if (is_file($f)) @unlink($f);
            foreach (['storage/private', 'uploads/berita', 'uploads/foto'] as $d) foreach (glob(APP_ROOT . "/$d/*") ?: [] as $f) if (is_file($f) && basename($f) !== 'index.html') @unlink($f);
            log_act('Kosongkan data', 'Data surat, pengaduan, berita, personel dihapus');
            flash('success', 'Data operasional dikosongkan. Akun, template, logo, dan profil tetap ada.');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect('admin/pengaturan.php');
}
$S = settings(true); $me = current_user();
admin_header('Pengaturan', 'pengaturan.php');
page_head('Pengaturan', 'Akun Anda' . ($isOp ? ', penomoran surat, dan penandatangan' : '') . '.');
?>
<div class="grid g2">
  <form method="post" enctype="multipart/form-data" class="card form"><?= csrf_field() ?><input type="hidden" name="do" value="akun"><div class="card-h"><h3>Akun saya</h3></div>
    <div class="row-flex" style="margin-bottom:14px"><?= avatar($me['foto'], $me['nama'], 64) ?><div><b><?= e($me['username']) ?></b><div class="t-sub"><?= e(ROLE_LABEL[$me['role']]) ?></div></div></div>
    <div class="field"><label class="lbl">Nama lengkap</label><input class="inp" name="nama" required value="<?= e($me['nama']) ?>"></div>
    <div class="grid2"><div class="field"><label class="lbl">Jabatan</label><input class="inp" name="jabatan" value="<?= e($me['jabatan']) ?>"></div><div class="field"><label class="lbl">Telepon</label><input class="inp" name="telp" value="<?= e($me['telp']) ?>"></div></div>
    <div class="grid2"><div class="field"><label class="lbl">Tempat lahir</label><input class="inp" name="tempat_lahir" value="<?= e($me['tempat_lahir'] ?? '') ?>"></div><div class="field"><label class="lbl">Tanggal lahir</label><input class="inp" type="date" name="tgl_lahir" value="<?= e($me['tgl_lahir'] ?? '') ?>"></div></div>
    <div class="grid2"><div class="field"><label class="lbl">Jenis kelamin</label><select class="inp" name="jk"><option value="">—</option><?php foreach (['Laki-laki', 'Perempuan'] as $j): ?><option <?= ($me['jk'] ?? '') === $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?></select></div><div class="field"><label class="lbl">NIK</label><input class="inp" value="<?= e($me['nik_mask'] ?: 'Belum diverifikasi') ?>" readonly></div></div>
    <div class="field"><label class="lbl">Alamat</label><input class="inp" name="alamat" value="<?= e($me['alamat'] ?? '') ?>"></div>
    <div class="field"><label class="lbl">Foto profil</label><input class="inp" type="file" name="foto" accept="image/jpeg,image/png,image/webp"></div><button class="btn btn-primary"><?= icon('save', 16) ?> Simpan</button></form>
  <form method="post" class="card form" autocomplete="off" id="ktp-verify-form"><?= csrf_field() ?><input type="hidden" name="do" value="nik"><div class="card-h"><h3>Verifikasi &amp; baca KTP otomatis</h3></div>
    <p class="hint" style="margin:0 0 10px">Pilih foto KTP yang jelas. Nama, tempat/tanggal lahir, jenis kelamin, dan alamat akan dibaca otomatis agar kolom profil lebih cepat terisi.</p>
    <div class="field"><label class="lbl" for="ktp-image">Foto KTP (JPG, PNG, WEBP; maksimal 8 MB)</label><input class="inp" type="file" id="ktp-image" data-ktp-file accept="image/jpeg,image/png,image/webp"><p class="hint" data-ktp-status>Foto diproses di browser; gambar tidak dikirim atau disimpan oleh situs.</p><p class="hint" data-ktp-summary></p></div>
    <input type="hidden" name="ktp_ocr_nik" value="">
    <div class="field"><label class="lbl">NIK (16 digit)</label><input class="inp" id="nik" name="nik" inputmode="numeric" maxlength="19" placeholder="3210 •••• •••• ••••" required></div>
    <div class="field"><label class="lbl">Nama sesuai KTP</label><input class="inp" name="ktp_nama" maxlength="120" placeholder="Akan terisi dari foto, dapat dikoreksi"></div>
    <div class="grid2"><div class="field"><label class="lbl">Tempat lahir</label><input class="inp" name="ktp_tempat_lahir" maxlength="80"></div><div class="field"><label class="lbl">Tanggal lahir (dibaca dari NIK/foto)</label><input class="inp" type="date" name="ktp_tgl_lahir"></div></div>
    <div class="field"><label class="lbl">Jenis kelamin (dari NIK)</label><select class="inp" name="ktp_jk"><option value="">— terbaca dari NIK —</option><option>Laki-laki</option><option>Perempuan</option></select></div>
    <div class="field"><label class="lbl">Alamat sesuai KTP</label><textarea class="inp" name="ktp_alamat" rows="3" maxlength="255" placeholder="Akan terisi dari foto, dapat dikoreksi"></textarea></div>
    <p class="hint">Tanpa koneksi ke layanan resmi Dukcapil, sistem hanya memeriksa format NIK dan membaca teks pada foto. OCR bukan bukti keaslian KTP atau status data kependudukan. Pastikan data sudah benar sebelum menekan tombol.</p>
    <button class="btn btn-primary"><?= icon('shield', 16) ?> <?= $me['nik_mask'] ? 'Verifikasi ulang &amp; isi profil' : 'Verifikasi &amp; isi profil otomatis' ?></button></form>
  <form method="post" class="card form"><?= csrf_field() ?><input type="hidden" name="do" value="sandi"><div class="card-h"><h3>Ganti kata sandi</h3></div>
    <div class="field"><label class="lbl">Kata sandi lama</label><input class="inp" type="password" name="lama" required autocomplete="current-password"></div>
    <div class="field"><label class="lbl">Kata sandi baru <small>(min. 8 karakter)</small></label><input class="inp" type="password" name="baru" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label class="lbl">Ulangi kata sandi baru</label><input class="inp" type="password" name="baru2" required minlength="8" autocomplete="new-password"></div><button class="btn btn-primary"><?= icon('key', 16) ?> Ganti kata sandi</button></form>
</div>
<?php if ($isOp): ?>
<form method="post" class="card form mt"><?= csrf_field() ?><input type="hidden" name="do" value="instansi"><div class="card-h"><h3>Penandatangan & penomoran surat</h3></div>
  <div class="grid2"><div class="field"><label class="lbl">Jabatan penandatangan</label><input class="inp" name="pejabat_jabatan" value="<?= e($S['pejabat_jabatan'] ?? '') ?>"></div><div class="field"><label class="lbl">Nama pejabat</label><input class="inp" name="pejabat_nama" value="<?= e($S['pejabat_nama'] ?? '') ?>"></div>
    <div class="field"><label class="lbl">Pangkat / golongan</label><input class="inp" name="pejabat_pangkat" value="<?= e($S['pejabat_pangkat'] ?? '') ?>"></div><div class="field"><label class="lbl">NIP</label><input class="inp" name="pejabat_nip" value="<?= e($S['pejabat_nip'] ?? '') ?>"></div>
    <div class="field"><label class="lbl">Kode instansi pada nomor surat</label><input class="inp" name="kode_instansi" value="<?= e($S['kode_instansi'] ?? '') ?>"></div>
    <div class="field"><label class="lbl">Format nomor surat</label><input class="inp" name="format_nomor" value="<?= e($S['format_nomor'] ?? '') ?>"><p class="hint">Bisa memakai <code>{klas}</code> <code>{no}</code> <code>{kode}</code> <code>{bulan}</code> <code>{rom}</code> <code>{tahun}</code>. Contoh hasil: <code><?= e(format_nomor_keluar(12, '300', date('Y-m-d'))) ?></code></p></div></div>
  <button class="btn btn-primary"><?= icon('save', 16) ?> Simpan pengaturan</button></form>
<?php endif; ?>
<?php if ($isAdmin): ?>
<div class="grid g2 mt">
  <div class="card"><div class="card-h"><h3><?= icon('database', 18) ?> Cadangan data</h3></div><p class="muted" style="margin-top:0">Unduh seluruh data dan berkas (surat, lampiran, foto) dalam satu ZIP. Lakukan rutin, misalnya setiap minggu, dan simpan di tempat terpisah.</p><a class="btn btn-primary" href="?backup=1"><?= icon('download', 16) ?> Unduh cadangan</a></div>
  <form method="post" class="card form" data-confirm="Semua surat, pengaduan, berita, dan personel akan dihapus permanen. Lanjutkan?" data-ctitle="Kosongkan data?" data-cyes="Ya, kosongkan"><?= csrf_field() ?><input type="hidden" name="do" value="kosongkan">
    <div class="card-h"><h3 style="color:var(--err)"><?= icon('alert', 18) ?> Kosongkan data contoh</h3></div><p class="muted" style="margin-top:0">Menghapus surat, disposisi, pengaduan, berita, personel, dan log. Akun, template, logo, serta profil tetap. Berguna sebelum mulai dipakai sungguhan.</p>
    <div class="field"><label class="lbl">Ketik <b>KOSONGKAN</b> untuk memastikan</label><input class="inp" name="konfirmasi" autocomplete="off"></div><button class="btn btn-danger"><?= icon('trash', 16) ?> Kosongkan sekarang</button></form>
</div>
<?php endif; ?>
<?php admin_footer();
