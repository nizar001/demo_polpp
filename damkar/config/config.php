<?php
/**
 * KONFIGURASI APLIKASI - DAMKAR MAJALENGKA
 * Sesuaikan dengan server Anda (XAMPP / Laragon / hosting).
 */
define('DB_DRIVER', getenv('DAMKAR_DB_DRIVER') ?: 'mysql');   // 'mysql' (default)
define('DB_HOST', getenv('DAMKAR_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DAMKAR_DB_NAME') ?: 'damkar_majalengka');
define('DB_USER', getenv('DAMKAR_DB_USER') ?: 'root');
define('DB_PASS', getenv('DAMKAR_DB_PASS') ?: '');
define('DB_SQLITE_FILE', getenv('DAMKAR_DB_FILE') ?: ''); // hanya untuk uji coba lokal

// Kosongkan agar terdeteksi otomatis. Isi jika situs ada di subfolder khusus, contoh: '/damkar'
define('BASE_URL_OVERRIDE', '');

define('APP_TZ', 'Asia/Jakarta');
define('MAX_UPLOAD_MB', 8);
define('APP_DEBUG', false);

// Login WAJIB (situs gabungan bersifat publik). Ubah ke true hanya untuk uji lokal.
if (!defined('AUTO_LOGIN')) define('AUTO_LOGIN', false);

// Verifikasi NIK ke layanan kependudukan resmi (opsional, butuh akses Dukcapil). Tanpa ini, sistem hanya memeriksa format NIK.
// define('NIK_API', ['url' => 'https://alamat-layanan/verifikasi-nik', 'key' => 'KUNCI_API']);
