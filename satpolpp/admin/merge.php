<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator');
$S = settings();
$TMP = APP_ROOT . '/storage/tmp';
if (!is_dir($TMP)) @mkdir($TMP, 0755, true);
foreach (glob($TMP . '/mm_*') ?: [] as $f) if (filemtime($f) < time() - 86400) @unlink($f);

const MM_AUTO = ['tanggal', 'kota', 'instansi', 'pejabat_nama', 'pejabat_jabatan', 'pejabat_pangkat', 'pejabat_nip', 'penandatangan', 'jabatan_ttd', 'pangkat_ttd', 'nip_ttd', 'jenis', 'sifat', 'lampiran'];

function mm_vars(array $row, array $S, int $i, array $o): array {
    $v = ['tanggal' => tgl_id(date('Y-m-d')), 'kota' => $S['kota'] ?? '', 'instansi' => ($S['instansi_nama'] ?? ''), 'pejabat_nama' => $S['pejabat_nama'] ?? '',
        'pejabat_jabatan' => $S['pejabat_jabatan'] ?? '', 'pejabat_pangkat' => $S['pejabat_pangkat'] ?? '', 'pejabat_nip' => $S['pejabat_nip'] ?? '',
        'penandatangan' => $S['pejabat_nama'] ?? '', 'jabatan_ttd' => $S['pejabat_jabatan'] ?? '', 'pangkat_ttd' => $S['pejabat_pangkat'] ?? '', 'nip_ttd' => $S['pejabat_nip'] ?? '', 'jenis' => 'Umum', 'sifat' => 'Biasa', 'lampiran' => '-'];
    if (!empty($o['auto_nomor'])) $v['nomor'] = format_nomor_keluar($o['start'] + $i, $o['klas'] ?? '', date('Y-m-d'));
    foreach ($row as $k => $val) if ($val !== '') $v[$k] = $val;
    return $v;
}
function mm_fill(string $html, array $v, bool $blank): string {
    return (string)preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function ($m) use ($v, $blank) {
        $k = strtolower($m[1]);
        if (array_key_exists($k, $v)) return e($v[$k]);
        return $blank ? '' : $m[0];
    }, $html);
}
function mm_label(array $row, int $i): string {
    foreach (['nama', 'tujuan', 'nama_pegawai', 'penerima'] as $k) if (!empty($row[$k])) return safe_name($row[$k], 30);
    $first = reset($row);
    return $first !== false && $first !== '' ? safe_name((string)$first, 30) : (string)($i + 1);
}

/* ---------- Unduh contoh Excel ---------- */
if (get('sample') !== '') {
    $t = row('SELECT nama,isi_html FROM template_surat WHERE id=?', [(int)get('sample')]);
    if (!$t) { http_response_code(404); exit('Template tidak ditemukan.'); }
    $keys = array_values(array_filter(unresolved_tokens($t['isi_html']), fn($k) => !in_array($k, ['nomor', 'tanggal'], true)));
    if (!$keys) $keys = ['nama', 'jabatan'];
    $rows = [array_map(fn($k) => ucwords(str_replace('_', ' ', $k)), $keys), array_map(fn($k) => 'Contoh ' . str_replace('_', ' ', $k), $keys)];
    send_temp_file(xlsx_write($rows, 'Data'), 'Contoh_Data_' . safe_name($t['nama']) . '.xlsx');
}

$tplList = rows('SELECT id,nama,kategori FROM template_surat ORDER BY nama');
$step = 1; $meta = null; $err = '';

