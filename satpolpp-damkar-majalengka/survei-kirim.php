<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/features.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Metode tidak diizinkan.'); }
$jenis = p_in('jenis');
$target = $jenis === 'pelayanan' ? 'survei.php?jenis=pelayanan' : 'survei.php?jenis=website';
$fail = static function (string $message) use ($target): never {
    $_SESSION['portal_survey_flash'] = ['type' => 'error', 'message' => $message];
    header('Location: ' . purl($target)); exit;
};
if (!p_csrf_ok()) $fail('Sesi formulir telah berakhir. Silakan coba kembali.');
if (p_in('website_url') !== '') $fail('Formulir tidak dapat diproses.');
if (!in_array($jenis, ['website', 'pelayanan'], true)) $fail('Jenis survei tidak dikenali.');
if (p_in('anon') !== '1') $fail('Centang persetujuan anonim sebelum mengirim penilaian.');
if (!p_rate_ok('portal_survey_' . $jenis, 3)) $fail('Anda sudah mengirim beberapa penilaian. Silakan coba lagi nanti.');
$pdo = portal_features_pdo();
if (!$pdo) $fail('Penyimpanan survei belum tersedia. Hubungi administrator.');

$rating = static function (string $name): int {
    $n = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT);
    return ($n !== false && $n >= 1 && $n <= 5) ? $n : 0;
};
$saran = mb_substr(p_in('saran'), 0, 1200);
try {
    if ($jenis === 'website') {
        $values = [$rating('kemudahan'), $rating('informasi'), $rating('aksesibilitas'), $rating('kecepatan'), $rating('kepuasan')];
        if (in_array(0, $values, true)) $fail('Lengkapi semua penilaian wajib sebelum mengirim.');
        $st = $pdo->prepare('INSERT INTO portal_survei_website (kemudahan,informasi,aksesibilitas,kecepatan,kepuasan,saran,created_at) VALUES (?,?,?,?,?,?,?)');
        $st->execute([...$values, $saran, date('Y-m-d H:i:s')]);
    } else {
        $service = p_in('jenis_layanan');
        $allowed = ['Ketertiban umum / Satpol PP','Kebakaran / Damkar','Penyelamatan / evakuasi / Damkar','Perlindungan masyarakat / Aslinmas','Informasi publik','Lainnya'];
        $values = [$rating('respons'), $rating('keramahan'), $rating('kejelasan'), $rating('kepuasan')];
        if (!in_array($service, $allowed, true) || in_array(0, $values, true)) $fail('Lengkapi jenis layanan dan semua penilaian wajib.');
        $st = $pdo->prepare('INSERT INTO portal_survei_pelayanan (jenis_layanan,respons,keramahan,kejelasan,kepuasan,saran,created_at) VALUES (?,?,?,?,?,?,?)');
        $st->execute([$service, ...$values, $saran, date('Y-m-d H:i:s')]);
    }
    p_rate_hit('portal_survey_' . $jenis);
    $_SESSION['portal_survey_flash'] = ['type' => 'success', 'message' => 'Terima kasih. Penilaian Anda berhasil dikirim secara anonim.'];
    header('Location: ' . purl($target)); exit;
} catch (Throwable $e) {
    $fail('Penilaian belum berhasil disimpan. Silakan coba kembali nanti.');
}
