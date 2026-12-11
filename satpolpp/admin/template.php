<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator');
$S = settings();
$id = (int)get('id');
$mode = get('act');

if (is_post()) {
    try {
        csrf_check();
        $do = post('do');
        if ($do === 'simpan') {
            $pid = (int)post('id');
            $html = sanitize_html(paper_out((string)($_POST['isi_html'] ?? '')));
            if (post('nama') === '') throw new RuntimeException('Nama template wajib diisi.');
            if (trim(strip_tags($html)) === '') throw new RuntimeException('Isi template masih kosong.');
            $d = ['nama' => post('nama'), 'kategori' => post('kategori'), 'isi_html' => $html, 'updated_at' => now()];
            if ($pid) { update('template_surat', $pid, $d); log_act('Ubah template', $d['nama']); }
            else { $pid = insert('template_surat', $d + ['created_by' => $u['id'], 'created_at' => now()]); log_act('Buat template', $d['nama']); }
            if (post('ajax') === '1') json_out(['ok' => true, 'id' => $pid]);
            flash('success', 'Template tersimpan.');
            redirect('admin/template.php');
        }
        if ($do === 'hapus') {
            q('DELETE FROM template_surat WHERE id=?', [(int)post('id')]);
            flash('success', 'Template dihapus.');
            redirect('admin/template.php');
        }
        if ($do === 'duplikat') {
            $r = row('SELECT * FROM template_surat WHERE id=?', [(int)post('id')]);
            if ($r) insert('template_surat', ['nama' => $r['nama'] . ' (salinan)', 'kategori' => $r['kategori'], 'isi_html' => $r['isi_html'], 'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]);
            flash('success', 'Template digandakan.');
            redirect('admin/template.php');
        }
    } catch (Throwable $e) {
        if (post('ajax') === '1') json_out(['ok' => false, 'error' => $e->getMessage()], 400);
        flash('error', $e->getMessage());
    }
}

if ($mode === 'form') {
    $r = $id ? row('SELECT * FROM template_surat WHERE id=?', [$id]) : null;
    $html = $r ? paper_in($r['isi_html']) : paper_in(kop_html($S)) . '<p style="margin-top:14px">Ketik isi template di sini. Gunakan tombol penanda di kiri untuk menyisipkan kolom otomatis.</p>';
    admin_header($r ? 'Ubah Template' : 'Template Baru', 'template.php');
    page_head($r ? 'Ubah template' : 'Template baru', 'Template menyimpan kop dan susunan surat yang sering dipakai.',
        '<a class="btn btn-ghost" href="' . e(url('admin/template.php')) . '">&larr; Kembali</a><button class="btn btn-primary" id="btn-save">' . icon('save', 16) . ' Simpan template</button>');
    ?>
<div class="editor-grid">
  <aside class="side-form"><div class="card form">
    <div class="field"><label class="lbl">Nama template <span class="req">*</span></label><input class="inp" id="t-nama" value="<?= e($r['nama'] ?? '') ?>" placeholder="mis. Surat Undangan Apel"></div>
    <div class="field"><label class="lbl">Kategori</label><input class="inp" id="t-kat" value="<?= e($r['kategori'] ?? '') ?>" placeholder="mis. Undangan"></div>
    <div class="field"><label class="lbl">Sisipkan kolom otomatis</label>
      <div class="chip-row"><?php foreach (['nomor', 'tanggal', 'sifat', 'lampiran', 'perihal', 'tujuan'] as $k): ?><button type="button" class="chip" data-token="<?= $k ?>">{{<?= $k ?>}}</button><?php endforeach; ?></div>
      <button type="button" class="btn btn-ghost btn-sm" id="add-token" style="margin-top:8px"><?= icon('plus', 14) ?> Kolom baru</button>
      <p class="hint">Kolom bawaan terisi dari formulir saat membuat surat. Kolom baru akan menjadi isian tambahan, dan juga bisa diisi dari Excel lewat Mail Merge.</p></div>
  </div></aside>
  <div class="stage">
    <div class="ribbon-wrap"><?= editor_ribbon() ?><?= editor_logo_pop() ?></div>
    <?= editor_logo_tools() ?>
    <div class="paper-wrap" id="paper-wrap">
      <div class="paper-zoomer" id="zoomer"><div class="ruler" id="ruler" aria-hidden="true"></div>
        <div class="paper paged" id="paper" contenteditable="true" spellcheck="false"><?= $html ?></div></div>
    </div>
    <?= editor_statusbar() ?>
  </div>
</div>
<script>
window.EDITOR = {template: true, kop: <?= json_encode(paper_in(kop_html($S)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>, ttd: <?= json_encode(ttd_html($S), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>};
window.TPL_ID = <?= (int)$id ?>;
</script>
    <?php
    $inline = <<<'JSEND'
document.getElementById('btn-save').addEventListener('click', function () {
  var fd = new FormData(); fd.append('do', 'simpan'); fd.append('ajax', '1'); fd.append('_csrf', APP.csrf); fd.append('id', window.TPL_ID);
  fd.append('nama', document.getElementById('t-nama').value); fd.append('kategori', document.getElementById('t-kat').value);
  PaperEditor.deselect(); fd.append('isi_html', PaperEditor.html());
  fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
    if (!r.ok) { toast(r.error, 'error'); return; }
    window.TPL_ID = r.id; PaperEditor.clean(); history.replaceState(null, '', location.pathname + '?act=form&id=' + r.id); toast('Template tersimpan.');
  }).catch(function () { toast('Koneksi bermasalah.', 'error'); });
});
JSEND;
    admin_footer('editor.js', $inline); exit;
}

$list = rows('SELECT id,nama,kategori,updated_at FROM template_surat ORDER BY nama');
admin_header('Template Surat', 'template.php');
page_head('Template surat', 'Susunan surat siap pakai lengkap dengan kop dan logo.', '<a class="btn btn-primary" href="' . e(url('admin/template.php?act=form')) . '">' . icon('plus', 16) . ' Template baru</a>');
?>
<?php if (!$list): ?><div class="card empty"><div class="empty-ic"><?= icon('layers', 32) ?></div><h2>Belum ada template</h2><p>Buat template agar surat yang sering dipakai tidak perlu diketik ulang.</p></div>
<?php else: ?><div class="grid g3"><?php foreach ($list as $t): ?>
  <div class="card"><div class="row-flex" style="justify-content:space-between"><span class="badge b-blue"><?= e($t['kategori'] ?: 'Umum') ?></span><span class="t-sub">diubah <?= e(ago($t['updated_at'])) ?></span></div>
    <h3 style="margin:12px 0 14px"><?= e($t['nama']) ?></h3>
    <div class="row-flex"><a class="btn btn-primary btn-sm" href="<?= e(url('admin/buat_surat.php?tpl=' . $t['id'])) ?>">Pakai</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/template.php?act=form&id=' . $t['id'])) ?>">Ubah</a>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="do" value="duplikat"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-ghost btn-sm" title="Gandakan"><?= icon('copy', 14) ?></button></form>
      <form method="post" style="display:inline" data-confirm="Hapus template “<?= e($t['nama']) ?>”?" data-cyes="Ya, hapus"><?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-ghost btn-sm" style="color:var(--err)" title="Hapus"><?= icon('trash', 14) ?></button></form></div></div>
<?php endforeach; ?></div><?php endif; ?>
<?php admin_footer();
