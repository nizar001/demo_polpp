<?php
declare(strict_types=1);

function schema_sql(string $driver): array {
    $ai   = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $tail = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
        "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(80) PRIMARY KEY, v LONGTEXT)$tail",
        "CREATE TABLE IF NOT EXISTS users (id $ai, nama VARCHAR(120) NOT NULL, username VARCHAR(60) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'staf', jabatan VARCHAR(120), telp VARCHAR(30), foto VARCHAR(255), aktif TINYINT NOT NULL DEFAULT 1, gagal INT NOT NULL DEFAULT 0, terkunci_sampai INT NOT NULL DEFAULT 0, last_login DATETIME, created_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS surat_masuk (id $ai, no_urut INT, tahun INT, no_agenda VARCHAR(40), no_surat VARCHAR(120), tgl_surat DATE, tgl_terima DATE, pengirim VARCHAR(200), jenis VARCHAR(80) NOT NULL DEFAULT 'Lainnya', tujuan VARCHAR(200), perihal VARCHAR(300), sifat VARCHAR(20) DEFAULT 'Biasa', klasifikasi VARCHAR(10), lampiran VARCHAR(100), ringkasan TEXT, file VARCHAR(255), file_nama VARCHAR(255), status VARCHAR(20) DEFAULT 'Baru', created_by INT, created_at DATETIME, updated_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS surat_keluar (id $ai, no_urut INT, tahun INT, no_surat VARCHAR(120), tgl_surat DATE, tujuan VARCHAR(250), perihal VARCHAR(300), jenis VARCHAR(80) NOT NULL DEFAULT 'Umum', penandatangan VARCHAR(150), jabatan_ttd VARCHAR(200), pangkat_ttd VARCHAR(120), nip_ttd VARCHAR(40), sifat VARCHAR(20) DEFAULT 'Biasa', klasifikasi VARCHAR(10), lampiran VARCHAR(100), isi_html LONGTEXT, file VARCHAR(255), file_nama VARCHAR(255), status VARCHAR(20) DEFAULT 'Draft', token VARCHAR(40) UNIQUE, wa_tujuan VARCHAR(30), created_by INT, created_at DATETIME, updated_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS disposisi (id $ai, surat_id INT NOT NULL, dari INT, kepada INT NOT NULL, instruksi TEXT, catatan TEXT, batas DATE, prioritas VARCHAR(20) DEFAULT 'Biasa', status VARCHAR(20) DEFAULT 'Baru', laporan TEXT, selesai_at DATETIME, created_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS template_surat (id $ai, nama VARCHAR(150) NOT NULL, kategori VARCHAR(60), isi_html LONGTEXT, created_by INT, created_at DATETIME, updated_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS logos (id $ai, nama VARCHAR(100), file VARCHAR(255), created_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS personel (id $ai, nip VARCHAR(30), nama VARCHAR(120) NOT NULL, jk VARCHAR(12), tempat_lahir VARCHAR(80), tgl_lahir DATE, pangkat VARCHAR(80), jabatan VARCHAR(120), bidang VARCHAR(120), status VARCHAR(30) DEFAULT 'PNS', pendidikan VARCHAR(80), telp VARCHAR(30), alamat TEXT, foto VARCHAR(255), tampil TINYINT NOT NULL DEFAULT 0, aktif TINYINT NOT NULL DEFAULT 1, urutan INT NOT NULL DEFAULT 0, created_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS pengaduan (id $ai, kode VARCHAR(30) UNIQUE, nama VARCHAR(120), telp VARCHAR(30), email VARCHAR(120), kategori VARCHAR(80), lokasi VARCHAR(250), uraian TEXT, foto VARCHAR(255), status VARCHAR(30) DEFAULT 'Baru', tanggapan TEXT, ip VARCHAR(45), created_at DATETIME, updated_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS berita (id $ai, judul VARCHAR(250) NOT NULL, slug VARCHAR(190) UNIQUE, ringkasan VARCHAR(400), isi LONGTEXT, gambar VARCHAR(255), publish TINYINT NOT NULL DEFAULT 1, tanggal DATE, penulis INT, created_at DATETIME)$tail",
        "CREATE TABLE IF NOT EXISTS log_aktivitas (id $ai, user_id INT, nama VARCHAR(120), aksi VARCHAR(60), detail TEXT, ip VARCHAR(45), created_at DATETIME)$tail",
    ];
}

