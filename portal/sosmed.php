<?php
declare(strict_types=1);
/**
 * Media sosial portal.
 *
 * ISI LINK DI SINI. Cukup tempel alamat profil di antara tanda kutip.
 * Contoh: 'facebook' => 'https://www.facebook.com/nama.akun',
 * Kosong ('') = tombol tampil redup dan tidak bisa diklik.
 * Link di file ini dipakai di dua tempat sekaligus:
 *   1) tombol bulat hitam di sisi kanan layar (semua halaman)
 *   2) kartu "Media sosial" di halaman Kontak (berwarna sesuai aplikasi)
 */
const PORTAL_SOSMED = [
    'facebook'  => '',
    'instagram' => '',
    'twitter'   => '',   // boleh link x.com
    'youtube'   => '',
];

/** Daftar tombol: nama, ikon, url yang sudah dirapikan ('' bila belum diisi). */
function p_sosmed(): array {
    static $meta = [
        'facebook'  => ['Facebook',  'bi-facebook'],
        'instagram' => ['Instagram', 'bi-instagram'],
        'twitter'   => ['Twitter',   'bi-twitter'],
        'youtube'   => ['YouTube',   'bi-youtube'],
    ];
    $db = function_exists('unit_settings') ? unit_settings('satpolpp') : [];
    $out = [];
    foreach ($meta as $k => [$nama, $ikon]) {
        $u = trim((string)(PORTAL_SOSMED[$k] ?? ''));
        if ($u === '') $u = trim((string)($db[$k] ?? ''));          // cadangan: pengaturan admin
        if ($u !== '' && !preg_match('~^https?://~i', $u)) $u = 'https://' . ltrim($u, '/');
        if ($u !== '' && !filter_var($u, FILTER_VALIDATE_URL)) $u = '';
        $out[] = ['key' => $k, 'nama' => $nama, 'ikon' => $ikon, 'url' => $u];
    }
    return $out;
}

/** Kartu "Media sosial" untuk halaman Kontak. Warna tombol mengikuti merek (lihat .sm-* di chrome.css). */
function p_sosmed_kartu(): void {
    echo '<article class="kt sm"><header class="kt-h"><span class="sm-hic" aria-hidden="true"><i class="bi bi-share"></i></span>'
       . '<div><h2>Media sosial</h2><p>Ikuti kabar dan kegiatan terbaru kami</p></div></header><ul class="sm-grid">';
    foreach (p_sosmed() as $s) {
        $isi = '<i class="bi ' . e($s['ikon']) . '" aria-hidden="true"></i><span>' . e($s['nama']) . '</span>';
        if ($s['url'] !== '') {
            echo '<li><a class="sm-btn sm-' . e($s['key']) . '" href="' . e($s['url']) . '" target="_blank" rel="noopener noreferrer" aria-label="' . e($s['nama']) . ' (membuka tab baru)">' . $isi . '</a></li>';
        } else {
            echo '<li><span class="sm-btn sm-' . e($s['key']) . ' is-kosong" role="img" aria-label="' . e($s['nama']) . ' belum tersedia" title="Belum tersedia">' . $isi . '</span></li>';
        }
    }
    echo '</ul></article>';
}
