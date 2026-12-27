<?php
declare(strict_types=1);
/**
 * Bagan struktur organisasi GABUNGAN Satpol PP dan Damkar Majalengka.
 * Satu data untuk halaman publik dan editor admin. Tanpa foto: hanya jabatan, nama, keterangan.
 * Disimpan sebagai JSON pada tabel settings (kunci: portal_bagan).
 *
 * Bentuk data:
 *   judul, sub, W, H
 *   node[]  : id, tipe, jabatan, nama, ket, x, y, w, h, kunci
 *   garis[] : id, dari, ke, jenis (lapor|awas|info|koord), gaya (siku|sisi|samping|lurus), belok (null|int)
 */

const BAGAN_KEY = 'portal_bagan';
require_once __DIR__ . '/kta.php';
const BAGAN_TIPE = ['puncak', 'pimpinan', 'mitra', 'utama', 'wakil', 'bidang', 'eselon', 'unit', 'komite', 'komite2', 'luar', 'area', 'legenda', 'catatan'];
const BAGAN_JENIS = ['lapor', 'awas', 'info', 'koord'];
const BAGAN_GAYA = ['siku', 'sisi', 'samping', 'lurus'];
const BAGAN_NAMA_KASAT = 'Drs. Toto Prihatno';

/** Susunan awal (templat). Sesuaikan dengan Perbup SOTK yang berlaku lewat panel admin. */
function bagan_default(): array {
    $n = [];
    $add = static function (string $id, string $tipe, string $jab, int $x, int $y, int $w, int $h, string $ket = '', bool $kunci = false) use (&$n): void {
        $n[] = ['id' => $id, 'tipe' => $tipe, 'jabatan' => $jab, 'nama' => '', 'orang' => '', 'ket' => $ket, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'kunci' => $kunci];
    };
    $add('area', 'area', '', 200, 330, 1380, 330, '', true);
    $add('kasat', 'pimpinan', 'KEPALA SATUAN', 660, 40, 470, 72);
    $add('sekretaris', 'utama', 'SEKRETARIS', 780, 166, 230, 58);
    $add('sb_umum', 'unit', 'Subbagian Umum dan Kepegawaian', 730, 246, 160, 64);
    $add('sb_keu', 'unit', 'Subbagian Perencanaan dan Keuangan', 905, 246, 160, 64);
    $add('g_sp', 'wakil', 'BIDANG SATPOL PP', 260, 352, 420, 42);
    $add('g_dk', 'wakil', 'BIDANG PEMADAM KEBAKARAN', 900, 352, 420, 42);

    $bidang = [
        ['b_gakda', 'Bidang Penegakan Perundang-undangan Daerah', 230, ['Seksi Pembinaan, Pengawasan dan Penyuluhan', 'Seksi Penyelidikan dan Penyidikan']],
        ['b_tibum', 'Bidang Ketertiban Umum dan Ketenteraman Masyarakat', 395, ['Seksi Operasi dan Pengendalian', 'Seksi Kerja Sama']],
        ['b_linmas', 'Bidang Perlindungan Masyarakat', 560, ['Seksi Satuan Linmas', 'Seksi Bina Potensi Masyarakat']],
        ['b_cegah', 'Bidang Pencegahan Kebakaran', 870, ['Seksi Pencegahan', 'Seksi Pemberdayaan Masyarakat']],
        ['b_padam', 'Bidang Pemadaman dan Penyelamatan', 1035, ['Seksi Pemadaman', 'Seksi Penyelamatan dan Evakuasi']],
        ['b_sarpras', 'Bidang Sarana dan Prasarana', 1200, ['Seksi Sarana', 'Seksi Prasarana']],
    ];
    $g = [
        ['g4', 'kasat', 'sekretaris', 'lapor', 'siku', 140],
        ['g5', 'sekretaris', 'sb_umum', 'lapor', 'siku'],
        ['g6', 'sekretaris', 'sb_keu', 'lapor', 'siku'],
        ['g7', 'kasat', 'g_sp', 'lapor', 'siku', 300],
        ['g8', 'kasat', 'g_dk', 'lapor', 'siku', 300],
        ['g9', 'kasat', 'jf', 'lapor', 'sisi', 240],
        ['g10', 'g_dk', 'pos', 'lapor', 'sisi', 1465],
    ];
    $i = 12;
    foreach ($bidang as [$id, $jab, $x, $seksi]) {
        $add($id, 'bidang', $jab, $x, 420, 152, 100);
        $g[] = ['g' . $i++, str_starts_with($id, 'b_c') || str_starts_with($id, 'b_p') || str_starts_with($id, 'b_s') ? 'g_dk' : 'g_sp', $id, 'lapor', 'siku'];
        foreach ($seksi as $k => $nm) {
            $sid = $id . '_s' . ($k + 1);
            $add($sid, 'unit', $nm, $x, 556 + $k * 78, 152, 68);
            $g[] = ['g' . $i++, $id, $sid, 'lapor', 'samping'];
        }
    }
    // Kolom kuning: kelompok jabatan fungsional
    $add('jf', 'komite', 'KELOMPOK JABATAN FUNGSIONAL', 30, 116, 150, 46);
    foreach (['Polisi Pamong Praja Ahli', 'Polisi Pamong Praja Terampil', 'Penyidik Pegawai Negeri Sipil', 'Analis Kebakaran', 'Pemadam Kebakaran Terampil', 'Inspektur Kebakaran'] as $k => $nm) {
        $add('jf' . ($k + 1), 'komite', $nm, 30, 170 + $k * 48, 150, 42);
    }
    // Kolom jingga: pos pemadam
    $add('pos', 'komite2', 'POS PEMADAM KEBAKARAN', 1610, 116, 150, 46);
    foreach (['Pos Induk Majalengka', 'Pos Wilayah Utara', 'Pos Wilayah Selatan', 'Pos Wilayah Timur'] as $k => $nm) {
        $add('pos' . ($k + 1), 'komite2', $nm, 1610, 170 + $k * 48, 150, 42);
    }
    $add('legenda', 'legenda', 'Keterangan garis', 1400, 566, 360, 118);
    $add('catatan', 'catatan', 'CATATAN', 1400, 700, 360, 96, "Susunan ini templat awal. Sesuaikan nama, jabatan, dan letak kotak dengan Peraturan Bupati tentang SOTK yang berlaku melalui panel admin.");

    foreach ($n as &$nd) { if ($nd['id'] === 'kasat') $nd['nama'] = BAGAN_NAMA_KASAT; }
    unset($nd);

    $garis = [];
    foreach ($g as $r) $garis[] = ['id' => $r[0], 'dari' => $r[1], 'ke' => $r[2], 'jenis' => $r[3], 'gaya' => $r[4], 'belok' => $r[5] ?? null];
    return [
        'judul' => 'STRUKTUR ORGANISASI SATPOL PP DAN DAMKAR KABUPATEN MAJALENGKA',
        'sub' => 'Satuan Polisi Pamong Praja dan Pemadam Kebakaran',
        'W' => 1790, 'H' => 800,
        'node' => $n, 'garis' => $garis,
    ];
}