function default_settings(): array {
    return [
        'pemda' => 'PEMERINTAH KABUPATEN MAJALENGKA', 'instansi_nama' => 'SATUAN POLISI PAMONG PRAJA', 'singkatan' => 'Satpol PP',
        'motto' => 'Praja Wibawa', 'kota' => 'Majalengka', 'alamat' => 'Majalengka, Jawa Barat', 'telp' => '', 'email' => '', 'website' => '', 'wa' => '',
        'jam_layanan' => 'Senin – Jumat, 08.00 – 16.00 WIB', 'kop_alamat' => 'Majalengka, Jawa Barat', 'kop_kontak' => '', 'maps_query' => 'Kantor Satpol PP Kabupaten Majalengka',
        'kode_instansi' => 'Satpol PP', 'format_nomor' => '{klas}/{no}/{kode}/{tahun}',
        'pejabat_jabatan' => 'Kepala Satuan Polisi Pamong Praja Kabupaten Majalengka', 'pejabat_nama' => 'NAMA KEPALA SATPOL PP',
        'pejabat_pangkat' => 'Pangkat / Golongan', 'pejabat_nip' => 'NIP. 000000000000000000',
        'visi' => 'Terwujudnya Kabupaten Majalengka yang tertib, tenteram, dan berwibawa melalui Satpol PP yang profesional dan humanis.',
        'misi' => "Meningkatkan penegakan Peraturan Daerah dan Peraturan Bupati secara tegas, adil, dan humanis.\nMenyelenggarakan ketertiban umum dan ketenteraman masyarakat.\nMeningkatkan pelindungan masyarakat serta kesiapsiagaan dalam menghadapi gangguan ketertiban.\nMeningkatkan profesionalisme, disiplin, dan integritas aparatur Satpol PP.\nMewujudkan pelayanan publik yang cepat, transparan, dan akuntabel.",
        'tupoksi' => "Menegakkan Peraturan Daerah dan Peraturan Kepala Daerah.\nMenyelenggarakan ketertiban umum dan ketenteraman masyarakat.\nMenyelenggarakan pelindungan masyarakat.",
        'sejarah' => "Hari jadi Satpol PP diperingati setiap tanggal 3 Maret, merujuk pada pembentukan Kesatuan Polisi Pamong Praja pada 3 Maret 1950 (angka 1950 pada lambang). Sejak itu Satpol PP berkembang menjadi perangkat daerah yang bertugas menegakkan peraturan daerah, menjaga ketertiban umum dan ketenteraman, serta melindungi masyarakat.\n\nSilakan lengkapi bagian ini dengan sejarah Satpol PP Kabupaten Majalengka melalui menu Profil Instansi.",
        'instagram' => '', 'facebook' => '', 'youtube' => '', 'tpl_ver' => '2',
    ];
}