/* ---------- Tahap 1 → pratinjau ---------- */
if (is_post() && post('do') === 'preview') {
    csrf_check();
    try {
        $src = post('source') === 'docx' ? 'docx' : 'tpl';
        if (empty($_FILES['data']['tmp_name']) || $_FILES['data']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Pilih berkas data Excel (.xlsx) atau CSV.');
        $ext = strtolower(pathinfo($_FILES['data']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) throw new RuntimeException('Berkas data harus berformat .xlsx atau .csv. (Jika Anda punya file .xls lama, buka di Excel lalu “Simpan sebagai” .xlsx.)');
        if ($_FILES['data']['size'] > 10 * 1048576) throw new RuntimeException('Ukuran berkas data maksimal 10 MB.');
        $table = read_table_file($_FILES['data']['tmp_name'], $ext);
        if (count($table['data']) > 500) throw new RuntimeException('Maksimal 500 baris per proses. Pecah data Anda menjadi beberapa berkas.');
        $token = bin2hex(random_bytes(8));
        $m = ['token' => $token, 'src' => $src, 'headers' => $table['headers'], 'labels' => $table['labels'], 'count' => count($table['data'])];
        if ($src === 'docx') {
            if (empty($_FILES['tpl']['tmp_name']) || $_FILES['tpl']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Pilih berkas template Word (.docx).');
            if (strtolower(pathinfo($_FILES['tpl']['name'], PATHINFO_EXTENSION)) !== 'docx') throw new RuntimeException('Template Word harus berformat .docx (bukan .doc). Buka di Word lalu “Simpan sebagai” .docx.');
            $dst = "$TMP/mm_$token.docx";
            if (!move_uploaded_file($_FILES['tpl']['tmp_name'], $dst)) throw new RuntimeException('Gagal menyimpan template sementara.');
            $m['placeholders'] = docx_placeholders($dst);
            $m['tpl_name'] = $_FILES['tpl']['name'];
        } else {
            $t = row('SELECT id,nama,isi_html FROM template_surat WHERE id=?', [(int)post('tpl_id')]);
            if (!$t) throw new RuntimeException('Pilih template surat.');
            $m['tpl_id'] = (int)$t['id']; $m['tpl_name'] = $t['nama']; $m['placeholders'] = unresolved_tokens($t['isi_html']);
        }
        if (!$m['placeholders']) throw new RuntimeException('Template tidak memiliki penanda {{kolom}}. Tulis penanda seperti {{nama}} pada template, lalu coba lagi.');
        file_put_contents("$TMP/mm_$token.json", json_encode(['meta' => $m, 'data' => $table['data']], JSON_UNESCAPED_UNICODE));
        $meta = $m; $step = 2;
        $preview = array_slice($table['data'], 0, 5);
    } catch (Throwable $e) { $err = $e->getMessage(); }
}

/* ---------- Tahap 2 → hasil ---------- */
if (is_post() && post('do') === 'generate') {
    csrf_check();
    try {
        $token = preg_replace('/[^a-f0-9]/', '', post('token')) ?? '';
        $jf = "$TMP/mm_$token.json";
        if ($token === '' || !is_file($jf)) throw new RuntimeException('Sesi mail merge sudah kedaluwarsa. Ulangi dari tahap 1.');
        $j = json_decode((string)file_get_contents($jf), true);
        $m = $j['meta']; $data = $j['data'];
        $o = ['auto_nomor' => post('auto_nomor') === '1', 'start' => max(1, (int)post('start', '1')), 'klas' => post('klas')];
        if ($o['auto_nomor']) $o['start'] = next_urut('surat_keluar', (int)date('Y'));
        $blank = post('blank') === '1';
        $out = post('out');

        if ($m['src'] === 'docx') {
            $tpl = "$TMP/mm_$token.docx";
            if (!is_file($tpl)) throw new RuntimeException('Template Word sementara hilang. Ulangi dari tahap 1.');
            $z = new ZipArchive(); $zf = tempnam(sys_get_temp_dir(), 'mmz'); $z->open($zf, ZipArchive::OVERWRITE); $tmps = [];
            foreach ($data as $i => $row) {
                $v = mm_vars($row, $S, $i, $o);
                if ($blank) foreach ($m['placeholders'] as $k) if (!array_key_exists($k, $v)) $v[$k] = '';
                $f = tempnam(sys_get_temp_dir(), 'mmd'); docx_merge($tpl, $v, $f); $tmps[] = $f;
                $z->addFile($f, sprintf('Surat_%03d_%s.docx', $i + 1, mm_label($row, $i)));
            }
            $z->close(); foreach ($tmps as $f) @unlink($f);
            log_act('Mail merge Word-Excel', count($data) . ' surat dari ' . ($m['tpl_name'] ?? ''));
            send_temp_file($zf, 'Surat_MailMerge_' . date('Ymd_His') . '.zip');
        }

        $t = row('SELECT nama,kategori,isi_html FROM template_surat WHERE id=?', [(int)$m['tpl_id']]);
        if (!$t) throw new RuntimeException('Template surat sudah dihapus.');
        $html = paper_out($t['isi_html']);
        $letters = [];
        foreach ($data as $i => $row) $letters[] = sanitize_html(mm_fill($html, mm_vars($row, $S, $i, $o), $blank));

        if ($out === 'print') {
            log_act('Mail merge cetak', count($data) . ' surat dari ' . $t['nama']);
            echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cetak Mail Merge</title><link rel="stylesheet" href="' . e(url('assets/css/paper.css')) . '"></head><body class="paper-page">'
                . '<div class="paper-bar no-print"><button onclick="window.print()">Cetak / Simpan PDF (' . count($letters) . ' surat)</button><button onclick="history.back()">Kembali</button></div>';
            foreach ($letters as $l) echo '<div class="paper">' . paper_in($l) . '</div>';
            echo '</body></html>';
            exit;
        }
        if ($out === 'zip') {
            $z = new ZipArchive(); $zf = tempnam(sys_get_temp_dir(), 'mmz'); $z->open($zf, ZipArchive::OVERWRITE);
            foreach ($letters as $i => $l) $z->addFromString(sprintf('Surat_%03d_%s.docx', $i + 1, mm_label($data[$i], $i)), word_string($t['nama'], $l));
            $z->close();
            log_act('Mail merge Word', count($data) . ' surat dari ' . $t['nama']);
            send_temp_file($zf, 'Surat_MailMerge_' . date('Ymd_His') . '.zip');
        }
        if ($out === 'simpan') {
            $n = 0;
            foreach ($letters as $i => $l) {
                $row = $data[$i]; $v = mm_vars($row, $S, $i, $o);
                $tgl = date('Y-m-d'); $tahun = (int)date('Y'); $urut = next_urut('surat_keluar', $tahun);
                $nomor = $v['nomor'] ?? format_nomor_keluar($urut, $o['klas'], $tgl);
                if (!$o['auto_nomor'] && !isset($row['nomor'])) $nomor = format_nomor_keluar($urut, $o['klas'], $tgl);
                insert('surat_keluar', ['no_urut' => $urut, 'tahun' => $tahun, 'no_surat' => $nomor, 'tgl_surat' => $tgl,
                    'tujuan' => mb_substr((string)($row['tujuan'] ?? $row['nama'] ?? $row['penerima'] ?? 'Sesuai daftar'), 0, 240), 'perihal' => mb_substr((string)($row['perihal'] ?? $t['nama']), 0, 290),
                    'jenis' => mb_substr((string)($row['jenis'] ?? ($t['kategori'] ?: 'Umum')), 0, 80),
                    'penandatangan' => mb_substr((string)($row['penandatangan'] ?? ($S['pejabat_nama'] ?? '')), 0, 150),
                    'jabatan_ttd' => mb_substr((string)($row['jabatan_ttd'] ?? ($S['pejabat_jabatan'] ?? '')), 0, 200),
                    'pangkat_ttd' => mb_substr((string)($row['pangkat_ttd'] ?? ($S['pejabat_pangkat'] ?? '')), 0, 120),
                    'nip_ttd' => mb_substr((string)($row['nip_ttd'] ?? ($S['pejabat_nip'] ?? '')), 0, 40),
                    'sifat' => 'Biasa', 'klasifikasi' => $o['klas'], 'lampiran' => '-', 'isi_html' => $l, 'status' => 'Final', 'token' => bin2hex(random_bytes(12)),
                    'wa_tujuan' => (string)($row['wa'] ?? $row['telp'] ?? $row['no_hp'] ?? ''), 'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]);
                $n++;
            }
            log_act('Mail merge simpan', $n . ' surat keluar dari ' . $t['nama']);
            flash('success', "$n surat dibuat dan disimpan di Surat Keluar (status Final).");
            redirect('admin/surat_keluar.php');
        }
        throw new RuntimeException('Pilih bentuk hasil yang diinginkan.');
    } catch (Throwable $e) { $err = $e->getMessage(); $step = 1; }
}

admin_header('Mail Merge Word–Excel', 'merge.php');
page_head('Mail merge Word × Excel', 'Buat puluhan surat sekaligus: satu template, satu daftar Excel.');
?>
<div class="steps"><div class="st <?= $step === 1 ? 'on' : '' ?>"><b>1</b> Template &amp; data</div><div class="st <?= $step === 2 ? 'on' : '' ?>"><b>2</b> Periksa &amp; buat surat</div></div>
<?php if ($err): ?><div class="alert a-err"><?= icon('alert', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>

<?php if ($step === 1): ?>
<form method="post" enctype="multipart/form-data" class="grid g-main form" id="mm-form"><?= csrf_field() ?><input type="hidden" name="do" value="preview">
  <div class="grid" style="align-content:start">
    <div class="card"><div class="card-h"><h3>1. Pilih template surat</h3></div>
      <div class="pick"><label><input type="radio" name="source" value="tpl" <?= post('source', 'tpl') === 'tpl' ? 'checked' : '' ?>> <b>Template di sistem</b><small>Lengkap dengan kop &amp; logo. Hasil bisa dicetak, diunduh Word, atau disimpan ke Surat Keluar.</small></label>
        <label><input type="radio" name="source" value="docx" <?= post('source') === 'docx' ? 'checked' : '' ?>> <b>Unggah file Word (.docx)</b><small>Pakai dokumen Word Anda sendiri. Tulis penanda seperti <code>{{nama}}</code>.</small></label></div>
      <div id="src-tpl" class="field" style="margin-top:14px"><label class="lbl">Template</label>
        <select class="inp" name="tpl_id" id="tpl-sel"><?php foreach ($tplList as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)post('tpl_id') === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['nama']) ?></option><?php endforeach; ?></select>
        <?php if ($tplList): ?><p class="hint"><a id="sample-link" href="?sample=<?= (int)$tplList[0]['id'] ?>"><?= icon('download', 14) ?> Unduh contoh Excel untuk template ini</a> — judul kolomnya sudah cocok dengan penanda.</p><?php endif; ?></div>
      <div id="src-docx" class="field" style="margin-top:14px" hidden><label class="lbl">File Word (.docx)</label>
        <label class="drop"><input type="file" name="tpl" accept=".docx"><?= icon('upload', 22) ?><br><b>Pilih file .docx</b><span class="fn"></span></label></div></div>
    <div class="card"><div class="card-h"><h3>2. Unggah data Excel</h3></div>
      <label class="drop"><input type="file" name="data" accept=".xlsx,.csv" required><?= icon('table', 22) ?><br><b>Pilih file Excel (.xlsx) atau CSV</b><span class="fn"></span></label>
      <p class="hint">Baris pertama = judul kolom (mis. <code>Nama</code>, <code>Jabatan</code>). Setiap baris di bawahnya menjadi satu surat. Maksimal 500 baris.</p></div>
    <button class="btn btn-primary btn-lg" style="justify-self:start">Lanjut: periksa data <?= icon('arrow', 18) ?></button>
  </div>
  <div class="card" style="align-self:start"><div class="card-h"><h3><?= icon('help', 18) ?> Cara kerja</h3></div>
    <ol style="padding-left:18px;margin:0;display:grid;gap:10px;color:var(--ink2)">
      <li>Pada template, tulis penanda dengan kurung kurawal ganda, contoh <code>{{nama}}</code>.</li>
      <li>Pada Excel, buat kolom dengan judul sama (<code>Nama</code> ⇒ <code>{{nama}}</code>). Huruf besar/kecil dan spasi tidak masalah (<code>Nama Pegawai</code> ⇒ <code>{{nama_pegawai}}</code>).</li>
      <li>Sistem otomatis mengisi <code>{{tanggal}}</code>, <code>{{kota}}</code>, dan data pejabat penandatangan. Nomor surat bisa dibuat berurutan otomatis.</li>
      <li>Periksa pratinjau, lalu pilih hasil: cetak langsung, unduh ZIP Word, atau simpan semuanya ke Surat Keluar.</li></ol></div>
</form>
<?php
$inline = <<<'JS'
(function(){var r=document.querySelectorAll('input[name=source]'),a=document.getElementById('src-tpl'),b=document.getElementById('src-docx');
function u(){var s=document.querySelector('input[name=source]:checked').value;a.hidden=s!=='tpl';b.hidden=s!=='docx'}
r.forEach(function(x){x.addEventListener('change',u)});u();
var sel=document.getElementById('tpl-sel'),lk=document.getElementById('sample-link');
if(sel&&lk)sel.addEventListener('change',function(){lk.href='?sample='+sel.value});})();
JS;
admin_footer('', $inline);
exit; endif;

/* ---------- Tampilan tahap 2 ---------- */
$have = array_merge($meta['headers'], MM_AUTO);
$rows = [];
foreach ($meta['placeholders'] as $k) {
    $inCol = in_array($k, $meta['headers'], true);
    $auto = !$inCol && ($k === 'nomor' || in_array($k, MM_AUTO, true));
    $rows[] = [$k, $inCol ? 'ok' : ($auto ? 'auto' : 'miss')];
}
$missing = array_filter($rows, fn($r) => $r[1] === 'miss');
$unused = array_values(array_filter($meta['headers'], fn($h) => !in_array($h, $meta['placeholders'], true)));
?>
<div class="grid g-main">
  <div class="grid" style="align-content:start">
    <div class="card"><div class="card-h"><h3>Pencocokan penanda template dengan kolom Excel</h3><span class="badge b-blue"><?= (int)$meta['count'] ?> surat akan dibuat</span></div>
      <div class="table-wrap"><table class="table"><thead><tr><th>Penanda di template</th><th>Sumber data</th></tr></thead><tbody>
      <?php foreach ($rows as [$k, $s]): ?><tr><td><code>{{<?= e($k) ?>}}</code></td><td><?php if ($s === 'ok'): ?><span class="badge b-green">Kolom Excel “<?= e($meta['labels'][array_search($k, $meta['headers'], true)] ?? $k) ?>”</span><?php elseif ($s === 'auto'): ?><span class="badge b-blue">Diisi otomatis sistem</span><?php else: ?><span class="badge b-amber">Tidak ada kolom — akan kosong</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
      <?php if ($missing): ?><div class="alert a-warn"><?= icon('alert', 18) ?><span>Ada <?= count($missing) ?> penanda tanpa kolom di Excel. Tambahkan kolom dengan judul yang sama lalu ulangi, atau lanjutkan dan biarkan kosong.</span></div><?php endif; ?>
      <?php if ($unused): ?><p class="hint">Kolom Excel yang tidak dipakai template: <?= e(implode(', ', $unused)) ?>.</p><?php endif; ?></div>
    <?php if (!empty($preview)): ?><div class="card p0"><div class="card-h" style="padding:18px 20px 0"><h3>Pratinjau data (5 baris pertama)</h3></div><div class="table-wrap"><table class="table"><thead><tr><?php foreach ($meta['labels'] as $l): ?><th><?= e($l) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($preview as $r): ?><tr><?php foreach ($meta['headers'] as $h): ?><td><?= e(excerpt($r[$h] ?? '', 40)) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
  </div>
  <form method="post" class="card form" style="align-self:start"><?= csrf_field() ?><input type="hidden" name="do" value="generate"><input type="hidden" name="token" value="<?= e($meta['token']) ?>">
    <div class="card-h"><h3>Buat surat</h3></div>
    <p class="muted" style="margin-top:0">Template: <b><?= e($meta['tpl_name']) ?></b></p>
    <?php if (!in_array('nomor', $meta['headers'], true) && in_array('nomor', $meta['placeholders'], true)): ?>
      <label class="check"><input type="checkbox" name="auto_nomor" value="1" checked> Nomor surat berurutan otomatis</label>
      <div class="field" style="margin-top:10px"><label class="lbl">Klasifikasi untuk nomor</label><select class="inp" name="klas"><option value="">— tidak diisi —</option><?= opt_list(KLASIFIKASI, '', true) ?></select></div><?php else: ?><input type="hidden" name="klas" value=""><?php endif; ?>
    <label class="check"><input type="checkbox" name="blank" value="1" checked> Kosongkan penanda yang tidak ada datanya</label>
    <div class="field" style="margin-top:14px"><label class="lbl">Hasil yang diinginkan</label>
    <?php if ($meta['src'] === 'docx'): ?><input type="hidden" name="out" value="zip"><div class="alert a-info" style="margin:0"><?= icon('download', 18) ?><span>Hasil: <b>satu berkas ZIP</b> berisi <?= (int)$meta['count'] ?> file Word (.docx), format template Anda tetap utuh.</span></div>
    <?php else: ?><div class="pick" style="grid-template-columns:1fr"><label><input type="radio" name="out" value="print" checked> <b>Cetak semua / simpan PDF</b><small>Satu surat per halaman</small></label>
      <label><input type="radio" name="out" value="zip"> <b>Unduh ZIP berisi file Word</b><small>Satu file Word per surat</small></label>
      <label><input type="radio" name="out" value="simpan"> <b>Simpan ke Surat Keluar</b><small>Tercatat, bernomor, siap dikirim WhatsApp</small></label></div><?php endif; ?></div>
    <div class="form-actions"><button class="btn btn-primary"><?= icon('zap', 16) ?> Buat <?= (int)$meta['count'] ?> surat</button><a class="btn btn-ghost" href="merge.php">Ulangi</a></div>
  </form>
</div>
<?php admin_footer();