function bagan_str($v, int $max): string {
    $s = trim(str_replace("\r", '', (string)(is_scalar($v) ? $v : '')));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}
function bagan_int($v, int $min, int $max, int $def): int {
    if (!is_numeric($v)) return $def;
    return max($min, min($max, (int)round((float)$v)));
}

/** Bersihkan dan validasi data dari admin / database. Selalu mengembalikan bentuk yang aman. */
function bagan_bersihkan(array $raw): array {
    $out = [
        'judul' => bagan_str($raw['judul'] ?? '', 200),
        'sub' => bagan_str($raw['sub'] ?? '', 300),
        'W' => bagan_int($raw['W'] ?? 0, 600, 6000, 1600),
        'H' => bagan_int($raw['H'] ?? 0, 300, 4000, 900),
        'node' => [], 'garis' => [],
    ];
    $ids = [];
    foreach (array_slice(is_array($raw['node'] ?? null) ? $raw['node'] : [], 0, 400) as $n) {
        if (!is_array($n)) continue;
        $id = (string)($n['id'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) || isset($ids[$id])) continue;
        $tipe = in_array($n['tipe'] ?? '', BAGAN_TIPE, true) ? (string)$n['tipe'] : 'unit';
        $ids[$id] = true;
        $out['node'][] = [
            'id' => $id, 'tipe' => $tipe,
            'jabatan' => bagan_str($n['jabatan'] ?? '', 200),
            'nama' => bagan_str($n['nama'] ?? '', 160),
            'ket' => bagan_str($n['ket'] ?? '', 1200),
            'orang' => preg_match('/^(satpolpp|damkar):[0-9]{1,9}$/', (string)($n['orang'] ?? '')) ? (string)$n['orang'] : '',
            'x' => bagan_int($n['x'] ?? 0, -500, 6000, 0),
            'y' => bagan_int($n['y'] ?? 0, -500, 4000, 0),
            'w' => bagan_int($n['w'] ?? 0, 30, 3000, 150),
            'h' => bagan_int($n['h'] ?? 0, 20, 2000, 44),
            'kunci' => !empty($n['kunci']),
        ];
    }
    $gid = [];
    foreach (array_slice(is_array($raw['garis'] ?? null) ? $raw['garis'] : [], 0, 800) as $g) {
        if (!is_array($g)) continue;
        $id = (string)($g['id'] ?? '');
        $dari = (string)($g['dari'] ?? ''); $ke = (string)($g['ke'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id) || isset($gid[$id]) || !isset($ids[$dari], $ids[$ke]) || $dari === $ke) continue;
        $gid[$id] = true;
        $b = $g['belok'] ?? null;
        $out['garis'][] = [
            'id' => $id, 'dari' => $dari, 'ke' => $ke,
            'jenis' => in_array($g['jenis'] ?? '', BAGAN_JENIS, true) ? (string)$g['jenis'] : 'lapor',
            'gaya' => in_array($g['gaya'] ?? '', BAGAN_GAYA, true) ? (string)$g['gaya'] : 'siku',
            'belok' => ($b === null || $b === '' || !is_numeric($b)) ? null : bagan_int($b, -500, 6000, 0),
        ];
    }
    return $out;
}

