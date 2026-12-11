<?php
/* ===================== URL & dasar ===================== */
function base_url(): string {
    static $b = null;
    if ($b !== null) return $b;
    if (BASE_URL_OVERRIDE !== '') return $b = rtrim(BASE_URL_OVERRIDE, '/');
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(ROOT_PATH);
    $doc = str_replace('\\', '/', $doc); $root = str_replace('\\', '/', $root);
    $b = ($doc && strpos($root, $doc) === 0) ? rtrim(substr($root, strlen($doc)), '/') : '';
    return $b;
}
function url(string $p = ''): string { return base_url() . '/' . ltrim($p, '/'); }
/** Alamat beranda Portal Terpadu (satu tingkat di atas folder aplikasi ini). */
function portal_home(): string { $b = base_url(); $d = str_replace('\\', '/', dirname($b !== '' ? $b : '/')); return ($d === '/' || $d === '.' || $d === '') ? '/' : rtrim($d, '/') . '/'; }
function abs_url(string $p = ''): string {
    $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $s . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function get(string $k, $d = ''): string { return trim((string)($_GET[$k] ?? $d)); }
function today(): string { return date('Y-m-d'); }
function nullable(string $v): ?string { return $v === '' ? null : $v; }

/* ===================== Flash & CSRF ===================== */
function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = ['m' => $msg, 't' => $type]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'json') !== false) { header('Content-Type: application/json'); die(json_encode(['ok' => false, 'msg' => 'Sesi kedaluwarsa. Muat ulang halaman.'])); }
        die('Sesi formulir kedaluwarsa. Silakan kembali dan muat ulang halaman.');
    }
}

/* ===================== Pengaturan ===================== */
function settings(bool $refresh = false): array {
    static $s = null;
    if ($s === null || $refresh) { $s = []; foreach (rows('SELECT k, v FROM settings') as $r) $s[$r['k']] = $r['v']; }
    return $s;
}
function setting(string $k, string $d = ''): string { $s = settings(); return isset($s[$k]) && $s[$k] !== '' ? $s[$k] : $d; }
function set_setting(string $k, string $v): void {
    if (val('SELECT COUNT(*) FROM settings WHERE k = ?', [$k])) update('settings', ['v' => $v], 'k = ?', [$k]);
    else insert('settings', ['k' => $k, 'v' => $v]);
}
function lines(string $t): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', $t)), fn($x) => $x !== '')); }

