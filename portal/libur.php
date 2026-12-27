<?php
declare(strict_types=1);
/**
 * Hari libur nasional, cuti bersama, dan hari peringatan untuk kalender agenda.
 *
 * Sumber tanggal bergerak (agama/imlek): SKB 3 Menteri
 *  - 2026: Kepmenag 1497/2025, Kepmenaker 2/2025, KepmenPANRB 5/2025
 *  - 2027: Kepmenag 1205/2026, Kepmenaker 3/2026, KepmenPANRB 2/2026
 * Tahun lain hanya memuat tanggal tetap (1 Jan, 1 Mei, 1 Jun, 17 Agu, 25 Des) dan hari peringatan.
 * Saat SKB tahun berikutnya terbit, tambahkan satu blok tahun di LIBUR_BERGERAK di bawah.
 *
 * Jenis: 'libur' (tanggal merah), 'cuti' (cuti bersama), 'ingat' (hari peringatan, bukan libur).
 */

/** Tanggal tetap yang libur setiap tahun. */
const LIBUR_TETAP = [
    '01-01' => 'Tahun Baru Masehi',
    '05-01' => 'Hari Buruh Internasional',
    '06-01' => 'Hari Lahir Pancasila',
    '08-17' => 'Hari Kemerdekaan RI',
    '12-25' => 'Hari Raya Natal',
];

/** Libur dan cuti bersama yang tanggalnya bergerak, per tahun (sesuai SKB). */
const LIBUR_BERGERAK = [
    2026 => [
        'libur' => [
            '2026-01-16' => 'Isra Mikraj Nabi Muhammad SAW',
            '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '2026-03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
            '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-22' => 'Hari Raya Idul Fitri 1447 H',
            '2026-04-03' => 'Wafat Yesus Kristus',
            '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-27' => 'Hari Raya Idul Adha 1447 H',
            '2026-05-31' => 'Hari Raya Waisak 2570 BE',
            '2026-06-16' => 'Tahun Baru Islam 1448 H',
            '2026-08-25' => 'Maulid Nabi Muhammad SAW',
        ],
        'cuti' => [
            '2026-02-16' => 'Cuti Bersama Tahun Baru Imlek',
            '2026-03-18' => 'Cuti Bersama Hari Suci Nyepi',
            '2026-03-20' => 'Cuti Bersama Idul Fitri',
            '2026-03-23' => 'Cuti Bersama Idul Fitri',
            '2026-03-24' => 'Cuti Bersama Idul Fitri',
            '2026-05-15' => 'Cuti Bersama Kenaikan Yesus Kristus',
            '2026-05-28' => 'Cuti Bersama Idul Adha',
            '2026-12-24' => 'Cuti Bersama Natal',
        ],
    ],
    2027 => [
        'libur' => [
            '2027-01-05' => 'Isra Mikraj Nabi Muhammad SAW',
            '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
            '2027-03-08' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
            '2027-03-10' => 'Hari Raya Idul Fitri 1448 H',
            '2027-03-11' => 'Hari Raya Idul Fitri 1448 H',
            '2027-03-26' => 'Wafat Yesus Kristus',
            '2027-03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2027-05-06' => 'Kenaikan Yesus Kristus',
            '2027-05-17' => 'Hari Raya Idul Adha 1448 H',
            '2027-05-20' => 'Hari Raya Waisak 2571 BE',
            '2027-06-06' => 'Tahun Baru Islam 1449 H',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-12-26' => 'Isra Mikraj Nabi Muhammad SAW',
        ],
        'cuti' => [
            '2027-02-05' => 'Cuti Bersama Tahun Baru Imlek',
            '2027-03-09' => 'Cuti Bersama Idul Fitri',
            '2027-03-12' => 'Cuti Bersama Idul Fitri',
            '2027-03-15' => 'Cuti Bersama Idul Fitri',
            '2027-03-25' => 'Cuti Bersama Wafat Yesus Kristus',
            '2027-05-18' => 'Cuti Bersama Idul Adha',
            '2027-05-19' => 'Cuti Bersama Waisak',
            '2027-12-24' => 'Cuti Bersama Natal',
        ],
    ],
];