/** Susunan surat dinas resmi (tata naskah dinas pemerintah daerah): kop, kepala surat, isi, tanda tangan, tembusan. */
function letter_templates(array $s): array {
    $kop  = kop_html($s);
    $ttd  = ttd_html($s);
    $kota = e($s['kota'] ?? 'Majalengka');
    $td   = 'style="vertical-align:top;padding:1px 4px"';

    // Kepala surat: Nomor/Sifat/Lampiran/Hal di kiri, tanggal + alamat tujuan di kanan
    $head = '<table style="width:100%;border-collapse:collapse;margin:0 0 6px"><tbody>'
        . '<tr><td style="width:74px;vertical-align:top;padding:1px 0">Nomor</td><td style="width:14px;vertical-align:top">:</td><td style="width:45%;vertical-align:top"><span data-bind="nomor">{{nomor}}</span></td><td ' . $td . '>' . $kota . ', <span data-bind="tanggal">{{tanggal}}</span></td></tr>'
        . '<tr><td style="vertical-align:top;padding:1px 0">Sifat</td><td style="vertical-align:top">:</td><td style="vertical-align:top"><span data-bind="sifat">{{sifat}}</span></td><td ' . $td . '>&nbsp;</td></tr>'
        . '<tr><td style="vertical-align:top;padding:1px 0">Lampiran</td><td style="vertical-align:top">:</td><td style="vertical-align:top"><span data-bind="lampiran">{{lampiran}}</span></td><td ' . $td . '>Kepada</td></tr>'
        . '<tr><td style="vertical-align:top;padding:1px 0">Hal</td><td style="vertical-align:top">:</td><td style="vertical-align:top"><b><span data-bind="perihal">{{perihal}}</span></b></td><td ' . $td . '>Yth. <span data-bind="tujuan">{{tujuan}}</span></td></tr>'
        . '<tr><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td ' . $td . '>di</td></tr>'
        . '<tr><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td style="vertical-align:top;padding:1px 4px 1px 28px">Tempat</td></tr>'
        . '</tbody></table>';
    $p  = fn(string $t) => '<p style="text-align:justify;text-indent:36px;margin:8px 0 0;line-height:1.5">' . $t . '</p>';
    $pl = fn(string $t) => '<p style="text-align:justify;margin:8px 0 0;line-height:1.5">' . $t . '</p>';
    $kv = fn(array $r, int $w = 112) => '<table style="margin:6px 0 6px 36px;border-collapse:collapse"><tbody>' . implode('', array_map(
        fn($k, $v) => '<tr><td style="width:' . $w . 'px;vertical-align:top;padding:1px 0">' . $k . '</td><td style="width:14px;vertical-align:top">:</td><td style="vertical-align:top">' . $v . '</td></tr>', array_keys($r), $r)) . '</tbody></table>';
    $tembusan = '<p style="margin:18px 0 0;font-size:11pt;line-height:1.35"><u>Tembusan</u>:<br>1. Bupati Majalengka (sebagai laporan);<br>2. Sekretaris Daerah Kabupaten Majalengka;<br>3. Arsip.</p>';
    $dengan = $pl('Dengan hormat,');

    return [
        ['Surat Dinas Umum', 'Umum',
            $kop . $head . $dengan . $p('Isi surat diketik di sini. Jelaskan maksud surat secara singkat, jelas, dan sopan pada paragraf pembuka.')
            . $p('Paragraf isi: uraikan dasar, keterangan, atau permintaan yang disampaikan.')
            . $p('Demikian surat ini disampaikan, atas perhatian dan kerja sama Saudara diucapkan terima kasih.') . $ttd . $tembusan],
        ['Surat Undangan', 'Undangan',
            $kop . $head . $dengan . $p('Sehubungan dengan {{acara}}, kami mengundang Bapak/Ibu/Saudara untuk hadir pada:')
            . $kv(['Hari/Tanggal' => '{{hari_tanggal}}', 'Waktu' => '{{waktu}} WIB s.d. selesai', 'Tempat' => '{{tempat}}', 'Acara' => '{{acara}}', 'Pakaian' => '{{pakaian}}'])
            . $p('Mengingat pentingnya acara tersebut, kami mohon kehadiran Bapak/Ibu/Saudara tepat waktu.')
            . $p('Demikian undangan ini kami sampaikan. Atas perhatian dan kehadirannya diucapkan terima kasih.') . $ttd . $tembusan],
        ['Surat Perintah Tugas', 'Tugas',
            $kop . '<div style="text-align:center;margin:0 0 10px;line-height:1.35"><b><u style="font-size:13pt">SURAT PERINTAH TUGAS</u></b><br>Nomor: <span data-bind="nomor">{{nomor}}</span></div>'
            . '<table style="width:100%;border-collapse:collapse;margin:6px 0"><tbody><tr><td style="width:96px;vertical-align:top;padding:1px 0">Dasar</td><td style="width:14px;vertical-align:top">:</td><td style="vertical-align:top;text-align:justify">{{dasar}}</td></tr></tbody></table>'
            . '<p style="text-align:center;margin:12px 0 6px"><b>MEMERINTAHKAN</b></p>'
            . '<table style="width:100%;border-collapse:collapse"><tbody><tr><td style="width:96px;vertical-align:top;padding:1px 0">Kepada</td><td style="width:14px;vertical-align:top">:</td><td style="vertical-align:top">&nbsp;</td></tr></tbody></table>'
            . $kv(['Nama' => '{{nama}}', 'NIP' => '{{nip}}', 'Pangkat/Gol.' => '{{pangkat}}', 'Jabatan' => '{{jabatan}}'], 96)
            . '<table style="width:100%;border-collapse:collapse;margin-top:6px"><tbody><tr><td style="width:96px;vertical-align:top;padding:1px 0">Untuk</td><td style="width:14px;vertical-align:top">:</td><td style="vertical-align:top;text-align:justify">1. Melaksanakan tugas {{keperluan}} pada hari/tanggal {{hari_tanggal}} bertempat di {{tempat}}.<br>2. Melaporkan hasil pelaksanaan tugas kepada pimpinan secara tertulis.<br>3. Melaksanakan perintah ini dengan penuh tanggung jawab.</td></tr></tbody></table>'
            . $pl('Demikian Surat Perintah Tugas ini dibuat untuk dilaksanakan sebagaimana mestinya.')
            . '<div style="margin-top:22px;margin-left:50%;text-align:left">Dikeluarkan di ' . $kota . '<br>pada tanggal <span data-bind="tanggal">{{tanggal}}</span></div>' . $ttd],
        ['Surat Teguran / Peringatan Penertiban', 'Peringatan',
            $kop . $head . $dengan
            . $p('Berdasarkan hasil pemantauan dan/atau laporan masyarakat, diketahui bahwa {{pelanggaran}} yang berlokasi di {{lokasi}} tidak sesuai dengan ketentuan {{dasar_hukum}}.')
            . $p('Sehubungan dengan hal tersebut, kami memberikan peringatan dan meminta Saudara untuk segera menyesuaikan dan/atau menghentikan kegiatan dimaksud paling lambat {{batas_waktu}} terhitung sejak surat ini diterima.')
            . $p('Apabila peringatan ini tidak diindahkan, akan dilakukan penertiban sesuai ketentuan peraturan perundang-undangan yang berlaku.')
            . $p('Demikian untuk dipahami dan dilaksanakan.') . $ttd . $tembusan],
    ];
}

