<?php
declare(strict_types=1);
/**
 * Kartu biodata (KTA) pejabat di halaman Struktur Organisasi.
 * Pengaturan per satuan (judul, logo, lambang, latar, motto, alamat kantor, baris tampil) disimpan
 * di tabel settings, kunci KTA_KEY, dan diubah lewat admin > Kartu biodata.
 */
const KTA_KEY = 'kta_config';
const KTA_BARIS = ['ttl' => 'Tempat, tanggal lahir', 'nip' => 'NIP / NIK', 'alamat' => 'Alamat kantor', 'status' => 'Status pernikahan', 'jabatan' => 'Jabatan'];

function kta_default(): array {
    return [
        'satpolpp' => [
            'judul1' => 'SATUAN POLISI PAMONG PRAJA', 'judul2' => '', 'judul3' => 'KABUPATEN MAJALENGKA',
            'motto' => 'Tegas, Humanis dan Profesional Dalam Menegakkan Peraturan Daerah',
            'alamat' => '', 'logo_kiri' => 'assets/img/lambang-majalengka.png', 'logo_kanan' => 'assets/img/logo-satpolpp.png',
            'latar' => 'assets/img/kta-latar-kantor.jpg',
            'tampil' => ['ttl' => 1, 'nip' => 1, 'alamat' => 1, 'status' => 1, 'jabatan' => 1],
        ],
        'damkar' => [
            'judul1' => 'PEMERINTAH KABUPATEN', 'judul2' => 'MAJALENGKA', 'judul3' => 'DINAS PEMADAM KEBAKARAN DAN PENYELAMATAN',
            'motto' => 'Siap Melayani, Sigap Menolong',
            'alamat' => '', 'logo_kiri' => 'assets/img/lambang-majalengka.png', 'logo_kanan' => 'assets/img/logo-damkar.png',
            'latar' => 'assets/img/kta-latar-kantor.jpg',
            'tampil' => ['ttl' => 1, 'nip' => 1, 'alamat' => 1, 'status' => 1, 'jabatan' => 1],
        ],
    ];
}

/** Konfigurasi gabungan: bawaan ditimpa pengaturan tersimpan. */
function kta_config(): array {
    $d = kta_default();
    $s = function_exists('unit_settings') ? unit_settings('satpolpp') : [];
    $raw = json_decode((string)($s[KTA_KEY] ?? ''), true);
    if (!is_array($raw)) return $d;
    foreach ($d as $u => $def) {
        $r = is_array($raw[$u] ?? null) ? $raw[$u] : [];
        foreach (['judul1', 'judul2', 'judul3', 'motto', 'alamat', 'logo_kiri', 'logo_kanan', 'latar'] as $k) {
            if (array_key_exists($k, $r) && is_string($r[$k])) $d[$u][$k] = $r[$k];
        }
        foreach (array_keys(KTA_BARIS) as $k) {
            if (isset($r['tampil'][$k])) $d[$u]['tampil'][$k] = !empty($r['tampil'][$k]) ? 1 : 0;
        }
    }
    return $d;
}

function kta_simpan(array $cfg): string {
    $pdo = portal_settings_pdo();
    if (!$pdo) return 'Penyimpanan belum tersedia. Periksa koneksi database di menu Cek dan perbaiki.';
    try {
        $json = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v'
            : 'INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)';
        $pdo->prepare($sql)->execute([KTA_KEY, $json]);
        return '';
    } catch (Throwable $e) { return 'Pengaturan kartu belum tersimpan. Pastikan tabel settings ada.'; }
}

/** URL gambar: berkas bawaan di assets/, atau unggahan admin di folder satpolpp. */
function kta_url(string $path): string {
    $path = trim($path);
    if ($path === '' || str_contains($path, '..')) return '';
    if (str_starts_with($path, 'assets/')) return purl($path);
    return p_img('satpolpp', $path);
}

/** Tambah kolom bila belum ada (aman dijalankan berulang). */
function kta_pastikan_kolom(?PDO $pdo, string $tabel, string $kolom, string $tipe = 'VARCHAR(20) NULL'): void {
    if (!$pdo || !preg_match('/^[a-z_]+$/', $tabel . $kolom)) return;
    try { $pdo->query("SELECT `$kolom` FROM `$tabel` LIMIT 1"); return; } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE `$tabel` ADD COLUMN `$kolom` $tipe"); } catch (Throwable $e) {}
}

/** Data kartu untuk satu pejabat, siap dikirim ke JavaScript. */
function kta_kartu(array $o, string $jabatan): array {
    $u = $o['unit'] === 'damkar' ? 'damkar' : 'satpolpp';
    $c = kta_config()[$u];
    $ttl = trim(trim((string)($o['tempat_lahir'] ?? '')) . (bagan_tgl_id($o['tgl_lahir'] ?? '') !== '' ? ', ' . bagan_tgl_id($o['tgl_lahir']) : ''), ', ');
    $nilai = ['ttl' => $ttl, 'nip' => trim((string)($o['nip'] ?? '')), 'alamat' => trim($c['alamat']),
              'status' => trim((string)($o['status_nikah'] ?? '')), 'jabatan' => $jabatan];
    $lab = ['ttl' => 'TTL', 'nip' => 'NIP/NIK', 'alamat' => 'Alamat', 'status' => 'Status', 'jabatan' => 'Jabatan'];
    $baris = [];
    foreach (KTA_BARIS as $k => $_) {
        if (empty($c['tampil'][$k]) || $nilai[$k] === '') continue;
        $baris[] = ['k' => $k, 'label' => $lab[$k], 'nilai' => $nilai[$k]];
    }
    return [
        'tema' => $u, 'nama' => (string)$o['nama'], 'foto' => (string)p_foto($o['unit'], $o['foto'] ?? ''),
        'j1' => $c['judul1'], 'j2' => $c['judul2'], 'j3' => $c['judul3'],
        'logo_kiri' => kta_url($c['logo_kiri']), 'logo_kanan' => kta_url($c['logo_kanan']), 'latar' => kta_url($c['latar']),
        'motto' => $c['motto'], 'baris' => $baris,
    ];
}
