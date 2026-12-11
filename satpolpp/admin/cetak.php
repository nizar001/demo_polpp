<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_login('operator', 'pimpinan');

$r = row('SELECT id,no_surat,perihal,isi_html FROM surat_keluar WHERE id=?', [(int)get('id')]);
if (!$r) { http_response_code(404); exit('Surat tidak ditemukan.'); }
$html = sanitize_html((string)$r['isi_html']);
if (get('fmt') === 'doc') {
    log_act('Unduh Word', $r['no_surat']);
    word_output($r['perihal'], $html, safe_name('Surat_' . $r['no_surat']) . '.docx');
}
log_act('Cetak surat', $r['no_surat']);
paper_page('Surat ' . $r['no_surat'], $html, get('print') === '1');