function seed_templates(array $s): void {
    foreach (letter_templates($s) as [$nama, $kat, $html]) {
        insert('template_surat', ['nama' => $nama, 'kategori' => $kat, 'isi_html' => $html, 'created_at' => now(), 'updated_at' => now()]);
    }
}

/** Mengisi data awal. Mengembalikan daftar akun contoh (jika demo) beserta kata sandinya. */
function seed_all(PDO $pdo, array $admin, bool $demo): array {
    $GLOBALS['__pdo_override'] = $pdo;
    $s = default_settings();
    foreach ($s as $k => $v) q('INSERT INTO settings(k,v) VALUES(?,?)', [$k, $v]);

    $adminId = insert('users', [
        'nama' => $admin['nama'], 'username' => $admin['username'], 'password' => password_hash($admin['password'], PASSWORD_DEFAULT),
        'role' => 'admin', 'jabatan' => 'Administrator Sistem', 'aktif' => 1, 'created_at' => now(),
    ]);
    insert('logos', ['nama' => 'Logo Satpol PP', 'file' => 'assets/img/logo.png', 'created_at' => now()]);
    seed_templates($s);
    $accounts = [];
    if (!$demo) return $accounts;

    $mk = function (string $nama, string $user, string $role, string $jab) use (&$accounts): int {
        $pw = substr(bin2hex(random_bytes(6)), 0, 10);
        $accounts[] = ['nama' => $nama, 'username' => $user, 'role' => $role, 'password' => $pw];
        return insert('users', ['nama' => $nama, 'username' => $user, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => $role, 'jabatan' => $jab, 'aktif' => 1, 'created_at' => now()]);
    };
    $op   = $mk('Operator Contoh', 'operator', 'operator', 'Pengelola Surat');
    $pim  = $mk('Pimpinan Contoh', 'pimpinan', 'pimpinan', 'Kepala Satuan');
    $staf = $mk('Staf Contoh', 'staf', 'staf', 'Staf Bidang Penegakan Perda');

    // Surat masuk contoh
    $asal = ['Sekretariat Daerah Kab. Majalengka', 'Dinas Perhubungan', 'Polres Majalengka', 'Camat Majalengka', 'Dinas Lingkungan Hidup', 'Kodim 0617/Majalengka', 'Satpol PP Provinsi Jawa Barat', 'Inspektorat Daerah'];
    $hal  = ['Undangan rapat koordinasi ketertiban umum', 'Permohonan personel pengamanan kegiatan', 'Laporan hasil penertiban PKL', 'Permintaan data pelanggaran Perda', 'Pemberitahuan pelaksanaan apel gabungan', 'Koordinasi penanganan bangunan tanpa izin', 'Undangan sosialisasi peraturan daerah', 'Permohonan rekomendasi kegiatan masyarakat'];
    $stat = ['Selesai', 'Selesai', 'Didisposisikan', 'Didisposisikan', 'Baru', 'Baru', 'Selesai', 'Baru'];
    $sif  = ['Biasa', 'Penting', 'Segera', 'Biasa', 'Biasa', 'Penting', 'Biasa', 'Segera'];
    $klk  = array_map('strval', array_keys(KLASIFIKASI));
    $ids  = [];
    foreach ($asal as $i => $a) {
        $t = date('Y-m-d', strtotime('-' . ($i * 19 + 2) . ' days'));
        $tahun = (int)date('Y', strtotime($t));
        $urut = next_urut('surat_masuk', $tahun);
        $ids[] = insert('surat_masuk', [
            'no_urut' => $urut, 'tahun' => $tahun, 'no_agenda' => sprintf('SM-%d-%04d', $tahun, $urut),
            'no_surat' => sprintf('%03d/%d/%s/%d', 100 + $i * 7, $i + 1, strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $a), 0, 4)), $tahun),
            'tgl_surat' => date('Y-m-d', strtotime($t . ' -2 days')), 'tgl_terima' => $t, 'pengirim' => $a, 'perihal' => $hal[$i],
            'sifat' => $sif[$i], 'klasifikasi' => $klk[($i + 3) % 10], 'lampiran' => $i % 2 ? '1 berkas' : '-', 'ringkasan' => 'Data contoh untuk mencoba sistem.',
            'status' => $stat[$i], 'created_by' => $op, 'created_at' => $t . ' 09:00:00', 'updated_at' => $t . ' 09:00:00',
        ]);
    }
    foreach ([[$ids[2], 'Baru', 5], [$ids[3], 'Diproses', 3], [$ids[0], 'Selesai', -20], [$ids[1], 'Selesai', -40]] as [$sid, $st, $d]) {
        insert('disposisi', [
            'surat_id' => $sid, 'dari' => $pim, 'kepada' => $staf, 'instruksi' => "Tindak lanjuti\nLaporkan hasilnya", 'catatan' => 'Mohon segera diproses (data contoh).',
            'batas' => date('Y-m-d', strtotime("+$d days")), 'prioritas' => 'Penting', 'status' => $st,
            'laporan' => $st === 'Selesai' ? 'Sudah ditindaklanjuti.' : null, 'selesai_at' => $st === 'Selesai' ? now() : null, 'created_at' => date('Y-m-d H:i:s', strtotime('-6 days')),
        ]);
    }

    // Surat keluar contoh
    $tp = row('SELECT isi_html FROM template_surat WHERE kategori=?', ['Umum']);
    $tuj = ['Camat Majalengka', 'Kepala Dinas Perhubungan', 'Para Kepala Bidang', 'Kapolres Majalengka', 'Sekretaris Daerah', 'Pemilik Usaha'];
    $per = ['Undangan apel kesiapsiagaan', 'Penyampaian laporan bulanan', 'Permohonan koordinasi pengamanan', 'Pemberitahuan jadwal patroli', 'Tindak lanjut laporan masyarakat', 'Peringatan penertiban reklame'];
    foreach ($tuj as $i => $t) {
        $tgl = date('Y-m-d', strtotime('-' . ($i * 23 + 4) . ' days'));
        $tahun = (int)date('Y', strtotime($tgl)); $urut = next_urut('surat_keluar', $tahun);
        $klas = $klk[($i + 2) % 10];
        $no = format_nomor_keluar($urut, $klas, $tgl);
        $html = strtr($tp['isi_html'] ?? '', ['{{nomor}}' => $no, '{{tanggal}}' => tgl_id($tgl), '{{sifat}}' => 'Biasa', '{{lampiran}}' => '-', '{{perihal}}' => $per[$i], '{{tujuan}}' => $t]);
        insert('surat_keluar', [
            'no_urut' => $urut, 'tahun' => $tahun, 'no_surat' => $no, 'tgl_surat' => $tgl, 'tujuan' => $t, 'perihal' => $per[$i], 'sifat' => 'Biasa',
            'klasifikasi' => $klas, 'lampiran' => '-', 'isi_html' => $html, 'status' => $i < 4 ? 'Terkirim' : ($i === 4 ? 'Final' : 'Draft'),
            'token' => bin2hex(random_bytes(12)), 'created_by' => $op, 'created_at' => $tgl . ' 10:00:00', 'updated_at' => $tgl . ' 10:00:00',
        ]);
    }

    // Personel contoh
    $bid = ['Penegakan Perda', 'Ketertiban Umum', 'Perlindungan Masyarakat', 'Sekretariat', 'Penegakan Perda', 'Ketertiban Umum'];
    foreach ($bid as $i => $b) {
        insert('personel', [
            'nip' => '19800101 20050' . $i . ' 1 00' . $i, 'nama' => 'Personel Contoh ' . ($i + 1), 'jk' => $i % 2 ? 'Perempuan' : 'Laki-laki', 'tempat_lahir' => 'Majalengka',
            'tgl_lahir' => (1980 + $i) . '-0' . ($i + 1) . '-1' . $i, 'pangkat' => 'Penata / III/c', 'jabatan' => $i === 0 ? 'Kepala Bidang' : 'Anggota', 'bidang' => $b,
            'status' => 'PNS', 'pendidikan' => $i % 2 ? 'S1' : 'SMA', 'telp' => '08123456789' . $i, 'alamat' => 'Majalengka', 'tampil' => $i < 3 ? 1 : 0, 'aktif' => 1, 'urutan' => $i, 'created_at' => now(),
        ]);
    }

    // Berita contoh
    $br = [
        ['Apel Siaga dan Gelar Pasukan Satpol PP Majalengka', 'Satpol PP menggelar apel siaga untuk memastikan kesiapan personel menjaga ketertiban umum dan ketenteraman masyarakat.'],
        ['Sosialisasi Peraturan Daerah kepada Pelaku Usaha', 'Kegiatan sosialisasi bertujuan meningkatkan pemahaman masyarakat dan pelaku usaha terhadap peraturan daerah yang berlaku.'],
    ];
    foreach ($br as $i => [$j, $r]) {
        insert('berita', [
            'judul' => $j, 'slug' => slugify($j), 'ringkasan' => $r, 'isi' => $r . "\n\nBerita ini adalah contoh. Ubah atau hapus melalui menu Berita di panel admin.",
            'gambar' => null, 'publish' => 1, 'tanggal' => date('Y-m-d', strtotime('-' . ($i * 5 + 1) . ' days')), 'penulis' => $adminId, 'created_at' => now(),
        ]);
    }
    return $accounts;
}
