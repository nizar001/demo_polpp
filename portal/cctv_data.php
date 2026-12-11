<?php
declare(strict_types=1);
/**
 * Daftar titik CCTV ATCS Kabupaten Majalengka.
 * ISI DARI DISHUB: koordinat pasti + alamat stream tiap kamera.
 *  - 'stream' : alamat siaran. Kosong = kamera tampil "Belum terhubung".
 *  - 'tipe'   : 'hls' (.m3u8), 'iframe' (halaman embed), atau 'gambar' (snapshot JPG/MJPEG).
 * Titik di bawah ini CONTOH: koordinat perkiraan dan belum punya stream.
 */
return [
  ['id' => 'alun-alun',  'nama' => 'Alun-alun Majalengka',      'kec' => 'Majalengka', 'lat' => -6.8366, 'lng' => 108.2276, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'cigasong',   'nama' => 'Simpang Cigasong',          'kec' => 'Cigasong',   'lat' => -6.8262, 'lng' => 108.2401, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'kadipaten',  'nama' => 'Simpang Kadipaten',         'kec' => 'Kadipaten',  'lat' => -6.7652, 'lng' => 108.1705, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'jatiwangi',  'nama' => 'Pasar Jatiwangi',           'kec' => 'Jatiwangi',  'lat' => -6.7350, 'lng' => 108.2660, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'kertajati',  'nama' => 'Akses Bandara Kertajati',   'kec' => 'Kertajati',  'lat' => -6.6540, 'lng' => 108.1640, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'rajagaluh',  'nama' => 'Simpang Rajagaluh',         'kec' => 'Rajagaluh',  'lat' => -6.8105, 'lng' => 108.3430, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'talaga',     'nama' => 'Simpang Talaga',            'kec' => 'Talaga',     'lat' => -6.9865, 'lng' => 108.3135, 'tipe' => 'hls', 'stream' => ''],
  ['id' => 'cikijing',   'nama' => 'Simpang Cikijing',          'kec' => 'Cikijing',   'lat' => -6.9600, 'lng' => 108.3640, 'tipe' => 'hls', 'stream' => ''],
];
