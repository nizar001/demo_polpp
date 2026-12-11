<?php
if (!defined('DAMKAR_APP')) {
    die('Akses langsung tidak diizinkan');
}
$pageTitle = $pageTitle ?? 'Sistem Informasi Surat';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Damkar Majalengka</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Libre+Baskerville:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-damkar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <div class="brand-icon">
                <i class="bi bi-fire"></i>
            </div>
            <div>
                <div class="brand-title">DAMKAR MAJALENGKA</div>
                <div class="brand-sub">Sistem Informasi Surat</div>
            </div>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'masuk' ? 'active' : '' ?>" href="<?= BASE_URL ?>/surat-masuk.php">
                        <i class="bi bi-envelope-arrow-down me-1"></i>Surat Masuk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'buat' ? 'active' : '' ?>" href="<?= BASE_URL ?>/buat-surat.php">
                        <i class="bi bi-pen me-1"></i>Buat Surat
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'agenda' ? 'active' : '' ?>" href="<?= BASE_URL ?>/agenda.php">
                        <i class="bi bi-journal-text me-1"></i>Buku Agenda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'profil' ? 'active' : '' ?>" href="<?= BASE_URL ?>/profil.php">
                        <i class="bi bi-building me-1"></i>Profil
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="main-content">
<?php if (!empty($showEmergencyBar)): ?>
<div class="emergency-bar">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-telephone-fill me-2"></i>Darurat Kebakaran: <strong>113</strong></span>
        <span class="d-none d-md-inline"><?= e(getSetting('nama_instansi')) ?></span>
        <span><i class="bi bi-geo-alt me-1"></i>Majalengka, Jawa Barat</span>
    </div>
</div>
<?php endif; ?>