/** Hari peringatan tetap (bukan libur), berlaku tiap tahun. */
function libur_peringatan_tetap(): array {
    return [
        '02-09' => 'Hari Pers Nasional',
        '03-01' => 'HUT Pemadam Kebakaran dan Penyelamatan (Damkarmat)',
        '03-03' => 'HUT Satpol PP dan Satlinmas',
        '03-08' => 'Hari Perempuan Internasional',
        '03-22' => 'Hari Air Sedunia',
        '04-21' => 'Hari Kartini',
        '04-22' => 'Hari Bumi',
        '04-26' => 'Hari Kesiapsiagaan Bencana',
        '05-02' => 'Hari Pendidikan Nasional',
        '05-04' => 'Hari Pemadam Kebakaran Internasional',
        '05-20' => 'Hari Kebangkitan Nasional',
        '07-01' => 'Hari Bhayangkara',
        '07-23' => 'Hari Anak Nasional',
        '09-08' => 'Hari Pamong Praja',
        '09-17' => 'Hari Perhubungan Nasional',
        '10-01' => 'Hari Kesaktian Pancasila',
        '10-02' => 'Hari Batik Nasional',
        '10-22' => 'Hari Santri',
        '10-28' => 'Hari Sumpah Pemuda',
        '11-10' => 'Hari Pahlawan',
        '11-12' => 'Hari Kesehatan Nasional',
        '11-25' => 'Hari Guru Nasional',
        '12-01' => 'Hari AIDS Sedunia',
        '12-09' => 'Hari Anti Korupsi Sedunia',
        '12-19' => 'Hari Bela Negara',
        '12-22' => 'Hari Ibu',
    ];
}

/**
 * Daftar libur/peringatan untuk satu bulan.
 * @return array<int,array{t:string,n:string,k:string}> urut tanggal; k = libur|cuti|ingat
 */
function libur_bulan(string $ym): array {
    if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $ym, $m)) return [];
    $th = (int)$m[1]; $bl = $m[2];
    $out = [];
    foreach (LIBUR_TETAP as $md => $nama) {
        if (str_starts_with($md, $bl . '-')) $out[] = ['t' => $th . '-' . $md, 'n' => $nama, 'k' => 'libur'];
    }
    foreach (LIBUR_BERGERAK[$th] ?? [] as $jenis => $daftar) {
        foreach ($daftar as $tgl => $nama) {
            if (str_starts_with($tgl, $ym . '-')) $out[] = ['t' => $tgl, 'n' => $nama, 'k' => $jenis];
        }
    }
    foreach (libur_peringatan_tetap() as $md => $nama) {
        if (str_starts_with($md, $bl . '-')) $out[] = ['t' => $th . '-' . $md, 'n' => $nama, 'k' => 'ingat'];
    }
    // Hari Jadi Majalengka: 7 Juni sampai 2025, mulai 2026 diperingati tiap 11 Februari.
    $hj = $th >= 2026 ? '02-11' : '06-07';
    if (str_starts_with($hj, $bl . '-')) {
        $out[] = ['t' => $th . '-' . $hj, 'n' => 'Hari Jadi Kabupaten Majalengka', 'k' => 'ingat'];
    }
    usort($out, static fn(array $a, array $b): int => [$a['t'], ['libur' => 0, 'cuti' => 1, 'ingat' => 2][$a['k']]] <=> [$b['t'], ['libur' => 0, 'cuti' => 1, 'ingat' => 2][$b['k']]]);
    return $out;
}

/** Libur/peringatan per tanggal untuk bulan itu: ['2026-08-17' => [[n,k],...]]. */
function libur_per_hari(string $ym): array {
    $o = [];
    foreach (libur_bulan($ym) as $r) $o[$r['t']][] = ['n' => $r['n'], 'k' => $r['k']];
    return $o;
}

/** Kelas tampilan sel tanggal: 'libur' > 'cuti' > 'ingat' > ''. */
function libur_kelas(array $daftar): string {
    $k = array_column($daftar, 'k');
    return in_array('libur', $k, true) ? 'hol-libur' : (in_array('cuti', $k, true) ? 'hol-cuti' : ($k ? 'hol-ingat' : ''));
}
