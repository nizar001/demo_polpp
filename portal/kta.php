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
            'alamat' => '', 'logo_kiri' => 'assets/img/kta-logo-majalengka.png', 'logo_kanan' => 'assets/img/kta-logo-satpolpp.png',
            'latar' => 'assets/img/kta-latar-kantor.jpg',
            'tampil' => ['ttl' => 1, 'nip' => 1, 'alamat' => 1, 'status' => 1, 'jabatan' => 1],
        ],
        'damkar' => [
            'judul1' => 'PEMERINTAH KABUPATEN', 'judul2' => 'MAJALENGKA', 'judul3' => 'DINAS PEMADAM KEBAKARAN DAN PENYELAMATAN',
            'motto' => 'Siap Melayani, Sigap Menolong',
            'alamat' => '', 'logo_kiri' => 'assets/img/kta-logo-majalengka.png', 'logo_kanan' => 'assets/img/kta-logo-damkar.png',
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

/** Alamat kantor untuk baris Alamat: pengaturan kartu, lalu alamat di Kontak, lalu alamat umum kabupaten. */
function kta_alamat_kantor(string $u): string {
    $c = kta_config()[$u]['alamat'] ?? '';
    if (trim($c) !== '') return trim($c);
    $sp = function_exists('unit_settings') ? unit_settings('satpolpp') : [];
    $dk = function_exists('unit_settings') ? unit_settings('damkar') : [];
    $a = $u === 'damkar' ? [$dk['alamat'] ?? '', $sp['alamat'] ?? ''] : [$sp['alamat'] ?? '', $dk['alamat'] ?? ''];
    foreach ($a as $x) if (trim((string)$x) !== '') return trim((string)$x);
    return 'Kabupaten Majalengka, Jawa Barat';
}

/** Data kartu untuk satu pejabat, siap dikirim ke JavaScript. */
function kta_kartu(array $o, string $jabatan): array {
    $u = $o['unit'] === 'damkar' ? 'damkar' : 'satpolpp';
    $c = kta_config()[$u];
    $ttl = trim(trim((string)($o['tempat_lahir'] ?? '')) . (bagan_tgl_id($o['tgl_lahir'] ?? '') !== '' ? ', ' . bagan_tgl_id($o['tgl_lahir']) : ''), ', ');
    $alamat = trim((string)($o['alamat_kartu'] ?? '')) !== '' ? trim((string)$o['alamat_kartu']) : kta_alamat_kantor($u);
    $nilai = ['ttl' => $ttl, 'nip' => trim((string)($o['nip'] ?? '')), 'alamat' => $alamat,
              'status' => trim((string)($o['status_nikah'] ?? '')), 'jabatan' => $jabatan];
    $lab = ['ttl' => 'TTL', 'nip' => 'NIP/NIK', 'alamat' => 'Alamat', 'status' => 'Status', 'jabatan' => 'Jabatan'];
    $baris = [];
    foreach (KTA_BARIS as $k => $_) {
        if ($k !== 'jabatan') continue; // kartu publik hanya memuat foto, nama, dan jabatan
        $baris[] = ['k' => $k, 'label' => $lab[$k], 'nilai' => $nilai[$k] !== '' ? $nilai[$k] : '-'];
    }
    return [
        'tema' => $u, 'nama' => (string)$o['nama'], 'foto' => (string)p_foto((string)($o['foto_unit'] ?? $o['unit']), $o['foto'] ?? ''),
        'j1' => $c['judul1'], 'j2' => $c['judul2'], 'j3' => $c['judul3'],
        'logo_kiri' => kta_url($c['logo_kiri']), 'logo_kanan' => kta_url($c['logo_kanan']), 'latar' => kta_url($c['latar']),
        'motto' => $c['motto'], 'baris' => $baris,
    ];
}


/* ---------- Data kartu per kotak bagan (CRUD di admin > Data kartu biodata) ----------
   Disimpan sebagai JSON di tabel settings, kunci KARTU_KEY: { "<id kotak>": {unit, nama, nip, tempat_lahir,
   tgl_lahir, status_nikah, alamat, jabatan, foto} }. Foto kartu diunggah ke satpolpp/uploads/kartu. */
const KARTU_KEY = 'kta_kartu';
const KARTU_STATUS = ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'];
/** Jenis kotak bagan yang membuka kartu bila diklik: Kepala Satuan, kepala bidang, kepala seksi, dan bawahannya. Judul Bidang Satpol PP, judul Bidang Pemadam, kuning, jingga, hijau, area, legenda, catatan tidak bisa diklik. */
const KARTU_TIPE = ['puncak', 'pimpinan', 'mitra', 'utama', 'bidang', 'eselon', 'unit'];

function kartu_str($v, int $max): string {
    $s = trim(str_replace(["\r", "\n"], ' ', (string)(is_scalar($v) ? $v : '')));
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}

/** Bersihkan satu catatan kartu. Mengembalikan null bila id kotak tidak sah. */
function kartu_bersih(string $id, array $r): ?array {
    if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id)) return null;
    $tgl = kartu_str($r['tgl_lahir'] ?? '', 10);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || !strtotime($tgl)) $tgl = '';
    $foto = kartu_str($r['foto'] ?? '', 120);
    if (!preg_match('~^uploads/kartu/[a-f0-9]{20}\.(jpg|jpeg|png|webp)$~', $foto)) $foto = '';
    $st = kartu_str($r['status_nikah'] ?? '', 20);
    return [
        'unit' => (($r['unit'] ?? '') === 'damkar') ? 'damkar' : 'satpolpp',
        'nama' => kartu_str($r['nama'] ?? '', 120),
        'nip' => kartu_str($r['nip'] ?? '', 40),
        'tempat_lahir' => kartu_str($r['tempat_lahir'] ?? '', 80),
        'tgl_lahir' => $tgl,
        'status_nikah' => in_array($st, KARTU_STATUS, true) ? $st : '',
        'alamat' => kartu_str($r['alamat'] ?? '', 200),
        'jabatan' => kartu_str($r['jabatan'] ?? '', 200),
        'foto' => $foto,
    ];
}

