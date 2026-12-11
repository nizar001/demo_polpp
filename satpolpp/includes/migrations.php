<?php
declare(strict_types=1);

/** Menambahkan kolom baru secara aman tanpa menghapus atau mengubah data lama. */
function run_schema_migrations(): void {
    static $ran = false;
    if ($ran || !INSTALLED) return;
    $ran = true;
    $pdo = db();
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $columns = [
        'surat_masuk' => [
            'jenis' => "VARCHAR(80) NOT NULL DEFAULT 'Lainnya'",
            'tujuan' => 'VARCHAR(200) NULL',
        ],
        'users' => [
            'nik_hash' => 'VARCHAR(64) NULL',
            'nik_mask' => 'VARCHAR(24) NULL',
            'tempat_lahir' => 'VARCHAR(80) NULL',
            'tgl_lahir' => 'DATE NULL',
            'jk' => 'VARCHAR(12) NULL',
            'alamat' => 'VARCHAR(255) NULL',
            'menunggu' => 'TINYINT NOT NULL DEFAULT 0',
        ],
        'pengaduan' => [
            'nik_hash' => 'VARCHAR(64) NULL',
            'nik_mask' => 'VARCHAR(24) NULL',
        ],
        'surat_keluar' => [
            'jenis' => "VARCHAR(80) NOT NULL DEFAULT 'Umum'",
            'penandatangan' => 'VARCHAR(150) NULL',
            'jabatan_ttd' => 'VARCHAR(200) NULL',
            'pangkat_ttd' => 'VARCHAR(120) NULL',
            'nip_ttd' => 'VARCHAR(40) NULL',
        ],
    ];
    foreach ($columns as $table => $defs) {
        $existing = [];
        if ($driver === 'sqlite') {
            foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_ASSOC) as $col) $existing[$col['name']] = true;
        } else {
            foreach ($pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC) as $col) $existing[$col['Field']] = true;
        }
        foreach ($defs as $name => $definition) {
            if (!isset($existing[$name])) {
                try { $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $name . '` ' . $definition); }
                catch (Throwable $e) {
                    // Another request may have applied the same migration concurrently.
                    if ($driver === 'sqlite') { $check = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_ASSOC); $existsNow = in_array($name, array_column($check, 'name'), true); }
                    else { $check = $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC); $existsNow = in_array($name, array_column($check, 'Field'), true); }
                    if (!$existsNow) throw $e;
                }
            }
        }
    }
    if (!val('SELECT 1 FROM settings WHERE k=?', ['maps_query'])) {
        q('INSERT INTO settings(k,v) VALUES(?,?)', ['maps_query', 'Kantor Satpol PP Kabupaten Majalengka']);
    }
    // Template bawaan versi 2 (susunan surat dinas resmi). Hanya template bawaan lama yang BELUM pernah diubah yang diganti.
    if (setting('tpl_ver') !== '2') {
        require_once __DIR__ . '/schema.php';
        foreach (['Surat Undangan Rapat / Kegiatan', 'Surat Tugas', 'Surat Peringatan Penertiban', 'Surat Pemberitahuan Umum'] as $old) {
            q('DELETE FROM template_surat WHERE nama=? AND created_by IS NULL AND updated_at=created_at', [$old]);
        }
        $have = array_column(rows('SELECT nama FROM template_surat'), 'nama');
        foreach (letter_templates(settings(true)) as [$nama, $kat, $html]) {
            if (!in_array($nama, $have, true)) insert('template_surat', ['nama' => $nama, 'kategori' => $kat, 'isi_html' => $html, 'created_at' => now(), 'updated_at' => now()]);
        }
        set_setting('tpl_ver', '2');
        settings(true);
    }
}
