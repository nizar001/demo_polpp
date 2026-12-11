<?php
/** Endpoint JSON untuk editor Buat Surat */
require __DIR__ . '/../includes/bootstrap.php';
function out(array $a, int $code = 200): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if (!is_logged()) out(['ok' => false, 'msg' => 'Sesi berakhir. Silakan masuk kembali.'], 401);
if (!has_role('admin', 'operator')) out(['ok' => false, 'msg' => 'Tidak punya izin.'], 403);
$a = get('a');
ensure_schema();

if ($a === 'nomor') {
    $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('tgl')) ? get('tgl') : today();
    [$urut, $nomor] = nomor_keluar_berikut($tgl, (int) get('klas') ?: null);
    out(['ok' => true, 'urut' => $urut, 'nomor' => $nomor]);
}
if (!is_post()) out(['ok' => false, 'msg' => 'Metode tidak valid.'], 405);
csrf_check();
if ($a === 'logo') {   // unggah logo kop (multipart, bukan JSON)
    if (!empty($_FILES['logo_file']['size']) && $_FILES['logo_file']['size'] > 2 * 1048576) out(['ok' => false, 'msg' => 'Ukuran logo maksimal 2 MB.'], 422);
    $err = null; $f = upload_file('logo_file', 'logo', ['png', 'jpg', 'jpeg', 'webp'], $err);
    if ($err || !$f) out(['ok' => false, 'msg' => $err ?: 'Pilih file gambar (PNG/JPG/WEBP) terlebih dahulu.'], 422);
    log_act('unggah_logo_kop', $f);
    out(['ok' => true, 'file' => $f, 'url' => url('uploads/' . $f), 'abs' => abs_url('uploads/' . $f)]);
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) out(['ok' => false, 'msg' => 'Data tidak valid.'], 400);