/** Data aktif: dari settings bila ada, jika tidak templat awal. */
/** Bagan khusus Satpol PP dan Damkar: kotak Bupati dan Sekretaris Daerah (dari bagan lama) dibuang bersama garisnya. */
function bagan_tanpa_pemda(array $d): array {
    $buang = ['bupati', 'sekda'];
    $d['node'] = array_values(array_filter($d['node'], static fn($n) => !in_array($n['id'], $buang, true)));
    $d['garis'] = array_values(array_filter($d['garis'], static fn($g) => !in_array($g['dari'], $buang, true) && !in_array($g['ke'], $buang, true)));
    return $d;
}

function bagan_data(): array {
    $s = function_exists('unit_settings') ? unit_settings('satpolpp') : [];
    $raw = json_decode((string)($s[BAGAN_KEY] ?? ''), true);
    if (is_array($raw)) {
        $d = bagan_bersihkan($raw);
        $d = bagan_tanpa_pemda($d);
        if ($d['node']) return $d;
    }
    return bagan_default();
}

/** Simpan. Kembalikan '' bila berhasil, atau pesan galat. */
function bagan_simpan(array $data): string {
    $pdo = portal_settings_pdo();
    if (!$pdo) return 'Penyimpanan belum tersedia. Periksa koneksi database Satpol PP di menu Cek dan perbaiki.';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return 'Data bagan tidak dapat diubah menjadi JSON.';
    try {
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'sqlite'
            ? 'INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v'
            : 'INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)';
        $pdo->prepare($sql)->execute([BAGAN_KEY, $json]);
        return '';
    } catch (Throwable $e) {
        return 'Bagan belum tersimpan. Pastikan tabel settings ada dan kolom v bertipe TEXT/LONGTEXT.';
    }
}

/** Normalisasi teks untuk pencocokan jabatan: huruf kecil, tanpa tanda baca. */
function bagan_norm(string $s): string {
    $s = mb_strtolower($s);
    $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s) ?? $s;
    return trim($s);
}

/**
 * Isi nama lengkap pejabat pada kotak yang namanya masih kosong (hanya untuk tampilan publik,
 * tidak disimpan). Sumber: tabel personel Satpol PP dan Damkar (jabatan cocok dengan kotak).
 * Kepala Satuan: bila tidak ada di personel, pakai BAGAN_NAMA_KASAT.
 */
