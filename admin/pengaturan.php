<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_nav.php';

$tab = (string)($_POST['unit'] ?? $_GET['unit'] ?? 'satpolpp');
if (!in_array($tab, ['satpolpp', 'damkar', 'sosmed'], true)) $tab = 'satpolpp';
$errors = [];
$message = isset($_GET['tersimpan']) ? 'Pengaturan berhasil disimpan.' : '';

$fields = [
    'satpolpp' => [
        'title' => 'Kontak dan profil Satpol PP', 'unit' => 'satpolpp',
        'text' => ['alamat' => ['Alamat kantor', 255], 'telp' => ['Nomor telepon', 60], 'email' => ['Email resmi', 120], 'wa' => ['Nomor WhatsApp layanan', 60], 'jam_layanan' => ['Jam layanan', 180], 'maps_query' => ['Lokasi untuk peta', 255], 'website' => ['Alamat website resmi (opsional)', 255]],
        'long' => ['visi' => 'Visi', 'misi' => 'Misi (satu butir per baris)', 'tupoksi' => 'Tugas pokok dan fungsi', 'sejarah' => 'Sejarah singkat'],
    ],
    'damkar' => [
        'title' => 'Kontak dan profil Pemadam Kebakaran', 'unit' => 'damkar',
        'text' => ['alamat' => ['Alamat kantor', 255], 'telepon' => ['Nomor telepon', 60], 'email' => ['Email resmi', 120], 'wa' => ['Nomor WhatsApp layanan', 60], 'jam_operasional' => ['Jam siaga / operasional', 180], 'maps_query' => ['Lokasi untuk peta', 255], 'darurat' => ['Nomor darurat utama (opsional)', 60], 'darurat_2' => ['Nomor darurat tambahan (opsional)', 60]],
        'long' => ['visi' => 'Visi', 'misi' => 'Misi (satu butir per baris)', 'tugas' => 'Tugas dan fungsi', 'sejarah' => 'Sejarah singkat'],
    ],
    'sosmed' => [
        'title' => 'Tautan media sosial resmi', 'unit' => 'satpolpp',
        'text' => ['instagram' => ['Instagram', 255], 'facebook' => ['Facebook', 255], 'youtube' => ['YouTube', 255], 'twitter' => ['Twitter / X', 255]],
        'long' => [],
    ],
];
$cfg = $fields[$tab];
$store = $tab === 'sosmed' ? (unit_pdo('satpolpp') ?: portal_local_pdo()) : unit_pdo($cfg['unit']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.';
    } elseif (!$store) {
        $errors[] = 'Database pengaturan belum tersambung. Buka menu Cek & Perbaiki terlebih dahulu.';
    } else {
        $values = [];
        foreach ($cfg['text'] as $key => [$label, $max]) {
            $value = mb_substr(p_in($key), 0, $max);
            if ($key === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format ' . $label . ' tidak valid.';
            if (in_array($key, ['instagram', 'facebook', 'youtube', 'twitter', 'website'], true) && $value !== '') {
                if (!preg_match('~^https?://~i', $value)) $value = 'https://' . $value;
                if (!filter_var($value, FILTER_VALIDATE_URL)) $errors[] = 'Alamat ' . $label . ' tidak valid.';
            }
            $values[$key] = $value;
        }
        foreach ($cfg['long'] as $key => $label) $values[$key] = mb_substr(p_in($key), 0, 12000);

        if (!$errors) {
            try {
                $driver = (string)$store->getAttribute(PDO::ATTR_DRIVER_NAME);
                $sql = $driver === 'sqlite'
                    ? 'INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v'
                    : 'INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)';
                $st = $store->prepare($sql);
                foreach ($values as $key => $value) $st->execute([$key, $value]);
                header('Location: ' . purl('admin/pengaturan.php?unit=' . $tab . '&tersimpan=1'));
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Pengaturan belum dapat disimpan. Pastikan tabel settings pada database unit tersedia.';
            }
        }
        // Tampilkan kembali data yang baru dikirim bila validasi gagal.
        if ($errors) {
            $current = unit_settings($cfg['unit']);
            foreach ($values as $key => $value) $current[$key] = $value;
        }
    }
}

