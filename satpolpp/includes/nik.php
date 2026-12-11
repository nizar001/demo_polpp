<?php
declare(strict_types=1);

/**
 * Verifikasi NIK KTP untuk pelapor pengaduan.
 *
 * Dua lapis:
 *  1. Pemeriksaan struktur NIK (selalu aktif, tanpa internet): 16 digit, kode provinsi,
 *     kode kabupaten/kecamatan, tanggal lahir yang masuk akal (perempuan = tanggal + 40),
 *     nomor urut, dan pola palsu (angka sama semua, berurutan, dst).
 *  2. Pencocokan ke layanan kependudukan (opsional, bila instansi punya akses resmi
 *     Dukcapil). Hanya lapis ini yang dapat memastikan NIK benar-benar terdaftar dan
 *     mengambil nama sesuai KTP. Atur di config.local.php -> 'nik_api'.
 */

const NIK_PROVINSI = [
    '11' => 'Aceh', '12' => 'Sumatera Utara', '13' => 'Sumatera Barat', '14' => 'Riau', '15' => 'Jambi', '16' => 'Sumatera Selatan',
    '17' => 'Bengkulu', '18' => 'Lampung', '19' => 'Kepulauan Bangka Belitung', '21' => 'Kepulauan Riau', '31' => 'DKI Jakarta',
    '32' => 'Jawa Barat', '33' => 'Jawa Tengah', '34' => 'DI Yogyakarta', '35' => 'Jawa Timur', '36' => 'Banten', '51' => 'Bali',
    '52' => 'Nusa Tenggara Barat', '53' => 'Nusa Tenggara Timur', '61' => 'Kalimantan Barat', '62' => 'Kalimantan Tengah',
    '63' => 'Kalimantan Selatan', '64' => 'Kalimantan Timur', '65' => 'Kalimantan Utara', '71' => 'Sulawesi Utara', '72' => 'Sulawesi Tengah',
    '73' => 'Sulawesi Selatan', '74' => 'Sulawesi Tenggara', '75' => 'Gorontalo', '76' => 'Sulawesi Barat', '81' => 'Maluku',
    '82' => 'Maluku Utara', '91' => 'Papua', '92' => 'Papua Barat Daya', '93' => 'Papua Selatan', '94' => 'Papua Tengah',
    '95' => 'Papua Pegunungan', '96' => 'Papua Barat',
];

/** Hanya angka, tanpa spasi/titik/strip. */
function nik_clean(string $s): string { return preg_replace('/\D+/', '', $s) ?? ''; }

/**
 * Periksa struktur NIK. Mengembalikan ['ok'=>bool, 'error'=>string, 'jk'=>, 'lahir'=>Y-m-d, 'provinsi'=>, 'kode_kab'=>].
 */
function nik_parse(string $raw): array {
    $nik = nik_clean($raw);
    $bad = fn(string $m) => ['ok' => false, 'error' => $m];
    if ($nik === '') return $bad('NIK belum diisi.');
    if (strlen($nik) !== 16) return $bad('NIK harus 16 digit angka (terisi ' . strlen($nik) . ' digit).');
    if (preg_match('/^(\d)\1{15}$/', $nik)) return $bad('NIK tidak valid.');
    if (str_contains('01234567890123456789', $nik) || str_contains('98765432109876543210', $nik)) return $bad('NIK tidak valid.');

    $prov = substr($nik, 0, 2);
    if (!isset(NIK_PROVINSI[$prov])) return $bad('Kode provinsi pada NIK tidak dikenal.');
    if (substr($nik, 2, 2) === '00') return $bad('Kode kabupaten/kota pada NIK tidak valid.');
    if (substr($nik, 4, 2) === '00') return $bad('Kode kecamatan pada NIK tidak valid.');
    if (substr($nik, 12, 4) === '0000') return $bad('Nomor urut pada NIK tidak valid.');

    $dd = (int)substr($nik, 6, 2); $mm = (int)substr($nik, 8, 2); $yy = (int)substr($nik, 10, 2);
    $jk = 'Laki-laki';
    if ($dd > 40) { $dd -= 40; $jk = 'Perempuan'; }
    if ($mm < 1 || $mm > 12 || $dd < 1 || $dd > 31) return $bad('Tanggal lahir pada NIK tidak valid.');

    // Dua digit tahun ambigu (abad 19/20/21). KTP baru terbit pada usia 17 tahun ke atas.
    $now = new DateTimeImmutable('today');
    $lahir = null;
    foreach ([2000 + $yy, 1900 + $yy] as $y) {
        if (!checkdate($mm, $dd, $y)) continue;
        $d = DateTimeImmutable::createFromFormat('!Y-n-j', "$y-$mm-$dd");
        if (!$d || $d > $now) continue;
        $umur = (int)$d->diff($now)->y;
        if ($umur >= 17 && $umur <= 115) { $lahir = $d; break; }
    }
    if (!$lahir) return $bad('Tanggal lahir pada NIK tidak sesuai untuk pemilik KTP (usia 17 tahun ke atas).');

    return ['ok' => true, 'error' => '', 'nik' => $nik, 'jk' => $jk, 'lahir' => $lahir->format('Y-m-d'),
        'provinsi' => NIK_PROVINSI[$prov], 'kode_kab' => substr($nik, 0, 4), 'kab' => substr($nik, 0, 4) === '3210' ? 'Kabupaten Majalengka' : null];
}