function bagan_isi_nama(array $d): array {
    $people = [];
    if (function_exists('unit_personel')) {
        foreach (['satpolpp', 'damkar'] as $u) {
            try { $people = array_merge($people, unit_personel($u)); } catch (Throwable $e) {}
        }
    }
    $used = [];
    foreach ($d['node'] as &$n) {
        if ($n['nama'] !== '' || !in_array($n['tipe'], ['pimpinan', 'utama', 'bidang', 'unit'], true)) continue;
        $jab = bagan_norm($n['jabatan']);
        if ($jab === '') continue;
        // jabatan pejabat = "kepala" + nama unit (tanpa awalan jenis unit)
        $inti = preg_replace('/^(bidang|seksi|subbagian|sub bagian|satuan)\s+/u', '', $jab) ?? $jab;
        $role = match (true) {
            str_starts_with($jab, 'bidang') => ['kepala bidang', 'kabid'],
            str_starts_with($jab, 'seksi') => ['kepala seksi', 'kasi'],
            str_starts_with($jab, 'subbagian'), str_starts_with($jab, 'sub bagian') => ['kepala subbagian', 'kepala sub bagian', 'kasubag', 'kasubbag'],
            $jab === 'kepala satuan' => ['kepala satuan', 'kasat'],
            $jab === 'sekretaris' => ['sekretaris'],
            default => [],
        };
        if (!$role) continue;
        $kata = array_values(array_filter(explode(' ', $inti), static fn($w) => mb_strlen($w) > 3));
        foreach ($people as $p) {
            $id = (int)($p['id'] ?? 0) . ($p['unit'] ?? '');
            if (isset($used[$id]) || trim((string)$p['nama']) === '') continue;
            $hay = bagan_norm($p['jabatan'] . ' ' . $p['bidang']);
            $okRole = false;
            foreach ($role as $r) if (str_contains($hay, $r)) { $okRole = true; break; }
            if (!$okRole) continue;
            $okUnit = in_array($jab, ['kepala satuan', 'sekretaris'], true);
            if (!$okUnit) {
                if (str_contains($hay, $inti)) $okUnit = true;
                elseif ($kata) { $okUnit = true; foreach ($kata as $w) if (!str_contains($hay, $w)) { $okUnit = false; break; } }
            }
            if (!$okUnit) continue;
            $used[$id] = true;
            $n['nama'] = bagan_str($p['nama'], 160);
            break;
        }
        if ($n['nama'] === '' && $n['id'] === 'kasat') $n['nama'] = BAGAN_NAMA_KASAT;
    }
    unset($n);
    return $d;
}


/* ---------- Kartu biodata pejabat (tampil saat kotak bagan diklik) ----------
   Sumber: menu admin "Data personel". Yang tampil publik hanya data jabatan dan riwayat dinas.
   Alamat rumah, telepon pribadi, agama, dan jenis kelamin sengaja TIDAK ikut. */
