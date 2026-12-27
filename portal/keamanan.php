<?php
declare(strict_types=1);
/**
 * Keamanan gerbang login: reCAPTCHA v2 "Saya bukan robot", soal hitung cadangan, dan pembatas laju per IP.
 * Mandiri: tidak butuh bootstrap aplikasi mana pun, jadi dipakai bersama oleh portal, satpolpp, dan damkar.
 * Kunci Google ada di portal/data/keamanan.local.php (lihat keamanan.local.php.contoh). Tanpa kunci, captcha mati.
 */
if (!defined('KMN_FILE')) define('KMN_FILE', __DIR__ . '/data/keamanan.local.php');

/** Konfigurasi dengan nilai baku. Hanya kunci yang dikenal yang dibaca dari berkas. */
function kmn_cfg(bool $ulang = false): array {
    static $c = null;
    if ($ulang) $c = null;
    if ($c !== null) return $c;
    $baku = [
        'situs' => '', 'rahasia' => '', 'timeout' => 4,
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
        'login_maks' => 10, 'login_detik' => 900, 'daftar_maks' => 10, 'daftar_detik' => 3600,
        'laju_dir' => __DIR__ . '/data/laju',
    ];
    $c = $baku;
    if (is_file(KMN_FILE)) {
        try {
            $x = include KMN_FILE;
            if (is_array($x)) $c = array_replace($baku, array_intersect_key($x, $baku));
        } catch (Throwable $e) { /* berkas rusak: pakai nilai baku, captcha mati */ }
    }
    return $c;
}
function kmn_cfg_reset(): void { kmn_cfg(true); }

function kmn_aktif(): bool {
    $c = kmn_cfg();
    return trim((string)$c['situs']) !== '' && trim((string)$c['rahasia']) !== '';
}

/** IP klien dari REMOTE_ADDR saja. Header proxy bisa dipalsu, jadi tidak dipakai. */
function kmn_ip(): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/* ---------- Pembatas laju per IP (berkas .log, tanpa database) ---------- */

/** Berkas catatan untuk aksi ini dan IP ini, atau null bila penyimpanan tidak bisa dipakai. */
function kmn_laju_berkas(string $aksi): ?string {
    $dir = (string)kmn_cfg()['laju_dir'];
    if (!is_dir($dir)) {
        $induk = dirname($dir);
        if (!is_dir($induk) || !is_writable($induk)) return null;
        @mkdir($dir, 0775);
        if (!is_dir($dir)) return null;
    }
    if (!is_writable($dir)) return null;
    return $dir . '/' . hash('sha256', $aksi . '|' . kmn_ip()) . '.log';
}

/** Waktu kejadian dalam jendela $detik terakhir. */
function kmn_laju_baca(string $berkas, int $detik): array {
    $h = @fopen($berkas, 'rb');
    if (!$h) return [];
    $d = [];
    if (flock($h, LOCK_SH)) {
        $j = json_decode((string)stream_get_contents($h), true);
        if (is_array($j)) $d = $j;
        flock($h, LOCK_UN);
    }
    fclose($h);
    $batas = time() - $detik;
    return array_values(array_filter($d, static fn($t) => is_int($t) && $t >= $batas));
}

/** Benar bila IP ini masih boleh mencoba. Penyimpanan rusak: tetap boleh (gagal terbuka). */
function kmn_laju_ok(string $aksi, int $maks, int $detik): bool {
    try {
        $f = kmn_laju_berkas($aksi);
        if ($f === null) return true;
        return count(kmn_laju_baca($f, $detik)) < $maks;
    } catch (Throwable $e) { return true; }
}