if ($a === 'save') {
    $m = $in['meta'] ?? []; $items = $in['items'] ?? [];
    $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $m['tgl'] ?? '') ? $m['tgl'] : today();
    $klas = (int) ($m['klas'] ?? 0) ?: null;
    $sifat = isset(sifat_list()[$m['sifat'] ?? '']) ? $m['sifat'] : 'biasa';
    $jenis = jenis_valid((string) ($m['jenis'] ?? ''));
    $status = ($m['status'] ?? '') === 'draft' ? 'draft' : 'final';
    $legacy = !empty($m['legacy']);
    $manual = trim(mb_substr((string) ($m['nomor'] ?? ''), 0, 120));
    $cut = function ($v, int $n) { return trim(mb_substr((string) $v, 0, $n)); };
    $ttd = ['nama' => $cut($m['ttd'] ?? '', 150), 'jab' => $cut($m['ttd_jab'] ?? '', 200), 'pangkat' => $cut($m['ttd_pangkat'] ?? '', 100), 'nip' => $cut($m['ttd_nip'] ?? '', 40)];
    if (!$items || count($items) > 300) out(['ok' => false, 'msg' => 'Jumlah surat tidak valid (maksimal 300).'], 400);
    $kopOk = ensure_schema();
    $lg = is_array($m['logo'] ?? null) ? $m['logo'] : [];
    $kop = kop_opts(['logo_posisi' => $lg['pos'] ?? 'kiri', 'logo_ukuran' => $lg['size'] ?? 76, 'logo_file' => $lg['file'] ?? '', 'logo_x' => $lg['x'] ?? 0, 'logo_y' => $lg['y'] ?? 0]);
    $batch = count($items) > 1 ? date('ymd-His') : null;
    $res = [];
    try {
        db()->beginTransaction();
        foreach ($items as $it) {
            $isi = bersihkan_html((string) ($it['isi'] ?? ''));
            $perihal = $cut($it['perihal'] ?? ($m['perihal'] ?? ''), 250);
            $tujuan = $cut($it['tujuan'] ?? '', 250) ?: 'Penerima';
            if ($perihal === '' || trim(strip_tags($isi)) === '') throw new RuntimeException('Perihal dan isi surat wajib diisi.');
            if (strlen($isi) > 400000) throw new RuntimeException('Isi surat terlalu besar.');
            $wa = normalisasi_wa((string) ($it['no_wa'] ?? ''));
            $common = ['tujuan' => $tujuan, 'perihal' => $perihal, 'sifat' => $sifat, 'lampiran' => nullable($cut($m['lampiran'] ?? '', 100)),
                'klasifikasi_id' => $klas, 'no_wa' => $wa ?: null, 'penandatangan' => nullable($ttd['nama']), 'status' => $status, 'tgl_surat' => $tgl];
            if ($kopOk) $common += ['logo_posisi' => $kop['pos'], 'logo_ukuran' => $kop['size'], 'logo_file' => $kop['file'] ?: null, 'logo_x' => $kop['x'], 'logo_y' => $kop['y'], 'jenis' => $jenis];
            if ($kopOk && !$legacy) $common['data_json'] = json_encode(['tujuan' => $cut($it['tujuan_full'] ?? '', 600), 'body' => bersihkan_html((string) ($it['body'] ?? '')), 'ttd' => $ttd], JSON_UNESCAPED_UNICODE);
            $id = (int) ($it['id'] ?? 0);
            $old = $id ? row('SELECT id, no_surat, token FROM surat_keluar WHERE id = ?', [$id]) : null;
            if ($old) {
                update('surat_keluar', $common + ['isi' => str_replace('[[NOMOR]]', e($old['no_surat']), $isi)], 'id = ?', [$id]);
                $res[] = ['id' => $id, 'token' => $old['token'], 'nomor' => $old['no_surat']];
                log_act('ubah_surat_keluar', $old['no_surat']);
            } else {
                if ($manual !== '' && count($items) === 1) { $urut = 0; $nomor = $manual; } else [$urut, $nomor] = nomor_keluar_berikut($tgl, $klas);
                $token = bin2hex(random_bytes(16));
                $nid = insert('surat_keluar', $common + ['urut' => $urut, 'no_surat' => $nomor, 'isi' => str_replace('[[NOMOR]]', e($nomor), $isi), 'token' => $token,
                    'batch' => $batch, 'created_by' => current_user()['id']]);
                $res[] = ['id' => $nid, 'token' => $token, 'nomor' => $nomor];
                log_act('buat_surat', $nomor . ' - ' . $perihal);
            }
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        out(['ok' => false, 'msg' => $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan surat.'], 422);
    }
    foreach ($res as &$r) $r['url'] = abs_url('surat.php?t=' . $r['token']);
    out(['ok' => true, 'items' => $res]);
}
if ($a === 'shared') {
    $id = (int) ($in['id'] ?? 0);
    if (row('SELECT id FROM surat_keluar WHERE id = ?', [$id])) update('surat_keluar', ['dibagikan' => 1, 'no_wa' => nullable(normalisasi_wa((string) ($in['no_wa'] ?? '')))], 'id = ?', [$id]);
    out(['ok' => true]);
}
if ($a === 'save_template') {
    $nama = trim(mb_substr((string) ($in['nama'] ?? ''), 0, 150)); $isi = bersihkan_html((string) ($in['isi'] ?? ''));
    if ($nama === '' || trim(strip_tags($isi)) === '') out(['ok' => false, 'msg' => 'Nama dan isi template wajib diisi.'], 422);
    $id = insert('template_surat', ['nama' => $nama, 'kategori' => 'Kustom', 'perihal' => nullable(trim(mb_substr((string) ($in['perihal'] ?? ''), 0, 250))), 'isi' => $isi]);
    log_act('tambah_template', $nama);
    out(['ok' => true, 'id' => $id, 'nama' => $nama]);
}
out(['ok' => false, 'msg' => 'Aksi tidak dikenal.'], 400);
