<?php
declare(strict_types=1);
require_once __DIR__ . '/../portal/fitur.php';
function adm_head(string $title, string $eyebrow, string $h1, string $lede, string $link = '', string $linkLabel = ''): void { ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title><?= e($title) ?> · Administrator Website</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
</head><body class="portal-admin">
<?php require_once __DIR__ . '/_nav.php'; adm_topbar(portal_admin_user(), $GLOBALS['adm_active'] ?? ''); ?>
<main class="admin-main narrow-admin"><a class="back-link" href="<?= e(purl('admin/')) ?>"><span aria-hidden="true">←</span> Kembali ke dasbor</a><section class="admin-welcome"><div><span class="eyebrow"><?= e($eyebrow) ?></span><h1><?= e($h1) ?></h1><p><?= e($lede) ?></p></div><?php if ($link): ?><a class="visit-site" href="<?= e(purl($link)) ?>" target="_blank" rel="noopener"><?= e($linkLabel) ?> <span>↗</span></a><?php endif; ?></section>
<?php }
function adm_foot(): void { ?><footer class="admin-footer">© <?= date('Y') ?> Pemerintah Kabupaten Majalengka</footer></main></body></html><?php }
