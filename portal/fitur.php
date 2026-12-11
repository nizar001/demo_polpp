<?php
declare(strict_types=1);
/**
 * Fitur portal: agenda kegiatan & survei kepuasan.
 * Tabel disimpan di database Satpol PP dan dibuat otomatis saat pertama dipakai.
 */
const AGENDA_UNIT = ['gabungan' => 'Gabungan', 'satpolpp' => 'Satpol PP', 'damkar' => 'Damkar', 'satlinmas' => 'Satlinmas'];
const SURVEI_FORM_URL = 'https://forms.gle/vovnd1KGfxSvz4XM7';
const SURVEI_SKALA = [1 => 'Sangat tidak puas', 2 => 'Tidak puas', 3 => 'Cukup', 4 => 'Puas', 5 => 'Sangat puas'];
const SURVEI_ASPEK = [
    'website'   => ['navigasi' => 'Kemudahan mencari informasi', 'isi' => 'Kelengkapan informasi', 'tampilan' => 'Tampilan dan keterbacaan', 'kecepatan' => 'Kecepatan membuka halaman'],
    'pelayanan' => ['respon' => 'Kecepatan respons petugas', 'sikap' => 'Sikap dan keramahan petugas', 'kejelasan' => 'Kejelasan informasi dan prosedur', 'hasil' => 'Hasil penanganan', 'akses' => 'Kemudahan menghubungi'],
];

function p_fitur_db(): ?PDO {
    static $siap = false;
    $pdo = portal_settings_pdo();
    if (!$pdo || $siap) return $pdo;
    $lite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $id = $lite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $tail = $lite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_agenda (id $id, tanggal DATE NOT NULL, jam VARCHAR(40) NOT NULL DEFAULT '', judul VARCHAR(200) NOT NULL, lokasi VARCHAR(200) NOT NULL DEFAULT '', unit VARCHAR(20) NOT NULL DEFAULT 'gabungan', keterangan TEXT, created_at VARCHAR(19) NOT NULL DEFAULT '')$tail");
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_survei (id $id, jenis VARCHAR(20) NOT NULL, unit VARCHAR(20) NOT NULL DEFAULT '', nilai TINYINT NOT NULL, rincian TEXT, saran TEXT, created_at VARCHAR(19) NOT NULL DEFAULT '')$tail");
    } catch (Throwable $e) { return null; }
    // Kolom pengirim survei: ditambahkan sekali pada tabel lama, data lama tetap utuh.
    foreach (['nama' => 'VARCHAR(100)', 'kontak' => 'VARCHAR(30)'] as $kol => $tipe) {
        try { $pdo->query("SELECT $kol FROM portal_survei LIMIT 0"); }
        catch (Throwable $e) {
            try { $pdo->exec("ALTER TABLE portal_survei ADD COLUMN $kol $tipe NOT NULL DEFAULT ''"); }
            catch (Throwable $e2) { return null; }
        }
    }
    $siap = true;
    return $pdo;
}
function p_fitur_rows(string $sql, array $p = []): array {
    if (!$pdo = p_fitur_db()) return [];
    try { $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll(); } catch (Throwable $e) { return []; }
}
function p_fitur_exec(string $sql, array $p = []): bool {
    if (!$pdo = p_fitur_db()) return false;
    try { return $pdo->prepare($sql)->execute($p); } catch (Throwable $e) { return false; }
}

/** Agenda dalam rentang tanggal (Y-m-d), urut waktu. */
function agenda_antara(string $dari, string $sampai): array {
    return p_fitur_rows('SELECT id,tanggal,jam,judul,lokasi,unit,keterangan FROM portal_agenda WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal,jam,id', [$dari, $sampai]);
}

/** Ringkasan survei: rata-rata & jumlah per jenis. */
function survei_ringkas(): array {
    $o = [];
    foreach (p_fitur_rows('SELECT jenis, COUNT(*) n, AVG(nilai) r FROM portal_survei GROUP BY jenis') as $r) $o[$r['jenis']] = ['n' => (int)$r['n'], 'r' => round((float)$r['r'], 2)];
    return $o;
}
function p_angka(float $x, int $d = 1): string { return number_format($x, $d, ',', '.'); }