function bagan_tgl_id(?string $t): string {
    $t = trim((string)$t);
    if ($t === '' || str_starts_with($t, '0000')) return '';
    $ts = strtotime($t); if (!$ts) return '';
    $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return (int)date('j', $ts) . ' ' . $b[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
function bagan_orang_lengkap(): array {
    $out = [];
    $q = [
        'satpolpp' => 'SELECT id,nip,nama,jabatan,pangkat,pendidikan,tempat_lahir,tgl_lahir,foto,status_nikah FROM personel WHERE aktif=1 AND tampil=1',
        'damkar'   => 'SELECT id,nip,nama,jabatan,pangkat,pendidikan,tempat_lahir,tgl_lahir,foto,status_nikah FROM personel WHERE tampil=1',
    ];
    foreach ($q as $u => $sql) {
        $pdo = unit_pdo($u);
        if ($pdo) kta_pastikan_kolom($pdo, 'personel', 'status_nikah');
        try { foreach (unit_rows($u, $sql) as $r) { $r['unit'] = $u; $out[] = $r; } } catch (Throwable $e) {}
    }
    return $out;
}
/**
 * Pasang kartu biodata pada SETIAP kotak bagan (kecuali area, legenda, catatan), supaya semua kotak bisa diklik.
 * Sumber data, urutan prioritas:
 *   1. Data kartu yang diisi admin (admin > Data kartu biodata), kunci = id kotak
 *   2. Data personel yang cocok (tautan "orang" atau nama)
 *   3. Kartu kosong berisi jabatan kotak (nama "belum diisi") agar kotak tetap bisa dibuka
 */
function bagan_isi_biodata(array $d): array {
    $peta = []; $id = [];
    foreach (bagan_orang_lengkap() as $o) {
        $k = bagan_norm((string)$o['nama']); if ($k !== '' && !isset($peta[$k])) $peta[$k] = $o;
        $id[$o['unit'] . ':' . $o['id']] = $o;
    }
    $rec = kartu_semua();
    foreach ($d['node'] as &$n) {
        if (!in_array($n['tipe'], KARTU_TIPE, true)) continue;
        $jab = (string)$n['jabatan'];
        if (isset($rec[$n['id']])) {
            $r = $rec[$n['id']];
            if ($n['nama'] === '' && $r['nama'] !== '') $n['nama'] = $r['nama'];
            $n['bio'] = kta_kartu([
                'unit' => $r['unit'], 'foto_unit' => 'satpolpp', 'nama' => $r['nama'] !== '' ? $r['nama'] : $n['nama'],
                'nip' => $r['nip'], 'tempat_lahir' => $r['tempat_lahir'], 'tgl_lahir' => $r['tgl_lahir'],
                'status_nikah' => $r['status_nikah'], 'alamat_kartu' => $r['alamat'], 'foto' => $r['foto'],
            ], $r['jabatan'] !== '' ? $r['jabatan'] : $jab);
            continue;
        }
        $o = ($n['orang'] ?? '') !== '' ? ($id[$n['orang']] ?? null) : ($n['nama'] !== '' ? ($peta[bagan_norm($n['nama'])] ?? null) : null);
        if ($o) {
            if ($n['nama'] === '') $n['nama'] = bagan_str((string)$o['nama'], 160);
            $n['bio'] = kta_kartu($o, $jab ?: (string)($o['jabatan'] ?? ''));
            continue;
        }
        $n['bio'] = kta_kartu(['unit' => kartu_unit_kotak($d, $n['id']), 'nama' => (string)$n['nama'], 'foto' => ''], $jab);
    }
    unset($n);
    return $d;
}

/** Urutan baca untuk daftar teks: atas ke bawah, kiri ke kanan. */
function bagan_urut_baca(array $d): array {
    $list = array_values(array_filter($d['node'], static fn($n) => !in_array($n['tipe'], ['area', 'legenda', 'catatan'], true) && $n['jabatan'] !== ''));
    usort($list, static fn($a, $b) => [$a['y'], $a['x']] <=> [$b['y'], $b['x']]);
    return $list;
}

/**
 * Tampilkan bagan di halaman publik. Kotak dan garis digambar oleh assets/bagan.js.
 * Daftar teks di bawahnya tetap terbaca tanpa JavaScript dan oleh pembaca layar.
 */
function bagan_render(?array $d = null, string $id = 'bagan-gabungan'): void {
    $d = bagan_isi_biodata(bagan_isi_nama($d ?? bagan_data()));
    $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    ?>
<figure class="bg-frame" id="<?= e($id) ?>" data-bagan>
  <figcaption class="bg-cap">
    <span class="bg-logos"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="" width="40" height="40"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="" width="40" height="40"></span>
    <span class="bg-titles"><b><?= e($d['judul']) ?></b><?php if ($d['sub'] !== ''): ?><small><?= e($d['sub']) ?></small><?php endif; ?></span>
    <span class="bg-zoom" role="group" aria-label="Perbesar bagan">
      <button type="button" data-z="out" aria-label="Perkecil">−</button>
      <button type="button" data-z="fit" class="bg-zv" aria-label="Paskan ke layar">100%</button>
      <button type="button" data-z="in" aria-label="Perbesar">+</button>
      <button type="button" data-z="full" aria-label="Layar penuh"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
    </span>
  </figcaption>
  <div class="bg-view" tabindex="0" aria-label="Bagan struktur organisasi, geser untuk melihat seluruhnya"><div class="bg-size"><div class="bg-stage"></div></div></div>
  <script type="application/json" class="bg-json"><?= $json ?></script>
  <details class="bg-text">
    <summary>Baca bagan sebagai daftar teks</summary>
    <ul>
      <?php foreach (bagan_urut_baca($d) as $n): ?>
        <li><b><?= e($n['jabatan']) ?></b><?php if ($n['nama'] !== ''): ?> — <?= e($n['nama']) ?><?php endif; ?><?php if ($n['ket'] !== ''): ?> <small>(<?= e($n['ket']) ?>)</small><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </details>
</figure>
<?php
}