/** Semua data kartu, kunci = id kotak. */
function kartu_semua(): array {
    $s = function_exists('unit_settings') ? unit_settings('satpolpp') : [];
    $raw = json_decode((string)($s[KARTU_KEY] ?? ''), true);
    $out = [];
    if (is_array($raw)) foreach ($raw as $id => $r) {
        if (!is_array($r)) continue;
        $c = kartu_bersih((string)$id, $r);
        if ($c) $out[(string)$id] = $c;
    }
    return $out;
}

/** Simpan semua data kartu. Kembalikan '' bila berhasil, atau pesan galat. */
function kartu_simpan(array $semua): string {
    $pdo = portal_settings_pdo();
    if (!$pdo) return 'Penyimpanan belum tersedia. Periksa koneksi database di menu Cek dan perbaiki.';
    $json = json_encode($semua ?: new stdClass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return 'Data kartu tidak dapat disimpan.';
    try {
        $sql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v'
            : 'INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)';
        $pdo->prepare($sql)->execute([KARTU_KEY, $json]);
        return '';
    } catch (Throwable $e) { return 'Data kartu belum tersimpan. Pastikan tabel settings ada dan kolom v bertipe TEXT/LONGTEXT.'; }
}

/** Satuan sebuah kotak: dari catatan kartu, lalu dari induk di bagan (g_sp / g_dk / pos), lalu dari kata pada jabatan. */
function kartu_unit_kotak(array $d, string $id, ?array $rec = null): string {
    if ($rec && !empty($rec['unit'])) return $rec['unit'];
    $induk = []; $jab = [];
    foreach ($d['garis'] as $g) $induk[$g['ke']] = $g['dari'];
    foreach ($d['node'] as $n) $jab[$n['id']] = mb_strtolower((string)$n['jabatan']);
    for ($cur = $id, $i = 0; $cur !== '' && $i < 12; $i++, $cur = $induk[$cur] ?? '') {
        if ($cur === 'g_dk' || $cur === 'pos' || str_starts_with($cur, 'pos')) return 'damkar';
        if ($cur === 'g_sp') return 'satpolpp';
    }
    return preg_match('/kebakaran|pemadam|damkar|\bpos\b|penyelamatan/u', $jab[$id] ?? '') ? 'damkar' : 'satpolpp';
}
