<?php
declare(strict_types=1);
/** Kerangka halaman admin baru (pola seragam: judul, pesan, isi). */
require_once __DIR__ . '/_nav.php';

function adm_pesan(string $jenis, string $teks): void { $_SESSION['portal_admin_flash'] = ['type' => $jenis, 'message' => $teks]; }
function adm_pesan_ambil(): ?array { $f = $_SESSION['portal_admin_flash'] ?? null; unset($_SESSION['portal_admin_flash']); return is_array($f) ? $f : null; }
function adm_kembali(string $url): never { header('Location: ' . purl($url)); exit; }

function adm_buka(string $judul, string $aktif, array $admin, string $kicker, string $lead = '', string $aksi = ''): void {
    $f = adm_pesan_ambil(); ?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title><?= e($judul) ?> · Admin Majalengka</title>
<link rel="icon" type="image/png" href="<?= e(purl('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
<link rel="stylesheet" href="<?= e(purl('admin/assets/tahap2.css')) ?>?v=1">
</head><body class="portal-admin">
<?php adm_topbar($admin, $aktif); ?>
<main class="admin-main t2">
  <section class="admin-welcome"><div><span class="eyebrow"><?= e($kicker) ?></span><h1><?= e($judul) ?></h1><?php if ($lead !== ''): ?><p><?= e($lead) ?></p><?php endif; ?></div><?= $aksi ?></section>
  <?php if ($f): ?><div class="admin-alert <?= ($f['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="status"><?= e((string)($f['message'] ?? '')) ?></div><?php endif; ?>
<?php }

function adm_tutup(): void { ?>
</main></body></html>
<?php }