$current = $current ?? unit_settings($cfg['unit']);
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title>Pengaturan Website · Majalengka</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
<style>
.setting-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 24px}.setting-tabs a{padding:11px 15px;border:1px solid var(--line);border-radius:12px;color:#cbd7e9;text-decoration:none;font-size:12px;font-weight:700;background:rgba(255,255,255,.025)}.setting-tabs a.on{border-color:rgba(241,196,91,.55);background:rgba(241,196,91,.09);color:#f6d783}.settings-card{max-width:900px;padding:24px;border:1px solid var(--line);border-radius:20px;background:linear-gradient(150deg,rgba(18,33,57,.92),rgba(10,19,34,.96))}.settings-card h2{font-size:18px;margin:0 0 7px}.settings-card>p{color:var(--muted);font-size:12px;line-height:1.7;margin:0 0 22px}.settings-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.settings-field.full{grid-column:1/-1}.settings-field label{display:block;font-size:11px;color:#cbd7e9;font-weight:700;margin-bottom:7px}.settings-field input,.settings-field textarea{width:100%;border:1px solid rgba(157,177,207,.22);border-radius:10px;background:rgba(3,11,23,.65);color:#edf3fc;padding:12px;font:inherit;font-size:12px;outline:0}.settings-field input:focus,.settings-field textarea:focus{border-color:var(--gold)}.settings-field textarea{min-height:110px;resize:vertical}.settings-note{font-size:11px;color:var(--muted);line-height:1.65;margin-top:8px}.settings-actions{margin-top:22px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}.settings-save{border:0;border-radius:11px;padding:12px 18px;background:var(--gold);color:#172033;font:inherit;font-size:12px;font-weight:800;cursor:pointer}.settings-alert{max-width:900px;padding:13px 16px;border-radius:12px;margin:0 0 18px;background:rgba(105,215,155,.1);border:1px solid rgba(105,215,155,.25);color:#bcebd1;font-size:12px}.settings-alert.error{background:rgba(236,138,119,.1);border-color:rgba(236,138,119,.25);color:#ffc2b7}.settings-foot{font-size:11px;color:var(--muted);margin-top:16px;max-width:900px;line-height:1.7}
@media(max-width:680px){.settings-grid{grid-template-columns:1fr}.settings-field.full{grid-column:auto}.settings-card{padding:18px}}
</style>
</head><body class="portal-admin">
<?php adm_topbar($admin, 'kontak'); ?>
<main class="admin-main">
  <section class="admin-welcome"><div><span class="eyebrow">Pengaturan terpusat</span><h1>Kontak, profil, dan media sosial.</h1><p>Semua diperbarui dari halaman admin website terpadu. Perubahan tidak menghapus data berita, anggota, atau struktur organisasi.</p></div></section>
  <nav class="setting-tabs" aria-label="Jenis pengaturan">
    <a href="<?= e(purl('admin/pengaturan.php?unit=satpolpp')) ?>" class="<?= $tab === 'satpolpp' ? 'on' : '' ?>">Satpol PP</a>
    <a href="<?= e(purl('admin/pengaturan.php?unit=damkar')) ?>" class="<?= $tab === 'damkar' ? 'on' : '' ?>">Pemadam Kebakaran</a>
    <a href="<?= e(purl('admin/pengaturan.php?unit=sosmed')) ?>" class="<?= $tab === 'sosmed' ? 'on' : '' ?>">Media Sosial</a>
  </nav>
  <?php if ($message): ?><div class="settings-alert"><?= e($message) ?></div><?php endif; ?>
  <?php foreach ($errors as $error): ?><div class="settings-alert error"><?= e($error) ?></div><?php endforeach; ?>
  <form method="post" class="settings-card">
    <?= p_csrf_field() ?><input type="hidden" name="unit" value="<?= e($tab) ?>">
    <h2><?= e($cfg['title']) ?></h2>
    <p><?= $tab === 'sosmed' ? 'Masukkan alamat profil resmi. Tautan ini digunakan bersama pada tombol media sosial dan halaman Kontak.' : 'Perbarui informasi resmi yang ditampilkan di halaman Kontak dan bagian profil unit.' ?></p>
    <div class="settings-grid">
      <?php foreach ($cfg['text'] as $key => [$label, $max]): ?>
        <div class="settings-field <?= in_array($key, ['alamat','maps_query'], true) ? 'full' : '' ?>">
          <label for="<?= e($key) ?>"><?= e($label) ?></label>
          <input id="<?= e($key) ?>" name="<?= e($key) ?>" maxlength="<?= (int)$max ?>" value="<?= e($current[$key] ?? '') ?>" <?= $key === 'email' ? 'type="email"' : (in_array($key, ['instagram','facebook','youtube','twitter','website'], true) ? 'type="url"' : 'type="text"') ?> placeholder="<?= $key === 'wa' ? '08xxxxxxxxxx' : (in_array($key, ['instagram','facebook','youtube','twitter','website'], true) ? 'https://...' : '') ?>">
        </div>
      <?php endforeach; ?>
      <?php foreach ($cfg['long'] as $key => $label): ?>
        <div class="settings-field full"><label for="<?= e($key) ?>"><?= e($label) ?></label><textarea id="<?= e($key) ?>" name="<?= e($key) ?>"><?= e($current[$key] ?? '') ?></textarea></div>
      <?php endforeach; ?>
    </div>
    <?php if ($tab === 'sosmed'): ?><p class="settings-note">Nomor telepon dan email masing-masing unit diatur pada tab Satpol PP atau Pemadam Kebakaran. Kolom kosong membuat tombol media sosial terkait tidak aktif di website.</p><?php endif; ?>
    <div class="settings-actions"><button type="submit" class="settings-save">Simpan pengaturan</button><a class="visit-site" href="<?= e(purl('kontak.php')) ?>" target="_blank" rel="noopener">Lihat halaman Kontak ↗</a></div>
  </form>
  <p class="settings-foot">Catatan: data disimpan ke pengaturan database unit yang sudah digunakan situs saat ini. Halaman admin lama tetap ada untuk kebutuhan kompatibilitas, tetapi pengelolaan harian dapat dilakukan dari panel terpadu ini.</p>
  <footer class="admin-footer">© <?= date('Y') ?> Pemerintah Kabupaten Majalengka · Panel Pengelolaan Website Terpadu</footer>
</main>
</body></html>