/* ===================== Tanggal & format ===================== */
const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const ROMAWI = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
function tgl_indo(?string $d, bool $hari = false): string {
    if (!$d || strpos($d, '0000') === 0) return '-';
    $t = strtotime($d); if (!$t) return '-';
    return ($hari ? HARI[(int)date('w', $t)] . ', ' : '') . date('j', $t) . ' ' . BULAN[(int)date('n', $t)] . ' ' . date('Y', $t);
}
function tgl_pendek(?string $d): string {
    if (!$d) return '-'; $t = strtotime($d); return $t ? date('d', $t) . ' ' . substr(BULAN[(int)date('n', $t)], 0, 3) . ' ' . date('Y', $t) : '-';
}
function waktu_lalu(string $dt): string {
    $d = time() - strtotime($dt);
    if ($d < 60) return 'baru saja';
    if ($d < 3600) return floor($d / 60) . ' menit lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam lalu';
    if ($d < 86400 * 30) return floor($d / 86400) . ' hari lalu';
    return tgl_indo($dt);
}
function umur(?string $lahir): string { if (!$lahir) return '-'; return (new DateTime($lahir))->diff(new DateTime())->y . ' tahun'; }
function ukuran_file(int $b): string { return $b > 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB'; }
function slugify(string $s): string { $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-')); return $s ?: 'berita'; }
function ringkas(string $html, int $n = 140): string { $t = trim(preg_replace('/\s+/', ' ', strip_tags($html))); return mb_strlen($t) > $n ? mb_substr($t, 0, $n) . '…' : $t; }
function inisial(string $nama): string {
    $n = preg_replace('/^(Drs\.|Dr\.|H\.|Hj\.|Ir\.)\s*/i', '', trim($nama)); $p = preg_split('/[\s,]+/', $n);
    return strtoupper(mb_substr($p[0] ?? '?', 0, 1) . mb_substr($p[1] ?? '', 0, 1));
}

/* ===================== Telepon / WhatsApp ===================== */
function normalisasi_wa(string $no): string {
    $n = preg_replace('/\D+/', '', $no);
    if ($n === '') return '';
    if (strpos($n, '62') === 0) return $n;
    if (strpos($n, '0') === 0) return '62' . substr($n, 1);
    if (strpos($n, '8') === 0) return '62' . $n;
    return $n;
}

/* ===================== Label ===================== */
function sifat_list(): array { return ['biasa' => 'Biasa', 'penting' => 'Penting', 'segera' => 'Segera', 'rahasia' => 'Rahasia']; }
function status_surat_list(): array { return ['baru' => 'Tercatat', 'diproses' => 'Diproses', 'disposisi' => 'Didisposisikan', 'selesai' => 'Selesai']; }
function badge(string $txt, string $cls = ''): string { return '<span class="badge b-' . e($cls ?: $txt) . '">' . e(ucfirst($txt)) . '</span>'; }
function jenis_laporan_list(): array { return ['Kebakaran', 'Penyelamatan / Evakuasi', 'Evakuasi Hewan Berbahaya', 'Permintaan Layanan', 'Pengaduan / Saran', 'Pesan Umum']; }
function kecamatan_list(): array { return ['Argapura', 'Banjaran', 'Bantarujeg', 'Cigasong', 'Cikijing', 'Cingambul', 'Dawuan', 'Jatitujuh', 'Jatiwangi', 'Kadipaten', 'Kasokandel', 'Kertajati', 'Lemahsugih', 'Leuwimunding', 'Ligung', 'Majalengka', 'Maja', 'Malausma', 'Palasah', 'Panyingkiran', 'Rajagaluh', 'Sindang', 'Sindangwangi', 'Sukahaji', 'Sumberjaya', 'Talaga']; }

/* ===================== Upload ===================== */
function upload_file(string $field, string $folder, array $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'webp'], ?string &$err = null): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Unggah gagal (kode ' . $f['error'] . ').'; return null; }
    if ($f['size'] > MAX_UPLOAD_MB * 1048576) { $err = 'Ukuran file maksimal ' . MAX_UPLOAD_MB . ' MB.'; return null; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) { $err = 'Jenis file tidak diizinkan (' . e($ext) . ').'; return null; }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && !@getimagesize($f['tmp_name'])) { $err = 'File gambar tidak valid.'; return null; }
    $dir = ROOT_PATH . '/uploads/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { $err = 'Gagal menyimpan file.'; return null; }
    return $folder . '/' . $name;
}
function hapus_file(?string $rel): void {
    if (!$rel || strpos($rel, '..') !== false) return;
    $p = ROOT_PATH . '/uploads/' . $rel; if (is_file($p)) @unlink($p);
}
function upload_url(?string $rel): string { return $rel ? url('uploads/' . $rel) : ''; }

/* ===================== Pagination ===================== */
function paginate(int $total, int $per, int $page): array {
    $pages = max(1, (int)ceil($total / $per)); $page = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}
function pagination_html(array $pg): string {
    if ($pg['pages'] <= 1) return '';
    $qs = $_GET; $h = '<nav class="pager" aria-label="Halaman">';
    $link = function ($p, $label, $cls = '') use ($qs) { $qs['page'] = $p; return '<a class="' . $cls . '" href="?' . e(http_build_query($qs)) . '">' . $label . '</a>'; };
    if ($pg['page'] > 1) $h .= $link($pg['page'] - 1, '‹');
    for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++) $h .= $link($i, $i, $i == $pg['page'] ? 'on' : '');
    if ($pg['page'] < $pg['pages']) $h .= $link($pg['page'] + 1, '›');
    return $h . '</nav>';
}