/** Catat satu kegagalan atau percobaan untuk IP ini. */
function kmn_laju_hit(string $aksi): void {
    try {
        $f = kmn_laju_berkas($aksi);
        if ($f === null) return;
        $h = @fopen($f, 'c+b');
        if (!$h) return;
        if (flock($h, LOCK_EX)) {
            $j = json_decode((string)stream_get_contents($h), true);
            $d = is_array($j) ? array_values(array_filter($j, static fn($t) => is_int($t) && $t >= time() - 86400)) : [];
            $d[] = time();
            $d = array_slice($d, -200);
            ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d)); fflush($h);
            flock($h, LOCK_UN);
        }
        fclose($h);
        if (random_int(1, 200) === 1) kmn_laju_bersih();
    } catch (Throwable $e) { /* abaikan */ }
}

/** Hapus catatan yang sudah lebih dari sehari tak disentuh. */
function kmn_laju_bersih(): void {
    $dir = (string)kmn_cfg()['laju_dir'];
    foreach ((array)glob($dir . '/*.log') as $f) {
        if (is_file($f) && (int)@filemtime($f) < time() - 86400) @unlink($f);
    }
}

/* ---------- Captcha ---------- */

function kmn_soal_baru(): void {
    if (isset($_SESSION) && is_array($_SESSION)) $_SESSION['kmn_cap'] = [random_int(2, 9), random_int(2, 9)];
}

/** Tanya Google. Null bila Google tidak terjangkau atau balasannya tidak bisa dibaca. */
function kmn_panggil_google(string $token, ?string $rahasia = null): ?array {
    $c = kmn_cfg();
    if ($rahasia !== null) $c['rahasia'] = $rahasia;
    $url = (string)$c['verify_url'];
    $data = http_build_query(['secret' => (string)$c['rahasia'], 'response' => $token, 'remoteip' => kmn_ip()]);
    $to = max(1, (int)$c['timeout']);
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $to, CURLOPT_CONNECTTIMEOUT => $to, CURLOPT_FOLLOWLOCATION => false,
        ]);
        $raw = curl_exec($ch);
        if ((int)curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $raw = false;
        curl_close($ch);
    } elseif (ini_get('allow_url_fopen')) {
        $raw = @file_get_contents($url, false, stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $data, 'timeout' => $to,
        ]]));
    }
    if (!is_string($raw) || $raw === '') return null;
    $j = json_decode($raw, true);
    return is_array($j) ? $j : null;
}

/** Simpan kunci ke keamanan.local.php. Pengaturan lain di berkas itu dipertahankan. */
function kmn_simpan_kunci(string $situs, string $rahasia, array $tambah = []): bool {
    $lama = [];
    if (is_file(KMN_FILE)) { try { $x = include KMN_FILE; if (is_array($x)) $lama = $x; } catch (Throwable $e) {} }
    $isi = "<?php\nreturn " . var_export(array_replace($lama, ['situs' => $situs, 'rahasia' => $rahasia], $tambah), true) . ";\n";
    $tmp = KMN_FILE . '.tmp.php';
    if (@file_put_contents($tmp, $isi, LOCK_EX) === false) return false;
    @chmod($tmp, 0640);
    if (!@rename($tmp, KMN_FILE)) { @unlink($tmp); return false; }
    if (function_exists('opcache_invalidate')) @opcache_invalidate(KMN_FILE, true);
    kmn_cfg_reset();
    return true;
}

/** Isi mentah berkas kunci, termasuk kunci yang disimpan saat captcha dimatikan. */
function kmn_berkas(): array {
    if (!is_file(KMN_FILE)) return [];
    try { $x = include KMN_FILE; return is_array($x) ? $x : []; } catch (Throwable $e) { return []; }
}

/** Periksa jawaban soal hitung cadangan. */
function kmn_cek_hitung(): array {
    $cap = $_SESSION['kmn_cap'] ?? null;
    $jawab = trim((string)($_POST['kmn_hitung'] ?? ''));
    if (!is_array($cap) || $jawab === '' || !ctype_digit($jawab)) { kmn_soal_baru(); return [false, 'Jawab soal hitung dulu.']; }
    if ((int)$jawab !== (int)$cap[0] + (int)$cap[1]) { kmn_soal_baru(); return [false, 'Jawaban hitung salah. Coba soal yang baru.']; }
    unset($_SESSION['kmn_hitung'], $_SESSION['kmn_cap']);
    return [true, ''];
}