function nik_mask(string $nik): string {
    $nik = nik_clean($nik);
    return strlen($nik) === 16 ? substr($nik, 0, 4) . str_repeat('•', 10) . substr($nik, -2) : '';
}

/** Kunci rahasia aplikasi (dibuat otomatis sekali). Dipakai untuk menyamarkan NIK tersimpan. */
function app_key(): string {
    $k = setting('app_key');
    if (strlen($k) < 32) {
        $k = bin2hex(random_bytes(32));
        set_setting('app_key', $k);
        settings(true);
    }
    return $k;
}
/** Sidik NIK satu arah: NIK lengkap tidak disimpan, tetapi laporan dari NIK yang sama tetap dapat dikenali. */
function nik_hash(string $nik): string { return hash_hmac('sha256', nik_clean($nik), app_key()); }

/** Apakah pencocokan ke layanan kependudukan diaktifkan? */
function nik_api_config(): ?array {
    $c = CFG['nik_api'] ?? null;
    return (is_array($c) && !empty($c['url'])) ? $c : null;
}

/**
 * Cocokkan NIK ke layanan kependudukan resmi.
 * Kontrak sederhana: POST JSON {"nik":"..."} -> {"valid":true,"nama":"NAMA SESUAI KTP"}.
 * Mengembalikan ['valid'=>bool,'nama'=>?string] atau melempar RuntimeException bila layanan tak dapat dihubungi.
 */
function nik_api_lookup(string $nik): array {
    $c = nik_api_config();
    if (!$c) throw new RuntimeException('Layanan verifikasi belum dikonfigurasi.');
    $hdr = "Content-Type: application/json\r\nAccept: application/json\r\n";
    if (!empty($c['key'])) $hdr .= ($c['header'] ?? 'Authorization') . ': ' . ($c['prefix'] ?? 'Bearer ') . $c['key'] . "\r\n";
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => $hdr, 'content' => json_encode(['nik' => $nik]),
        'timeout' => (float)($c['timeout'] ?? 8), 'ignore_errors' => true]]);
    $res = @file_get_contents((string)$c['url'], false, $ctx);
    if ($res === false) throw new RuntimeException('Layanan verifikasi kependudukan sedang tidak dapat dihubungi. Coba lagi beberapa saat.');
    $j = json_decode($res, true);
    if (!is_array($j) || !array_key_exists('valid', $j)) throw new RuntimeException('Jawaban layanan verifikasi tidak dikenali.');
    $nama = trim((string)($j['nama'] ?? ''));
    $alamat = trim((string)($j['alamat'] ?? ''));
    return ['valid' => (bool)$j['valid'], 'nama' => $nama !== '' ? mb_convert_case($nama, MB_CASE_TITLE, 'UTF-8') : null,
        'alamat' => $alamat !== '' ? mb_substr($alamat, 0, 200) : null, 'tempat_lahir' => trim((string)($j['tempat_lahir'] ?? '')) ?: null];
}

/** Batasi percobaan NIK salah per alamat IP: 8 kali / 15 menit. */
function nik_throttled(): bool {
    return (int)val("SELECT COUNT(*) FROM log_aktivitas WHERE aksi='NIK ditolak' AND ip=? AND created_at>?", [client_ip(), date('Y-m-d H:i:s', time() - 900)]) >= 8;
}

/**
 * Verifikasi NIK. Mengembalikan [true, data] atau [false, pesan].
 * data: nik, hash, mask, nama, jk, lahir, provinsi, kab, alamat, tempat_lahir, via ('format'|'dukcapil'), needs_name.
 * Bila layanan kependudukan aktif: nama/alamat/tempat lahir diambil dari sana. Bila tidak: hanya data yang
 * terkandung dalam NIK (wilayah, tanggal lahir, jenis kelamin); nama & alamat diisi pengguna.
 */
function nik_verify(string $rawNik): array {
    if (nik_throttled()) return [false, 'Terlalu banyak percobaan NIK yang tidak valid. Coba lagi dalam 15 menit.'];
    $r = nik_parse($rawNik);
    if (!$r['ok']) { log_act('NIK ditolak', 'format'); return [false, $r['error']]; }
    $nik = $r['nik'];
    $d = ['nik' => $nik, 'hash' => nik_hash($nik), 'mask' => nik_mask($nik), 'nama' => '', 'jk' => $r['jk'], 'lahir' => $r['lahir'],
          'provinsi' => $r['provinsi'], 'kab' => $r['kab'], 'alamat' => '', 'tempat_lahir' => '', 'via' => 'format', 'needs_name' => true];
    if (nik_api_config()) {
        try { $a = nik_api_lookup($nik); }
        catch (RuntimeException $e) { return [false, $e->getMessage()]; }
        if (!$a['valid']) { log_act('NIK ditolak', 'tidak terdaftar'); return [false, 'NIK tidak ditemukan pada data kependudukan. Periksa kembali nomor pada KTP Anda.']; }
        $d['nama'] = (string)$a['nama']; $d['alamat'] = (string)$a['alamat']; $d['tempat_lahir'] = (string)$a['tempat_lahir']; $d['via'] = 'dukcapil'; $d['needs_name'] = $d['nama'] === '';
    }
    return [true, $d];
}