/* ===================== Log ===================== */
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }
function now(): string { return date('Y-m-d H:i:s'); }
function log_act(string $aksi, string $detail = ''): void {
    $u = $_SESSION['user'] ?? null;
    try { insert('log_aktivitas', ['user_id' => $u['id'] ?? null, 'nama' => $u['nama'] ?? 'Publik', 'aksi' => $aksi, 'detail' => mb_substr($detail, 0, 250), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']); } catch (Throwable $e) {}
}

/* ===================== Penomoran ===================== */
function nomor_keluar_berikut(string $tgl, ?int $klas_id): array {
    $y = substr($tgl, 0, 4);
    $urut = (int) val("SELECT COALESCE(MAX(urut),0) FROM surat_keluar WHERE SUBSTR(tgl_surat,1,4) = ?", [$y]) + 1;
    return [$urut, format_nomor_keluar($urut, $tgl, $klas_id)];
}
function format_nomor_keluar(int $urut, string $tgl, ?int $klas_id): string {
    $kode = $klas_id ? (val('SELECT kode FROM klasifikasi WHERE id = ?', [$klas_id]) ?: '000') : '000';
    $t = strtotime($tgl);
    return strtr(setting('format_nomor', '{urut}/{kode}/{unit}/{romawi}/{tahun}'), [
        '{urut}' => str_pad((string)$urut, 3, '0', STR_PAD_LEFT), '{kode}' => $kode, '{unit}' => setting('kode_unit', 'DAMKAR'),
        '{romawi}' => ROMAWI[(int)date('n', $t)], '{bulan}' => date('m', $t), '{tahun}' => date('Y', $t)]);
}
function agenda_masuk_berikut(string $tgl): array {
    $y = substr($tgl, 0, 4);
    $urut = (int) val("SELECT COALESCE(MAX(urut),0) FROM surat_masuk WHERE SUBSTR(tgl_terima,1,4) = ?", [$y]) + 1;
    return [$urut, agenda_format_masuk($urut, $tgl)];
}
/** Nomor agenda surat masuk, mis. SM/007/X/2026 */
function agenda_format_masuk(int $urut, string $tgl): string {
    $t = strtotime($tgl) ?: time();
    return 'SM/' . str_pad((string) $urut, 3, '0', STR_PAD_LEFT) . '/' . ROMAWI[(int) date('n', $t)] . '/' . date('Y', $t);
}
/** Nomor agenda surat keluar, mis. SK/008/XI/2026 */
function agenda_format_keluar(int $urut, string $tgl): string {
    $t = strtotime($tgl) ?: time();
    return 'SK/' . str_pad((string) $urut, 3, '0', STR_PAD_LEFT) . '/' . ROMAWI[(int) date('n', $t)] . '/' . date('Y', $t);
}
/** Gabungan surat masuk + keluar untuk Buku agenda, sudah terfilter dan terurut (terbaru dulu). */
function agenda_gabungan(string $q = '', string $arah = '', string $status = '', string $jenis = ''): array {
    $out = [];
    if ($arah !== 'keluar') foreach (rows('SELECT * FROM surat_masuk') as $r) {
        [$sl, $sk] = status_agenda('masuk', $r);
        $out[] = ['arah' => 'masuk', 'id' => (int) $r['id'], 'agenda' => $r['no_agenda'], 'tgl' => $r['tgl_terima'], 'nomor' => (string) $r['no_surat'], 'pihak' => $r['pengirim'], 'perihal' => $r['perihal'], 'jenis' => $r['jenis'] ?? 'Lainnya', 'sl' => $sl, 'sk' => $sk];
    }
    if ($arah !== 'masuk') foreach (rows('SELECT * FROM surat_keluar') as $r) {
        [$sl, $sk] = status_agenda('keluar', $r);
        $out[] = ['arah' => 'keluar', 'id' => (int) $r['id'], 'agenda' => agenda_format_keluar((int) ($r['urut'] ?: $r['id']), (string) $r['tgl_surat']), 'tgl' => $r['tgl_surat'], 'nomor' => (string) $r['no_surat'], 'pihak' => $r['tujuan'], 'perihal' => $r['perihal'], 'jenis' => $r['jenis'] ?? 'Lainnya', 'sl' => $sl, 'sk' => $sk];
    }
    $out = array_values(array_filter($out, function ($r) use ($q, $status, $jenis) {
        if ($status !== '' && $r['sk'] !== $status) return false;
        if ($jenis !== '' && $r['jenis'] !== $jenis) return false;
        if ($q !== '' && stripos($r['agenda'] . ' ' . $r['nomor'] . ' ' . $r['pihak'] . ' ' . $r['perihal'], $q) === false) return false;
        return true;
    }));
    usort($out, function ($a, $b) { return [$b['tgl'], $b['agenda']] <=> [$a['tgl'], $a['agenda']]; });
    return $out;
}
function jenis_list(): array { return ['Surat Tugas', 'Undangan', 'Pemberitahuan', 'Permohonan', 'Jawaban', 'Laporan', 'Rekomendasi', 'Edaran', 'Keterangan', 'Lainnya']; }
/** Jenis surat tetap punya pilihan umum, tetapi pengirim/petugas boleh menuliskan jenis lain. */
function jenis_valid(string $j): string {
    $j = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', strip_tags($j)));
    $j = preg_replace('/\s+/', ' ', $j);
    return $j === '' ? 'Lainnya' : mb_substr($j, 0, 40);
}
/** Format dokumen yang lazim dipakai untuk surat dan lampiran administrasi. */
function format_surat_file_list(): array {
    return ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv'];
}
function format_surat_accept(): string {
    return implode(',', array_map(static fn($ext) => '.' . $ext, format_surat_file_list()));
}
function jenis_dari_perihal(string $p): string {
    $p = mb_strtolower($p);
    foreach (['undangan' => 'Undangan', 'surat tugas' => 'Surat Tugas', 'rekomendasi' => 'Rekomendasi', 'jawaban' => 'Jawaban', 'balasan' => 'Jawaban', 'permohonan' => 'Permohonan', 'permintaan' => 'Permohonan', 'pemberitahuan' => 'Pemberitahuan', 'laporan' => 'Laporan', 'hasil' => 'Laporan', 'edaran' => 'Edaran', 'keterangan' => 'Keterangan', 'tugas' => 'Surat Tugas'] as $k => $v) if (strpos($p, $k) !== false) return $v;
    return 'Lainnya';
}
/** Label status gabungan untuk Buku agenda: draft / tercatat / disposisi / selesai / diarsipkan */
function status_agenda(string $arah, array $r): array {
    if (!empty($r['arsip'])) return ['Diarsipkan', 'arsip'];
    if ($arah === 'keluar') return $r['status'] === 'draft' ? ['Draft', 'draft'] : ['Tercatat', 'tercatat'];
    $map = ['baru' => ['Tercatat', 'tercatat'], 'diproses' => ['Diproses', 'diproses'], 'disposisi' => ['Disposisi', 'disposisi'], 'selesai' => ['Selesai', 'selesai']];
    return $map[$r['status']] ?? ['Tercatat', 'tercatat'];
}

/* ===================== Kop surat ===================== */
function logo_url(bool $abs = false): string {
    $l = setting('logo');
    $p = $l ? 'uploads/' . $l : 'assets/img/logo.png';
    return $abs ? abs_url($p) : url($p);
}
/** Opsi logo kop per surat: posisi (kiri/tengah/kanan/tanpa), ukuran 40-160 px, file logo kustom (opsional) */
function kop_opts(?array $r = null): array {
    $pos = (string) ($r['logo_posisi'] ?? 'kiri');
    if (!in_array($pos, ['kiri', 'tengah', 'kanan', 'tanpa'], true)) $pos = 'kiri';
    $size = (int) ($r['logo_ukuran'] ?? 76);
    $size = max(40, min(160, $size ?: 76));
    $file = (string) ($r['logo_file'] ?? '');
    if (!preg_match('#^logo/[A-Za-z0-9_.-]+$#', $file) || !is_file(ROOT_PATH . '/uploads/' . $file)) $file = '';
    $x = max(-200, min(200, (int) ($r['logo_x'] ?? 0))); $y = max(-60, min(120, (int) ($r['logo_y'] ?? 0)));
    return ['pos' => $pos, 'size' => $size, 'file' => $file, 'x' => $x, 'y' => $y];
}
function logo_kop_url(string $file = '', bool $abs = false): string {
    if ($file === '') return logo_url($abs);
    $p = 'uploads/' . $file;
    return $abs ? abs_url($p) : url($p);
}
/** Naskah contoh (isi surat saja) untuk tombol "Contoh naskah" */
function contoh_naskah(): array {
    $j = 'style="text-align:justify;text-indent:36px"';
    return [
        ['Surat tugas', 'Surat Tugas', 'Surat Tugas Petugas Siaga', "<p>Dengan hormat,</p><p $j>Berdasarkan kebutuhan pelayanan dan pengamanan, dengan ini kami menugaskan personel Bidang Pemadam Kebakaran untuk melaksanakan tugas siaga pada kegiatan <b>(isi nama kegiatan)</b> yang akan diselenggarakan pada hari/tanggal <b>(isi hari, tanggal)</b>, pukul <b>(isi jam)</b> WIB, bertempat di <b>(isi lokasi)</b>.</p><p $j>Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>"],
        ['Undangan', 'Undangan', 'Undangan Rapat Koordinasi Kesiapsiagaan', "<p>Dengan hormat,</p><p $j>Sehubungan dengan upaya peningkatan kesiapsiagaan penanggulangan kebakaran, kami mengundang Bapak/Ibu untuk menghadiri rapat koordinasi yang akan dilaksanakan pada:</p><table style='margin-left:36px'><tbody><tr><td style='width:110px'>Hari/tanggal</td><td style='width:12px'>:</td><td>(isi hari, tanggal)</td></tr><tr><td>Waktu</td><td>:</td><td>(isi jam) WIB s.d. selesai</td></tr><tr><td>Tempat</td><td>:</td><td>(isi lokasi)</td></tr><tr><td>Acara</td><td>:</td><td>(isi acara)</td></tr></tbody></table><p $j>Demikian undangan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.</p>"],
        ['Pemberitahuan', 'Pemberitahuan', 'Pemberitahuan Penyuluhan dan Simulasi Penanggulangan Kebakaran', "<p>Dengan hormat,</p><p $j>Bersama ini kami beritahukan bahwa Bidang Pemadam Kebakaran akan melaksanakan penyuluhan dan simulasi penanggulangan kebakaran pada hari/tanggal <b>(isi hari, tanggal)</b>, pukul <b>(isi jam)</b> WIB, bertempat di <b>(isi lokasi)</b>.</p><p $j>Sehubungan dengan hal tersebut, kami mohon dukungan dan kerja sama Bapak/Ibu agar kegiatan dapat berjalan dengan lancar.</p><p $j>Demikian pemberitahuan ini kami sampaikan, atas perhatiannya diucapkan terima kasih.</p>"],
        ['Rekomendasi proteksi', 'Rekomendasi', 'Rekomendasi Sistem Proteksi Kebakaran', "<p>Dengan hormat,</p><p $j>Menindaklanjuti surat permohonan Saudara dan berdasarkan hasil pemeriksaan sistem proteksi kebakaran pada bangunan <b>(isi nama bangunan)</b> yang beralamat di <b>(isi alamat)</b>, dengan ini kami memberikan rekomendasi sebagai berikut:</p><ol><li>Menyediakan dan merawat alat pemadam api ringan (APAR) pada titik yang mudah dijangkau;</li><li>Memasang tanda jalur evakuasi dan titik kumpul;</li><li>Melaksanakan simulasi evakuasi kebakaran secara berkala.</li></ol><p $j>Demikian rekomendasi ini kami sampaikan untuk dapat dilaksanakan sebagaimana mestinya.</p>"],
        ['Jawaban surat', 'Jawaban', 'Jawaban atas Surat Saudara', "<p>Dengan hormat,</p><p $j>Menjawab surat Saudara nomor <b>(isi nomor surat)</b> tanggal <b>(isi tanggal surat)</b> perihal <b>(isi perihal)</b>, dengan ini kami sampaikan bahwa <b>(isi jawaban)</b>.</p><p $j>Demikian jawaban ini kami sampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.</p>"],
        ['Laporan', 'Laporan', 'Laporan Pelaksanaan Kegiatan', "<p>Dengan hormat,</p><p $j>Bersama ini kami laporkan pelaksanaan kegiatan <b>(isi nama kegiatan)</b> yang telah dilaksanakan pada hari/tanggal <b>(isi hari, tanggal)</b> bertempat di <b>(isi lokasi)</b> dengan hasil sebagai berikut:</p><ol><li>(isi hasil pertama);</li><li>(isi hasil kedua);</li><li>(isi hasil ketiga).</li></ol><p $j>Demikian laporan ini kami sampaikan, mohon petunjuk lebih lanjut.</p>"],
    ];
}

/** Menyiapkan/memperbarui skema database lama secara otomatis (sekali saja, ditandai di tabel settings). */
const SCHEMA_V = '6';
function ensure_schema(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        if (setting('schema_v') === SCHEMA_V) return $ok = true;
        $cols = function (string $t): array { return DB_DRIVER === 'sqlite' ? array_column(rows("PRAGMA table_info($t)"), 'name') : array_column(rows("SHOW COLUMNS FROM $t"), 'Field'); };
        $add = function (string $t, string $c, string $def) use ($cols): void { if (!in_array($c, $cols($t), true)) db()->exec("ALTER TABLE $t ADD COLUMN $c $def"); };
        $add('users', 'aktif', 'TINYINT NOT NULL DEFAULT 1');
        // Pendaftaran pegawai lewat verifikasi KTP (disetujui admin)
        $add('users', 'menunggu', 'TINYINT NOT NULL DEFAULT 0');
        $add('users', 'nik_hash', 'VARCHAR(64) NULL');
        $add('users', 'nik_mask', 'VARCHAR(20) NULL');
        $add('users', 'tempat_lahir', 'VARCHAR(80) NULL');
        $add('users', 'tgl_lahir', 'DATE NULL');
        $add('users', 'jk', 'VARCHAR(12) NULL');
        $add('users', 'alamat', 'VARCHAR(255) NULL');
        $add('users', 'telp', 'VARCHAR(30) NULL');
        $add('users', 'gagal', 'INT NOT NULL DEFAULT 0');
        $add('users', 'terkunci_sampai', 'INT NOT NULL DEFAULT 0');
        $add('surat_keluar', 'logo_posisi', "VARCHAR(10) NOT NULL DEFAULT 'kiri'");
        $add('surat_keluar', 'logo_ukuran', 'INT NOT NULL DEFAULT 76');
        $add('surat_keluar', 'logo_file', 'VARCHAR(255) NULL');
        $add('surat_keluar', 'logo_x', 'INT NOT NULL DEFAULT 0');
        $add('surat_keluar', 'logo_y', 'INT NOT NULL DEFAULT 0');
        $add('surat_keluar', 'jenis', "VARCHAR(40) NOT NULL DEFAULT 'Lainnya'");
        $add('surat_keluar', 'data_json', 'LONGTEXT NULL');
        $add('surat_masuk', 'jenis', "VARCHAR(40) NOT NULL DEFAULT 'Lainnya'");
        foreach (['surat_masuk', 'surat_keluar'] as $t) foreach (rows("SELECT id, perihal FROM $t WHERE jenis = 'Lainnya'") as $r) { $j = jenis_dari_perihal((string) $r['perihal']); if ($j !== 'Lainnya') update($t, ['jenis' => $j], 'id = ?', [$r['id']]); }
        foreach (rows("SELECT id, urut, tgl_terima FROM surat_masuk WHERE no_agenda LIKE '%/AGD/%'") as $r) update('surat_masuk', ['no_agenda' => agenda_format_masuk((int) $r['urut'], (string) $r['tgl_terima'])], 'id = ?', [$r['id']]);
        if (!val("SELECT COUNT(*) FROM settings WHERE k = 'nama_bidang'")) set_setting('nama_bidang', 'Bidang Pemadam Kebakaran');
        if (!val("SELECT COUNT(*) FROM template_surat WHERE kategori <> 'Kustom' AND isi NOT LIKE '%{{nomor}}%'")) {
            foreach (contoh_naskah() as $n) insert('template_surat', ['nama' => $n[0], 'kategori' => $n[1], 'perihal' => $n[2], 'isi' => $n[3]]);
        }
        set_setting('schema_v', SCHEMA_V); settings(true);
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function ensure_kop_columns(): bool { return ensure_schema(); }
/** Bagian teks kop (tanpa logo) - dipakai server dan editor JS agar tampilannya identik */
function kop_teks_html(): string {
    return '<div style="font-size:14pt;letter-spacing:.5px">' . e(setting('pemda', 'PEMERINTAH KABUPATEN MAJALENGKA')) . '</div>'
        . '<div style="font-size:15pt;font-weight:bold">' . e(mb_strtoupper(setting('nama_instansi', 'Damkar Majalengka'))) . '</div>'
        . (setting('nama_bidang') !== '' ? '<div style="font-size:12.5pt;font-weight:bold">' . e(mb_strtoupper(setting('nama_bidang'))) . '</div>' : '')
        . '<div style="font-size:9.5pt">' . e(setting('alamat')) . '</div>'
        . '<div style="font-size:9.5pt">Telp. ' . e(setting('telepon')) . ' &nbsp;|&nbsp; Darurat ' . e(setting('darurat', '113')) . ' &nbsp;|&nbsp; ' . e(setting('email')) . '</div>';
}
function kop_surat_html(bool $abs = false, ?array $row = null): string {
    $o = kop_opts($row); $s = $o['size']; $w = $s + 8;
    $geser = $abs ? '' : ';position:relative;left:' . $o['x'] . 'px;top:' . $o['y'] . 'px';
    $img = '<img src="' . e(logo_kop_url($o['file'], $abs)) . '" alt="Logo" width="' . $s . '" height="' . $s . '" style="width:' . $s . 'px;height:' . $s . 'px;object-fit:contain' . $geser . '">';
    if ($abs && ($o['x'] > 0 || $o['y'] > 0)) $img = '<div style="margin-left:' . max(0, $o['x']) . 'px;margin-top:' . max(0, $o['y']) . 'px">' . $img . '</div>';  // Word: pakai margin, bukan posisi relatif
    $tdT = '<td style="text-align:center;padding:0 0 8px;font-family:\'Times New Roman\',serif;line-height:1.25">';
    $teks = kop_teks_html();
    if ($o['pos'] === 'tanpa') $cells = $tdT . $teks . '</td>';
    elseif ($o['pos'] === 'tengah') $cells = $tdT . '<div style="padding-bottom:4px">' . $img . '</div>' . $teks . '</td>';
    else {
        $tdI = '<td style="width:' . $w . 'px;padding:0 0 8px;vertical-align:middle;text-align:' . ($o['pos'] === 'kanan' ? 'right' : 'left') . '">' . $img . '</td>';
        $tdS = '<td style="width:' . $w . 'px"></td>';
        $cells = $o['pos'] === 'kiri' ? $tdI . $tdT . $teks . '</td>' . $tdS : $tdS . $tdT . $teks . '</td>' . $tdI;
    }
    return '<table class="kop" style="width:100%;border-collapse:collapse;border-bottom:3px double #000;margin-bottom:14px"><tbody><tr>' . $cells . '</tr></tbody></table>';
}
function css_surat(): string {
    return "font-family:'Times New Roman',Times,serif;font-size:12pt;line-height:1.5;color:#000;";
}

/* ===================== Dokumen surat (Word) ===================== */
function surat_full_html(string $isi, bool $abs = true, ?array $row = null): string {
    return '<div class="surat-body" style="' . css_surat() . '">' . kop_surat_html($abs, $row) . $isi . '</div>';
}
function word_document(string $title, string $inner): string {
    return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><title>' . e($title) . '</title>'
        . '<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->'
        . '<style>@page Section1{size:21.0cm 29.7cm;margin:1.8cm 2.2cm 1.8cm 2.2cm;mso-page-orientation:portrait}div.Section1{page:Section1}'
        . 'body{font-family:"Times New Roman",serif;font-size:12pt}p{margin:0 0 8pt;line-height:150%}table{border-collapse:collapse}.pb{page-break-after:always}</style></head>'
        . '<body><div class="Section1">' . $inner . '</div></body></html>';
}
function send_word(string $filename, string $inner): void {
    header('Content-Type: application/msword; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) . '.doc"');
    echo "\xEF\xBB\xBF" . word_document($filename, $inner); exit;
}
/** Bersihkan HTML dari editor: buang script/atribut event */
function bersihkan_html(string $h): string {
    $h = preg_replace('#<(script|style|iframe|object|embed|link|meta)[^>]*>.*?</\1>#is', '', $h);
    $h = preg_replace('#<(script|style|iframe|object|embed|link|meta)[^>]*/?>#is', '', $h);
    $h = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $h);
    $h = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $h);
    return $h;
}

/* ===================== Statistik ===================== */
function bulanan(string $table, string $col, string $year, string $extra = ''): array {
    $out = array_fill(1, 12, 0);
    foreach (rows("SELECT SUBSTR($col,6,2) AS m, COUNT(*) AS c FROM $table WHERE SUBSTR($col,1,4) = ? $extra GROUP BY SUBSTR($col,6,2)", [$year]) as $r) $out[(int)$r['m']] = (int)$r['c'];
    return $out;
}
function daftar_tahun(): array {
    $ys = [];
    foreach (rows("SELECT DISTINCT SUBSTR(tgl_terima,1,4) AS y FROM surat_masuk UNION SELECT DISTINCT SUBSTR(tgl_surat,1,4) FROM surat_keluar") as $r) if ($r['y']) $ys[] = $r['y'];
    $ys[] = date('Y'); $ys = array_unique($ys); rsort($ys); return $ys;
}
