<?php
declare(strict_types=1);
require_once __DIR__ . '/akun.php';

/** Database tambahan portal. Migrasi bersifat idempoten dan tidak mengubah tabel lama. */
function portal_features_pdo(): ?PDO {
    static $ready = false;
    static $pdo = null;
    if ($ready) return $pdo;
    $ready = true;
    $pdo = akun_pdo();
    if (!$pdo) return null;
    try {
        $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $agendaIndex = $sqlite ? '' : ', KEY idx_portal_agenda_tanggal (tanggal, diterbitkan)';
        $websiteIndex = $sqlite ? '' : ', KEY idx_survei_website_created (created_at)';
        $serviceIndex = $sqlite ? '' : ', KEY idx_survei_pelayanan_created (created_at)';

        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_agenda (
            id $id,
            judul VARCHAR(160) NOT NULL,
            deskripsi TEXT NULL,
            tanggal DATE NOT NULL,
            waktu VARCHAR(5) NULL,
            lokasi VARCHAR(180) NULL,
            unit VARCHAR(24) NOT NULL DEFAULT 'gabungan',
            diterbitkan TINYINT NOT NULL DEFAULT 1,
            created_at VARCHAR(19) NOT NULL,
            updated_at VARCHAR(19) NOT NULL
            $agendaIndex
        )$tail");
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_survei_website (
            id $id,
            kemudahan TINYINT NOT NULL,
            informasi TINYINT NOT NULL,
            aksesibilitas TINYINT NOT NULL,
            kecepatan TINYINT NOT NULL,
            kepuasan TINYINT NOT NULL,
            saran TEXT NULL,
            created_at VARCHAR(19) NOT NULL
            $websiteIndex
        )$tail");
        $pdo->exec("CREATE TABLE IF NOT EXISTS portal_survei_pelayanan (
            id $id,
            jenis_layanan VARCHAR(80) NOT NULL,
            respons TINYINT NOT NULL,
            keramahan TINYINT NOT NULL,
            kejelasan TINYINT NOT NULL,
            kepuasan TINYINT NOT NULL,
            saran TEXT NULL,
            created_at VARCHAR(19) NOT NULL
            $serviceIndex
        )$tail");
        if ($sqlite) {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_portal_agenda_tanggal ON portal_agenda (tanggal, diterbitkan)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_survei_website_created ON portal_survei_website (created_at)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_survei_pelayanan_created ON portal_survei_pelayanan (created_at)');
        }
        return $pdo;
    } catch (Throwable $e) {
        $pdo = null;
        return null;
    }
}

function portal_agenda_publik(int $limit = 240): array {
    $pdo = portal_features_pdo();
    if (!$pdo) return [];
    $limit = max(1, min(500, $limit));
    try {
        $st = $pdo->query("SELECT id,judul,deskripsi,tanggal,waktu,lokasi,unit FROM portal_agenda WHERE diterbitkan=1 ORDER BY tanggal ASC, waktu ASC, id ASC LIMIT $limit");
        return $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) { return []; }
}

function portal_agenda_admin(int $limit = 300): array {
    $pdo = portal_features_pdo();
    if (!$pdo) return [];
    $limit = max(1, min(500, $limit));
    try {
        $st = $pdo->query("SELECT * FROM portal_agenda ORDER BY tanggal DESC, waktu DESC, id DESC LIMIT $limit");
        return $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) { return []; }
}

function portal_survei_csrf(): string { return p_csrf(); }
function portal_survei_csrf_field(): string { return p_csrf_field(); }

function portal_survei_rating(string $name, string $label, bool $required = true): string {
    $out = '<fieldset class="rating-field"><legend>' . e($label) . ($required ? ' <span aria-hidden="true">*</span>' : '') . '</legend><div class="rating-options">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<label><input type="radio" name="' . e($name) . '" value="' . $i . '"' . ($required ? ' required' : '') . '><span>' . $i . '</span></label>';
    }
    $out .= '</div><div class="rating-help"><span>Sangat kurang</span><span>Sangat baik</span></div></fieldset>';
    return $out;
}
