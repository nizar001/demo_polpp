<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$qv = get('q');
$like = "%$qv%";
$g = [];
if ($qv !== '' && mb_strlen($qv) >= 2) {
    if (can('operator', 'pimpinan')) {
        $g['Surat masuk'] = array_map(fn($r) => [$r['perihal'], $r['no_surat'] . ' · ' . $r['pengirim'], 'surat_masuk.php?id=' . $r['id'], 'inbox'],
            rows('SELECT id,perihal,no_surat,pengirim FROM surat_masuk WHERE perihal LIKE ? OR no_surat LIKE ? OR pengirim LIKE ? OR no_agenda LIKE ? ORDER BY id DESC LIMIT 8', [$like, $like, $like, $like]));
        $g['Surat keluar'] = array_map(fn($r) => [$r['perihal'], $r['no_surat'] . ' · ' . $r['tujuan'], 'surat_keluar.php?id=' . $r['id'], 'send'],
            rows('SELECT id,perihal,no_surat,tujuan FROM surat_keluar WHERE perihal LIKE ? OR no_surat LIKE ? OR tujuan LIKE ? ORDER BY id DESC LIMIT 8', [$like, $like, $like]));
        $g['Personel'] = array_map(fn($r) => [$r['nama'], $r['jabatan'] . ' · ' . $r['nip'], 'personel.php?q=' . urlencode($r['nama']), 'users'],
            rows('SELECT nama,jabatan,nip FROM personel WHERE nama LIKE ? OR nip LIKE ? OR jabatan LIKE ? LIMIT 8', [$like, $like, $like]));
    }
    if (can('operator')) {
        $g['Berita'] = array_map(fn($r) => [$r['judul'], tgl_id($r['tanggal']), 'berita.php?act=form&id=' . $r['id'], 'book'], rows('SELECT id,judul,tanggal FROM berita WHERE judul LIKE ? LIMIT 5', [$like]));
    }
    $g['Disposisi saya'] = array_map(fn($r) => [$r['perihal'], 'dari ' . ($r['dari_nama'] ?? '-'), 'disposisi.php?id=' . $r['id'], 'share'],
        rows('SELECT d.id,s.perihal,a.nama dari_nama FROM disposisi d JOIN surat_masuk s ON s.id=d.surat_id LEFT JOIN users a ON a.id=d.dari WHERE (d.kepada=? OR d.dari=?) AND (s.perihal LIKE ? OR s.pengirim LIKE ?) LIMIT 8', [$u['id'], $u['id'], $like, $like]));
}
$total = array_sum(array_map('count', $g));
admin_header('Pencarian', '');
page_head('Hasil pencarian', $qv !== '' ? "“{$qv}” — $total hasil" : 'Ketik kata kunci pada kotak pencarian di atas.');
?>
<?php if ($qv === '' || mb_strlen($qv) < 2): ?><div class="card empty"><div class="empty-ic"><?= icon('search', 32) ?></div><h2>Cari apa saja</h2><p>Nomor surat, perihal, nama pengirim, nama personel. Tekan <code>/</code> di mana saja untuk langsung mencari.</p></div>
<?php elseif (!$total): ?><div class="card empty"><div class="empty-ic"><?= icon('search', 32) ?></div><h2>Tidak ada hasil</h2><p>Coba kata kunci lain yang lebih singkat.</p></div>
<?php else: foreach ($g as $title => $items): if (!$items) continue; ?>
<div class="card p0" style="margin-bottom:16px"><div class="card-h" style="padding:16px 20px 0"><h3><?= e($title) ?></h3><span class="pill-num"><?= count($items) ?></span></div><ul class="list-plain" style="padding:0 20px 8px">
<?php foreach ($items as [$t, $s, $href, $ic]): ?><li><?= icon($ic, 18) ?><a href="<?= e(url('admin/' . $href)) ?>" style="flex:1"><span class="t-main"><?= e(excerpt($t, 90)) ?></span><div class="t-sub"><?= e($s) ?></div></a></li><?php endforeach; ?></ul></div>
<?php endforeach; endif; ?>
<?php admin_footer();
