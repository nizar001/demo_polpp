<?php
declare(strict_types=1);
/**
 * Endpoint cuaca untuk widget di navigasi.
 * Sumber utama : BMKG (prakiraan per 3 jam, tingkat desa/kelurahan).
 * Cadangan     : Open-Meteo (berdasarkan koordinat), dipakai bila BMKG gagal.
 * Hasil di-cache 20 menit agar server tidak memanggil API di setiap kunjungan.
 *
 * UBAH LOKASI di dua konstanta berikut:
 *  - CUACA_ADM4 : kode wilayah desa/kelurahan (cek di data.bmkg.go.id/prakiraan-cuaca)
 *  - CUACA_LAT / CUACA_LON : koordinat cadangan
 */
const CUACA_ADM4  = '32.10.07.1001';
const CUACA_NAMA  = 'Majalengka';
const CUACA_LAT   = -6.8364;
const CUACA_LON   = 108.2277;
const CUACA_TTL   = 1200;

date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

function cu_get(string $url): ?array {
    $ctx = stream_context_create(['http' => ['timeout' => 6, 'header' => "User-Agent: PortalMajalengka/1.0\r\nAccept: application/json\r\n"]]);
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_USERAGENT => 'PortalMajalengka/1.0', CURLOPT_FOLLOWLOCATION => true]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 400) $raw = false;
    } else {
        $raw = @file_get_contents($url, false, $ctx);
    }
    if (!is_string($raw) || $raw === '') return null;
    $j = json_decode($raw, true);
    return is_array($j) ? $j : null;
}

/** Terjemah arah angin (kode Inggris) ke bahasa Indonesia. */
function cu_arah(string $w): string {
    static $m = ['N' => 'Utara', 'NNE' => 'Utara Timur Laut', 'NE' => 'Timur Laut', 'ENE' => 'Timur Timur Laut', 'E' => 'Timur', 'ESE' => 'Timur Tenggara',
        'SE' => 'Tenggara', 'SSE' => 'Selatan Tenggara', 'S' => 'Selatan', 'SSW' => 'Selatan Barat Daya', 'SW' => 'Barat Daya', 'WSW' => 'Barat Barat Daya',
        'W' => 'Barat', 'WNW' => 'Barat Barat Laut', 'NW' => 'Barat Laut', 'NNW' => 'Utara Barat Laut'];
    return $m[strtoupper(trim($w))] ?? ($w !== '' ? $w : '-');
}
function cu_arah_derajat(float $deg): string {
    $n = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
    return cu_arah($n[(int)round(fmod($deg + 360, 360) / 45) % 8]);
}

/** Kode cuaca BMKG -> [jenis ikon, teks]. */
function cu_bmkg_jenis(int $c, string $desc): array {
    if ($c === 0) return ['cerah', $desc ?: 'Cerah'];
    if ($c === 1 || $c === 2) return ['cerah-berawan', $desc ?: 'Cerah Berawan'];
    if ($c === 3) return ['berawan', $desc ?: 'Berawan'];
    if ($c === 4) return ['mendung', $desc ?: 'Berawan Tebal'];
    if ($c === 5 || $c === 10 || $c === 45) return ['kabut', $desc ?: 'Kabut'];
    if ($c >= 95) return ['petir', $desc ?: 'Hujan Petir'];
    if ($c >= 60) return ['hujan', $desc ?: 'Hujan'];
    return ['berawan', $desc ?: 'Berawan'];
}

/** Kode WMO Open-Meteo -> [jenis ikon, teks]. */
function cu_wmo(int $c): array {
    if ($c === 0) return ['cerah', 'Cerah'];
    if ($c === 1 || $c === 2) return ['cerah-berawan', 'Cerah Berawan'];
    if ($c === 3) return ['mendung', 'Berawan Tebal'];
    if ($c === 45 || $c === 48) return ['kabut', 'Kabut'];
    if ($c >= 95) return ['petir', 'Hujan Petir'];
    if (($c >= 51 && $c <= 67) || ($c >= 80 && $c <= 82)) return ['hujan', $c >= 63 || $c >= 81 ? 'Hujan Lebat' : 'Hujan Ringan'];
    return ['berawan', 'Berawan'];
}

function cu_malam(string $local): bool {
    $h = (int)substr($local, 11, 2);
    return $h >= 18 || $h < 5;
}

