<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_nav.php';

$unit = (string)($_POST['unit'] ?? $_GET['unit'] ?? 'satpolpp');
if (!in_array($unit, ['satpolpp', 'damkar'], true)) $unit = 'satpolpp';
$isSp = $unit === 'satpolpp';
$unitName = $isSp ? 'Satpol PP' : 'Pemadam Kebakaran';
$pdo = unit_pdo($unit);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$action = (string)($_GET['aksi'] ?? '');
$errors = [];
$message = '';

function admin_personel_delete_photo(string $unit, ?string $stored): void {
    $stored = (string)$stored;
    if ($stored === '' || str_contains($stored, '..')) return;
    if ($unit === 'satpolpp') {
        // Foto lama SI-PRAJA berada di uploads/foto; foto baru portal berada di uploads/personel.
        $folders = ['uploads/personel', 'uploads/foto'];
        $root = PORTAL_ROOT . '/satpolpp';
    } else {
        $folders = ['personel'];
        $root = PORTAL_ROOT . '/damkar/uploads';
    }
    foreach ($folders as $folder) {
        $prefix = rtrim($folder, '/') . '/';
        if (!str_starts_with($stored, $prefix)) continue;
        $base = realpath($root . '/' . $folder);
        $file = realpath($root . '/' . $stored);
        if ($base && $file && str_starts_with($file, $base . DIRECTORY_SEPARATOR) && is_file($file)) @unlink($file);
        return;
    }
}

function admin_personel_input(string $key, int $max = 255): string {
    return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
}

