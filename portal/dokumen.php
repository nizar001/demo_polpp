<?php
declare(strict_types=1);
/** Dokumen informasi publik PPID. Berkas disimpan di portal/data/dokumen (tertutup) dan hanya keluar lewat ppid-unduh.php. */
require_once __DIR__ . '/konten.php';

const DOK_KATEGORI = [
    'berkala'      => ['Informasi berkala', 'Diumumkan secara rutin, misalnya profil, program, dan laporan kinerja.'],
    'setiap'       => ['Tersedia setiap saat', 'Dapat diminta kapan saja, misalnya keputusan dan perjanjian.'],
    'serta'        => ['Serta-merta', 'Diumumkan segera karena menyangkut hajat hidup orang banyak.'],
    'dikecualikan' => ['Dikecualikan', 'Tidak dibuka untuk umum sesuai Pasal 17 UU 14/2008.'],
    'regulasi'     => ['Regulasi', 'Peraturan yang menjadi dasar layanan.'],
];

function dok_pdo(): ?PDO {
    static $siap = null;
    if ($siap !== null) return $siap ?: null;
    $p = konten_pdo();
    if (!$p) { $siap = false; return null; }
    try {
        $p->exec('CREATE TABLE IF NOT EXISTS portal_dokumen (id ' . k_ai($p) . ", judul VARCHAR(200) NOT NULL, kategori VARCHAR(16) NOT NULL, tahun INT NOT NULL, ringkas TEXT, berkas VARCHAR(80) NOT NULL DEFAULT '', ukuran INT NOT NULL DEFAULT 0, dilihat INT NOT NULL DEFAULT 0, diunduh INT NOT NULL DEFAULT 0, dibuat VARCHAR(19) NOT NULL, dihapus INT NOT NULL DEFAULT 0)");
    } catch (Throwable $e) { $siap = false; return null; }
    return $siap = $p;
}

/** @return array{0:array,1:int} baris dan jumlah seluruhnya */
function dok_cari(string $q = '', string $kat = '', string $urut = 'baru', int $limit = 10, int $hal = 1, bool $terhapus = false): array {
    $p = dok_pdo(); if (!$p) return [[], 0];
    $w = ['dihapus=?']; $a = [$terhapus ? 1 : 0];
    if (isset(DOK_KATEGORI[$kat])) { $w[] = 'kategori=?'; $a[] = $kat; }
    if ($q !== '') {
        $w[] = "(judul LIKE ? ESCAPE '!' OR ringkas LIKE ? ESCAPE '!')";
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($q, 0, 100)) . '%'; array_push($a, $like, $like);
    }
    $w = implode(' AND ', $w);
    $o = ['baru' => 'id DESC', 'dilihat' => 'dilihat DESC, id DESC', 'diunduh' => 'diunduh DESC, id DESC'][$urut] ?? 'id DESC';
    try {
        $c = $p->prepare("SELECT COUNT(*) FROM portal_dokumen WHERE $w"); $c->execute($a);
        $st = $p->prepare("SELECT * FROM portal_dokumen WHERE $w ORDER BY $o LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, ($hal - 1) * $limit));
        $st->execute($a);
        return [$st->fetchAll(PDO::FETCH_ASSOC), (int)$c->fetchColumn()];
    } catch (Throwable $e) { return [[], 0]; }
}

function dok_ambil(int $id): ?array {
    $p = dok_pdo(); if (!$p) return null;
    $st = $p->prepare('SELECT * FROM portal_dokumen WHERE id=? AND dihapus=0'); $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function dok_hitung(int $id, string $kolom): void {
    $p = dok_pdo(); if (!$p || !in_array($kolom, ['dilihat', 'diunduh'], true) || isset($_SESSION['dok'][$kolom][$id])) return;
    $_SESSION['dok'][$kolom][$id] = 1;
    try { $p->prepare("UPDATE portal_dokumen SET $kolom=$kolom+1 WHERE id=?")->execute([$id]); } catch (Throwable $e) {}
}

/** @return array{total:int,dilihat:int,diunduh:int,kategori:array<string,int>} */
function dok_angka(): array {
    $h = ['total' => 0, 'dilihat' => 0, 'diunduh' => 0, 'kategori' => array_fill_keys(array_keys(DOK_KATEGORI), 0)];
    $p = dok_pdo(); if (!$p) return $h;
    try {
        foreach ($p->query('SELECT kategori, COUNT(*) n, SUM(dilihat) l, SUM(diunduh) u FROM portal_dokumen WHERE dihapus=0 GROUP BY kategori') as $r) {
            $h['kategori'][$r['kategori']] = (int)$r['n']; $h['total'] += (int)$r['n']; $h['dilihat'] += (int)$r['l']; $h['diunduh'] += (int)$r['u'];
        }
    } catch (Throwable $e) {}
    return $h;
}

/** Berkas yang boleh diunduh publik, atau ''. Informasi dikecualikan tidak pernah keluar. */
function dok_berkas(array $d): string {
    if ($d['kategori'] === 'dikecualikan' || !preg_match('~^data/dokumen/[a-f0-9]{20}\.pdf$~', (string)$d['berkas'])) return '';
    $f = __DIR__ . '/' . $d['berkas'];
    return is_file($f) ? $f : '';
}