/** Normalisasi respons BMKG. */
function cu_parse_bmkg(array $j, int $now): ?array {
    $days = $j['data'][0]['cuaca'] ?? null;
    if (!is_array($days)) return null;
    $slots = [];
    foreach ($days as $day) {
        foreach ((array)$day as $s) {
            if (!is_array($s) || empty($s['local_datetime'])) continue;
            $ts = strtotime((string)$s['local_datetime']);
            if (!$ts) continue;
            [$jenis, $teks] = cu_bmkg_jenis((int)($s['weather'] ?? 3), (string)($s['weather_desc'] ?? ''));
            $slots[] = ['ts' => $ts, 'jam' => date('H.i', $ts), 't' => (int)round((float)($s['t'] ?? 0)), 'hu' => (int)($s['hu'] ?? 0),
                'ws' => round((float)($s['ws'] ?? 0)), 'wd' => cu_arah((string)($s['wd'] ?? '')), 'jenis' => $jenis, 'teks' => $teks,
                'malam' => cu_malam((string)$s['local_datetime'])];
        }
    }
    if (!$slots) return null;
    usort($slots, static fn($a, $b) => $a['ts'] <=> $b['ts']);
    $cur = $slots[0];
    foreach ($slots as $s) { if (abs($s['ts'] - $now) < abs($cur['ts'] - $now)) $cur = $s; }
    $next = array_values(array_filter($slots, static fn($s) => $s['ts'] >= $cur['ts']));
    $lok = $j['lokasi'] ?? [];
    $nama = trim((string)($lok['desa'] ?? '')) ?: CUACA_NAMA;
    if (!empty($lok['kecamatan']) && stripos($nama, (string)$lok['kecamatan']) === false) $nama .= ', ' . $lok['kecamatan'];
    return ['sumber' => 'BMKG', 'lokasi' => $nama, 'now' => $cur, 'jam' => array_slice($next, 0, 9)];
}

/** Normalisasi respons Open-Meteo. */
function cu_parse_om(array $j, int $now): ?array {
    $h = $j['hourly'] ?? null; $c = $j['current'] ?? null;
    if (!is_array($h) || empty($h['time']) || !is_array($c)) return null;
    $slots = [];
    foreach ($h['time'] as $i => $tm) {
        $ts = strtotime((string)$tm);
        if (!$ts) continue;
        [$jenis, $teks] = cu_wmo((int)($h['weather_code'][$i] ?? 3));
        $slots[] = ['ts' => $ts, 'jam' => date('H.i', $ts), 't' => (int)round((float)($h['temperature_2m'][$i] ?? 0)),
            'hu' => (int)($h['relative_humidity_2m'][$i] ?? 0), 'ws' => round((float)($h['wind_speed_10m'][$i] ?? 0)),
            'wd' => cu_arah_derajat((float)($h['wind_direction_10m'][$i] ?? 0)), 'jenis' => $jenis, 'teks' => $teks, 'malam' => cu_malam((string)$tm)];
    }
    [$jn, $tk] = cu_wmo((int)($c['weather_code'] ?? 3));
    $cur = ['ts' => $now, 'jam' => date('H.i', $now), 't' => (int)round((float)($c['temperature_2m'] ?? 0)), 'hu' => (int)($c['relative_humidity_2m'] ?? 0),
        'ws' => round((float)($c['wind_speed_10m'] ?? 0)), 'wd' => cu_arah_derajat((float)($c['wind_direction_10m'] ?? 0)), 'jenis' => $jn, 'teks' => $tk,
        'malam' => cu_malam(date('Y-m-d H:i', $now))];
    // tampilkan tiap 3 jam, mulai dari jam berikutnya
    $next = array_values(array_filter($slots, static fn($s) => $s['ts'] > $now && (int)date('G', $s['ts']) % 3 === 0));
    return ['sumber' => 'Open-Meteo', 'lokasi' => CUACA_NAMA, 'now' => $cur, 'jam' => array_slice($next, 0, 8)];
}

function cu_ambil(): ?array {
    $now = time();
    $out = null;
    $b = cu_get('https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4=' . rawurlencode(CUACA_ADM4));
    if ($b) $out = cu_parse_bmkg($b, $now);
    if (!$out) {
        $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . CUACA_LAT . '&longitude=' . CUACA_LON
            . '&current=temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m,wind_direction_10m'
            . '&hourly=temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m,wind_direction_10m&timezone=Asia%2FJakarta&forecast_days=2';
        $o = cu_get($url);
        if ($o) $out = cu_parse_om($o, $now);
    }
    return $out;
}

if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    $dir = __DIR__ . '/portal/cache';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_dir($dir) || !is_writable($dir)) $dir = sys_get_temp_dir();
    $file = $dir . '/cuaca-' . md5(CUACA_ADM4 . CUACA_LAT) . '.json';

    $cache = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
    if (is_array($cache) && (time() - (int)filemtime($file)) < CUACA_TTL) {
        echo json_encode(['ok' => true] + $cache, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $data = cu_ambil();
    if ($data) {
        $data['diperbarui'] = date('c');
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
        echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
    } elseif (is_array($cache)) {
        echo json_encode(['ok' => true, 'basi' => true] + $cache, JSON_UNESCAPED_UNICODE); // data lama lebih baik daripada kosong
    } else {
        http_response_code(503);
        echo json_encode(['ok' => false]);
    }
}