if ($pdo) { require_once __DIR__ . '/../portal/kta.php'; kta_pastikan_kolom($pdo, 'personel', 'status_nikah'); }
if (!$pdo) {
    $errors[] = 'Database ' . $unitName . ' belum tersambung. Periksa koneksi pada menu Cek & Perbaiki.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.';
    } else {
        try {
            $do = (string)($_POST['do'] ?? 'simpan');
            if ($do === 'hapus') {
                $pid = (int)($_POST['id'] ?? 0);
                $st = $pdo->prepare('SELECT foto FROM personel WHERE id = ? LIMIT 1');
                $st->execute([$pid]);
                $old = $st->fetch(PDO::FETCH_ASSOC);
                if ($old) {
                    $del = $pdo->prepare('DELETE FROM personel WHERE id = ?');
                    $del->execute([$pid]);
                    admin_personel_delete_photo($unit, $old['foto'] ?? '');
                }
                header('Location: ' . purl(($_POST['back'] ?? '') === 'struktur' ? 'admin/struktur.php' : 'admin/personel.php?unit=' . $unit));
                exit;
            }

            $pid = (int)($_POST['id'] ?? 0);
            $old = null;
            if ($pid > 0) {
                $st = $pdo->prepare('SELECT * FROM personel WHERE id = ? LIMIT 1');
                $st->execute([$pid]);
                $old = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                if (!$old) throw new RuntimeException('Data anggota tidak ditemukan.');
            }
            $nama = admin_personel_input('nama', 120);
            $jabatan = admin_personel_input('jabatan', 150);
            if ($nama === '' || $jabatan === '') throw new RuntimeException('Nama lengkap dan jabatan wajib diisi.');

            if ($isSp) {
                $data = [
                    'nip' => admin_personel_input('nip', 30),
                    'nama' => $nama,
                    'jk' => admin_personel_input('jk', 12),
                    'tempat_lahir' => admin_personel_input('tempat_lahir', 80),
                    'tgl_lahir' => admin_personel_input('tgl_lahir', 10) ?: null,
                    'pangkat' => admin_personel_input('pangkat', 80),
                    'jabatan' => $jabatan,
                    'bidang' => admin_personel_input('bidang', 120),
                    'status' => admin_personel_input('status', 30) ?: 'PNS',
                    'pendidikan' => admin_personel_input('pendidikan', 80),
                    'telp' => admin_personel_input('telp', 30),
                    'alamat' => admin_personel_input('alamat', 1000),
                    'tampil' => isset($_POST['tampil']) ? 1 : 0,
                    'aktif' => isset($_POST['aktif']) ? 1 : 0,
                    'urutan' => max(0, min(9999, (int)($_POST['urutan'] ?? 99))),
                ];
            } else {
                $data = [
                    'nip' => admin_personel_input('nip', 30) ?: null,
                    'nama' => $nama,
                    'jabatan' => $jabatan,
                    'kategori' => in_array($_POST['kategori'] ?? '', ['pimpinan', 'struktural', 'regu'], true) ? (string)$_POST['kategori'] : 'regu',
                    'pangkat' => admin_personel_input('pangkat', 80) ?: null,
                    'tempat_lahir' => admin_personel_input('tempat_lahir', 80) ?: null,
                    'tgl_lahir' => admin_personel_input('tgl_lahir', 10) ?: null,
                    'jk' => in_array($_POST['jk'] ?? '', ['L', 'P'], true) ? (string)$_POST['jk'] : null,
                    'agama' => admin_personel_input('agama', 30) ?: null,
                    'pendidikan' => admin_personel_input('pendidikan', 100) ?: null,
                    'alamat' => admin_personel_input('alamat', 255) ?: null,
                    'telepon' => admin_personel_input('telp', 30) ?: null,
                    'email' => admin_personel_input('email', 100) ?: null,
                    'tmt' => admin_personel_input('tmt', 10) ?: null,
                    'sertifikasi' => admin_personel_input('sertifikasi', 255) ?: null,
                    'bio' => admin_personel_input('bio', 3000) ?: null,
                    'urut' => max(0, min(9999, (int)($_POST['urutan'] ?? 99))),
                    'tampil' => isset($_POST['tampil']) ? 1 : 0,
                ];
                if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('Format email anggota tidak valid.');
                }
            }

            $data['status_nikah'] = in_array(admin_personel_input('status_nikah', 20), ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'], true) ? admin_personel_input('status_nikah', 20) : null;
            $upload = p_upload('foto', $unit, 'uploads/personel', ['jpg', 'jpeg', 'png', 'webp'], 3);
            if ($upload) {
                $storedPhoto = $isSp ? $upload['path'] : preg_replace('~^uploads/~', '', $upload['path']);
                $data['foto'] = $storedPhoto;
            }
            if ($old && !$upload && array_key_exists('foto', $old)) $data['foto'] = $old['foto'];

            if ($old) {
                $sets = implode(', ', array_map(static fn($c) => "`$c` = ?", array_keys($data)));
                $vals = array_values($data);
                $vals[] = $pid;
                $st = $pdo->prepare("UPDATE personel SET $sets WHERE id = ?");
                $st->execute($vals);
                if ($upload) admin_personel_delete_photo($unit, $old['foto'] ?? '');
            } else {
                $cols = array_keys($data);
                $quoted = implode(', ', array_map(static fn($c) => "`$c`", $cols));
                $marks = implode(', ', array_fill(0, count($cols), '?'));
                $st = $pdo->prepare("INSERT INTO personel ($quoted) VALUES ($marks)");
                $st->execute(array_values($data));
            }
            header('Location: ' . purl('admin/personel.php?unit=' . $unit . '&tersimpan=1'));
            exit;
        } catch (Throwable $e) {
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Perubahan belum dapat disimpan. Periksa struktur tabel dan izin folder foto.';
        }
    }
}

