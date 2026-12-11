<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

/* Tautan publik surat (dibagikan lewat WhatsApp). Hanya surat berstatus Final/Terkirim yang bisa dibuka. */
$t = preg_replace('/[^a-f0-9]/', '', get('t')) ?? '';
$r = $t !== '' ? row("SELECT id,no_surat,perihal,isi_html,status FROM surat_keluar WHERE token=? AND status IN ('Final','Terkirim')", [$t]) : null;
if (!$r) {
    http_response_code(404);
    pub_header('Surat tidak ditemukan', 'lihat');
    pub_hero('Surat tidak ditemukan', '', '', [['Surat', null]]);
    echo '<div class="page-body"><div class="wrap"><div class="panel"><p>Tautan tidak valid atau surat belum diterbitkan.</p></div></div></div>';
    pub_footer();
    exit;
}
if (get('fmt') === 'doc') {
    word_output($r['perihal'], sanitize_html((string)$r['isi_html']), safe_name('Surat_' . $r['no_surat']) . '.docx');
}
$self = url('lihat.php?t=' . $t . '&fmt=doc');
paper_page('Surat ' . $r['no_surat'], sanitize_html((string)$r['isi_html']), false,
    '<style>.dl{background:#fff!important;color:#0f172a!important;border:1px solid #cbd5e1!important;text-decoration:none;border-radius:10px;padding:10px 18px;font:600 14px system-ui}</style>');
echo '<script>document.querySelector(".paper-bar").insertAdjacentHTML("beforeend",\'<a class="dl" href="' . e($self) . '">Unduh Word</a>\')</script>';