/**
 * Periksa captcha pada permintaan POST ini. Captcha mati (kunci kosong): selalu lolos.
 * @return array{0:bool,1:string}
 */
function kmn_cek(): array {
    if (!kmn_aktif()) return [true, ''];
    $adaSesi = isset($_SESSION) && is_array($_SESSION);
    if ($adaSesi && !empty($_SESSION['kmn_hitung'])) return kmn_cek_hitung();
    $token = trim((string)($_POST['g-recaptcha-response'] ?? ''));
    if ($token === '') return [false, 'Centang "Saya bukan robot" dulu.'];
    $hasil = kmn_panggil_google($token);
    if ($hasil === null) {
        if (!$adaSesi) return [true, ''];   // tanpa sesi soal hitung mustahil; pembatas laju tetap menjaga
        $_SESSION['kmn_hitung'] = 1; kmn_soal_baru();
        return [false, 'Layanan verifikasi Google tidak terjangkau. Jawab soal hitung di bawah lalu kirim lagi.'];
    }
    return !empty($hasil['success']) ? [true, ''] : [false, 'Verifikasi robot gagal. Muat ulang halaman lalu coba lagi.'];
}

/** HTML yang dipasang sebelum tombol kirim: kotak Google, atau soal hitung bila Google tidak terjangkau. */
function kmn_widget(): string {
    if (!kmn_aktif()) return '';
    if (isset($_SESSION) && is_array($_SESSION) && !empty($_SESSION['kmn_hitung'])) {
        if (empty($_SESSION['kmn_cap'])) kmn_soal_baru();
        [$a, $b] = $_SESSION['kmn_cap'];
        return '<div class="kmn-hitung" style="margin:12px 0"><label style="display:block;margin-bottom:6px;font-size:.9rem">Berapa ' . (int)$a . ' + ' . (int)$b . '?</label>'
             . '<input name="kmn_hitung" inputmode="numeric" autocomplete="off" required maxlength="3" style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit"></div>';
    }
    static $skrip = false;
    $h = '<div class="g-recaptcha" data-sitekey="' . htmlspecialchars((string)kmn_cfg()['situs'], ENT_QUOTES, 'UTF-8') . '" style="margin:12px 0"></div>';
    if (!$skrip) { $h .= '<script src="https://www.google.com/recaptcha/api.js" async defer></script>'; $skrip = true; }
    return $h;
}

/* ---------- Gerbang ---------- */

function kmn_pesan_blok(int $detik): string {
    return 'Terlalu banyak percobaan dari jaringan Anda. Coba lagi dalam sekitar ' . max(1, (int)ceil($detik / 60)) . ' menit.';
}

/** Gerbang sebelum memeriksa kata sandi. Kegagalan captcha ikut dihitung. @return array{0:bool,1:string} */
function kmn_gerbang_login(): array {
    $c = kmn_cfg();
    if (!kmn_laju_ok('login', (int)$c['login_maks'], (int)$c['login_detik'])) return [false, kmn_pesan_blok((int)$c['login_detik'])];
    [$ok, $pesan] = kmn_cek();
    if (!$ok) { kmn_laju_hit('login'); return [false, $pesan]; }
    return [true, ''];
}

/** Catat kata sandi salah. Dipanggil oleh halaman login setelah pemeriksaan gagal. */
function kmn_gagal_login(): void { kmn_laju_hit('login'); }

/** Gerbang pendaftaran akun. Setiap percobaan dihitung. @return array{0:bool,1:string} */
function kmn_gerbang_daftar(): array {
    $c = kmn_cfg();
    if (!kmn_laju_ok('daftar', (int)$c['daftar_maks'], (int)$c['daftar_detik'])) return [false, kmn_pesan_blok((int)$c['daftar_detik'])];
    kmn_laju_hit('daftar');
    return kmn_cek();
}