if (isset($_GET['tersimpan'])) $message = 'Data anggota berhasil disimpan.';
$row = null;
if ($pdo && $id > 0) {
    try {
        $st = $pdo->prepare('SELECT * FROM personel WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) { $errors[] = 'Data anggota belum dapat dibaca.'; }
}
$editing = $action === 'ubah' && $row;
$adding = $action === 'baru';
$list = [];
if ($pdo) {
    $order = $isSp ? 'urutan' : 'urut';
    try { $list = $pdo->query("SELECT * FROM personel ORDER BY `$order`, id")->fetchAll(PDO::FETCH_ASSOC); }
    catch (Throwable $e) { $errors[] = 'Tabel personel belum tersedia pada database ' . $unitName . '.'; }
}
$base = ['nama'=>'','nip'=>'','jabatan'=>'','pangkat'=>'','pendidikan'=>'','tempat_lahir'=>'','tgl_lahir'=>'','status_nikah'=>'','alamat'=>'','telp'=>'','email'=>'','foto'=>'','bio'=>'','tmt'=>'','sertifikasi'=>'','agama'=>'','jk'=>$isSp?'Laki-laki':'L','bidang'=>'','status'=>'PNS','kategori'=>'regu','urutan'=>99,'tampil'=>1,'aktif'=>1];
$v = array_merge($base, $row ?: []);
if ($isSp) $v['telp'] = $v['telp'] ?? '';
else $v['telp'] = $v['telepon'] ?? '';
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title>Data Anggota <?= e($unitName) ?> · Administrator Website</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
<style>
.member-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:-12px 0 26px}.member-panel{border:1px solid var(--line);border-radius:20px;background:linear-gradient(150deg,rgba(18,33,57,.92),rgba(10,19,34,.96));padding:22px;margin-bottom:20px}.member-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.member-field label{display:block;font-size:11px;font-weight:700;color:#cbd7e9;margin-bottom:7px}.member-field input,.member-field select,.member-field textarea{width:100%;min-width:0;border:1px solid rgba(157,177,207,.22);border-radius:10px;background:rgba(3,11,23,.65);color:#edf3fc;padding:11px 12px;font:inherit;font-size:12px}.member-field textarea{min-height:78px;resize:vertical}.member-field .hint{display:block;color:var(--muted);font-size:10px;margin-top:6px}.member-photo{width:74px;height:74px;object-fit:cover;border-radius:14px;border:1px solid var(--line);background:#101e34}.member-list{width:100%;border-collapse:collapse;font-size:12px}.member-list th,.member-list td{padding:12px 10px;border-bottom:1px solid rgba(157,177,207,.13);text-align:left;vertical-align:middle}.member-list th{color:#9eafc8;font-size:10px;text-transform:uppercase;letter-spacing:.07em}.member-list td small{display:block;color:var(--muted);font-size:10px;margin-top:3px}.member-person{display:flex;align-items:center;gap:10px;min-width:180px}.member-person b{display:block}.member-actions{display:flex;gap:7px;align-items:center}.member-actions .visit-site{padding:7px 11px;gap:7px}.member-checks{display:flex;gap:18px;flex-wrap:wrap;margin-top:14px;color:#cbd7e9;font-size:11px}.member-checks label{display:flex;align-items:center;gap:7px}.member-actions-row{display:flex;justify-content:flex-end;gap:10px;margin-top:18px;flex-wrap:wrap}.member-empty{text-align:center;padding:35px;color:var(--muted)}
@media(max-width:760px){.member-form-grid{grid-template-columns:1fr 1fr}.member-list{min-width:700px}.member-table-scroll{overflow:auto}}
@media(max-width:500px){.member-form-grid{grid-template-columns:1fr}}
</style>
</head><body class="portal-admin">
<?php adm_topbar($admin, 'personel'); ?>
<main class="admin-main">
  <section class="admin-welcome"><div><span class="eyebrow">Pengelolaan satuan</span><h1>Data anggota.</h1><p>Kelola foto, nama lengkap, jabatan, pangkat, pendidikan, dan biodata <?= e($unitName) ?> di satu panel website terpadu.</p></div><a class="visit-site secondary" href="<?= e(purl('admin/')) ?>">← Kembali ke panel</a></section>
  <nav class="member-tabs" aria-label="Pilih satuan">
    <a class="visit-site <?= $isSp ? '' : 'secondary' ?>" href="<?= e(purl('admin/personel.php?unit=satpolpp')) ?>">Satpol PP</a>
    <a class="visit-site <?= !$isSp ? '' : 'secondary' ?>" href="<?= e(purl('admin/personel.php?unit=damkar')) ?>">Pemadam Kebakaran</a>
    <a class="visit-site secondary" href="<?= e(purl('admin/struktur.php')) ?>">Atur struktur organisasi →</a>
  </nav>
  <?php if ($message): ?><div class="admin-alert success"><?= e($message) ?></div><?php endif; ?>
  <?php foreach ($errors as $error): ?><div class="admin-alert error"><?= e($error) ?></div><?php endforeach; ?>
  <?php if ($adding || $editing): ?>
    <form class="member-panel" method="post" enctype="multipart/form-data" action="<?= e(purl('admin/personel.php?unit=' . $unit . ($editing ? '&aksi=ubah&id=' . (int)$row['id'] : '&aksi=baru'))) ?>">
      <?= p_csrf_field() ?><input type="hidden" name="unit" value="<?= e($unit) ?>"><input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>"><input type="hidden" name="do" value="simpan">
      <div class="section-heading"><div><h2><?= $editing ? 'Ubah data anggota' : 'Tambah anggota baru' ?></h2><p>Foto PNG/JPG/WebP maksimal 3 MB.</p></div></div>
      <div class="member-form-grid">
        <div class="member-field"><label for="nama">Nama lengkap *</label><input id="nama" name="nama" required maxlength="120" value="<?= e($v['nama']) ?>"></div>
        <div class="member-field"><label for="nip">NIP / NRP</label><input id="nip" name="nip" maxlength="30" value="<?= e($v['nip']) ?>"></div>
        <div class="member-field"><label for="jabatan">Jabatan *</label><input id="jabatan" name="jabatan" required maxlength="150" value="<?= e($v['jabatan']) ?>"></div>
        <?php if ($isSp): ?>
          <div class="member-field"><label for="bidang">Bidang / Seksi</label><input id="bidang" name="bidang" maxlength="120" value="<?= e($v['bidang']) ?>"></div>
          <div class="member-field"><label for="status">Status kepegawaian</label><select id="status" name="status"><?php foreach (['PNS','PPPK','Non-ASN / Honorer'] as $x): ?><option value="<?= e($x) ?>" <?= $v['status'] === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
          <div class="member-field"><label for="jk">Jenis kelamin</label><select id="jk" name="jk"><?php foreach (['Laki-laki','Perempuan'] as $x): ?><option value="<?= e($x) ?>" <?= $v['jk'] === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
        <?php else: ?>
          <div class="member-field"><label for="kategori">Kelompok anggota</label><select id="kategori" name="kategori"><?php foreach (['pimpinan'=>'Pimpinan','struktural'=>'Struktural','regu'=>'Regu jaga'] as $k=>$x): ?><option value="<?= e($k) ?>" <?= $v['kategori'] === $k ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
          <div class="member-field"><label for="jk">Jenis kelamin</label><select id="jk" name="jk"><option value="L" <?= $v['jk'] === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $v['jk'] === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
        <?php endif; ?>
        <div class="member-field"><label for="pangkat">Pangkat / Golongan</label><input id="pangkat" name="pangkat" maxlength="80" value="<?= e($v['pangkat']) ?>"></div>
        <div class="member-field"><label for="pendidikan">Pendidikan terakhir</label><input id="pendidikan" name="pendidikan" maxlength="100" value="<?= e($v['pendidikan']) ?>"></div>
        <div class="member-field"><label for="tempat_lahir">Tempat lahir</label><input id="tempat_lahir" name="tempat_lahir" maxlength="80" value="<?= e($v['tempat_lahir']) ?>"></div>
        <div class="member-field"><label for="tgl_lahir">Tanggal lahir</label><input id="tgl_lahir" type="date" name="tgl_lahir" value="<?= e($v['tgl_lahir']) ?>"></div>
        <div class="member-field"><label for="status_nikah">Status pernikahan</label><select id="status_nikah" name="status_nikah"><option value="">—</option><?php foreach (['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'] as $sn): ?><option<?= ($v['status_nikah'] ?? '') === $sn ? ' selected' : '' ?>><?= e($sn) ?></option><?php endforeach; ?></select></div>
        <?php if (!$isSp): ?>
          <div class="member-field"><label for="agama">Agama</label><input id="agama" name="agama" maxlength="30" value="<?= e($v['agama']) ?>"></div>
          <div class="member-field"><label for="tmt">Mulai bertugas (TMT)</label><input id="tmt" type="date" name="tmt" value="<?= e($v['tmt']) ?>"></div>
          <div class="member-field"><label for="sertifikasi">Sertifikasi / Diklat</label><input id="sertifikasi" name="sertifikasi" maxlength="255" value="<?= e($v['sertifikasi']) ?>"></div>
          <div class="member-field"><label for="email">Email anggota</label><input id="email" type="email" name="email" maxlength="100" value="<?= e($v['email']) ?>"></div>
        <?php endif; ?>
        <div class="member-field"><label for="telp">Telepon / WhatsApp</label><input id="telp" name="telp" maxlength="30" value="<?= e($v['telp']) ?>"></div>
        <div class="member-field"><label for="urutan">Urutan tampil</label><input id="urutan" type="number" min="0" max="9999" name="urutan" value="<?= (int)$v[$isSp ? 'urutan' : 'urut'] ?>"></div>
        <div class="member-field"><label for="foto">Foto anggota (PNG / JPG)</label><input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp"><span class="hint">Kosongkan jika ingin memakai foto yang lama.</span></div>
        <?php if (!empty($v['foto'])): ?><div class="member-field"><label>Foto saat ini</label><img class="member-photo" src="<?= e(p_foto($unit, (string)$v['foto'])) ?>" alt="Foto <?= e($v['nama']) ?>"></div><?php endif; ?>
        <div class="member-field" style="grid-column:1/-1"><label for="alamat">Alamat</label><textarea id="alamat" name="alamat" maxlength="1000"><?= e($v['alamat']) ?></textarea></div>
        <?php if (!$isSp): ?><div class="member-field" style="grid-column:1/-1"><label for="bio">Profil singkat</label><textarea id="bio" name="bio" maxlength="3000"><?= e($v['bio']) ?></textarea></div><?php endif; ?>
      </div>
      <div class="member-checks">
        <label><input type="checkbox" name="tampil" value="1" <?= !empty($v['tampil']) ? 'checked' : '' ?>> Tampilkan di website</label>
        <?php if ($isSp): ?><label><input type="checkbox" name="aktif" value="1" <?= !empty($v['aktif']) ? 'checked' : '' ?>> Anggota aktif</label><?php endif; ?>
      </div>
      <div class="member-actions-row"><a class="visit-site secondary" href="<?= e(purl('admin/personel.php?unit=' . $unit)) ?>">Batal</a><button type="submit" class="visit-site">Simpan anggota ✓</button></div>
    </form>
  <?php else: ?>
    <section class="member-panel">
      <div class="section-heading"><div><h2>Anggota <?= e($unitName) ?></h2><p><?= count($list) ?> data anggota tersimpan. Foto, nama, dan jabatan yang ditampilkan di halaman publik mengikuti status tampil.</p></div><a class="visit-site" href="<?= e(purl('admin/personel.php?unit=' . $unit . '&aksi=baru')) ?>">＋ Tambah anggota</a></div>
      <?php if (!$list): ?><div class="member-empty"><b>Belum ada anggota.</b><p>Tambahkan data anggota, lengkap dengan foto PNG atau JPG.</p></div>
      <?php else: ?><div class="member-table-scroll"><table class="member-list"><thead><tr><th>Anggota</th><th>Jabatan</th><th><?= $isSp ? 'Bidang' : 'Kelompok' ?></th><th>Status website</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($list as $item): ?><tr>
          <td><div class="member-person"><?php $photo = p_foto($unit, (string)($item['foto'] ?? '')); ?><?php if ($photo): ?><img class="member-photo" src="<?= e($photo) ?>" alt="" loading="lazy"><?php else: ?><span class="member-photo" style="display:grid;place-items:center;color:#8798b3">—</span><?php endif; ?><span><b><?= e($item['nama']) ?></b><small><?= e($item['nip'] ?? '') ?></small></span></div></td>
          <td><?= e($item['jabatan']) ?></td>
          <td><?= e($isSp ? ($item['bidang'] ?? '—') : ucfirst((string)($item['kategori'] ?? 'regu'))) ?></td>
          <td><?= !empty($item['tampil']) && (!$isSp || !empty($item['aktif'])) ? '<span class="task-badge">Tampil</span>' : '<span class="task-badge">Disembunyikan</span>' ?></td>
          <td><div class="member-actions"><a class="visit-site secondary" href="<?= e(purl('admin/personel.php?unit=' . $unit . '&aksi=ubah&id=' . (int)$item['id'])) ?>">Ubah</a><form method="post" onsubmit="return confirm('Hapus data anggota ini?')"><?= p_csrf_field() ?><input type="hidden" name="unit" value="<?= e($unit) ?>"><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button type="submit" class="visit-site secondary">Hapus</button></form></div></td>
        </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
  <?php endif; ?>
  <footer class="admin-footer">Data anggota tersimpan pada database <?= e($unitName) ?> yang sudah digunakan website ini.</footer>
</main></body></html>
