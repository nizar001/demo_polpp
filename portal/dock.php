<?php
declare(strict_types=1);
/**
 * Dock bawah: "Hubungi CS" + "Administrator" berdampingan di pojok bawah layar.
 * Login staf sengaja TIDAK ditaruh di header. Dipakai bersama oleh portal, /satpolpp, dan /damkar.
 * $base = alamat akar situs gabungan (berakhiran "/"); semua tautan relatif ke situs ini sendiri,
 * tidak pernah mengarah ke situs resmi lain.
 */
function dock_html(string $base, bool $staf = true): string {
    $b = rtrim($base, '/') . '/';
    $h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $ico = static fn(string $d): string => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $flame = '<path d="M12 3c1 3 4 4.5 4 8.5a4 4 0 0 1-8 0c0-1.6.7-2.6 1.6-3.6C10 9 11 7 12 3z"/><path d="M12 21a3 3 0 0 0 3-3c0-1.6-1.4-2.4-3-4-1.6 1.6-3 2.4-3 4a3 3 0 0 0 3 3z"/>';
    $lock  = '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>';
    return '<link rel="stylesheet" href="' . $h($b . 'assets/dock.css') . '?v=1">'
        . '<div class="dock" role="region" aria-label="Akses cepat">'
        . '<a class="dk-lapor" href="' . $h($b . 'layanan.php#hubungi') . '">' . $ico($flame) . '<span>Hubungi CS</span></a>'
        . ($staf ? '<a class="dk-staf" href="' . $h($b . 'masuk.php') . '">' . $ico($lock) . '<span>Administrator</span></a>' : '')
        . '</div>';
}
