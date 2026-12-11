<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
portal_admin_require();
require __DIR__ . '/_shell.php';

$err = ''; $flash = $_SESSION['agenda_flash'] ?? ''; unset($_SESSION['agenda_flash']);
$back = static function (string $m): void { $_SESSION['agenda_flash'] = $m; header('Location: ' . purl('admin/agenda.php')); exit; };
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) $err = 'Sesi formulir berakhir. Muat ulang halaman dan coba lagi.';
    elseif (p_in('aksi') === 'hapus') {
        if (p_fitur_exec('DELETE FROM portal_agenda WHERE id=?', [(int)p_in('id')])) $back('Agenda dihapus.');
        $err = 'Agenda belum dapat dihapus.';
    } else {
        $f = ['tanggal' => p_in('tanggal'), 'jam' => mb_substr(p_in('jam'), 0, 40), 'judul' => mb_substr(p_in('judul'), 0, 200),
              'lokasi' => mb_substr(p_in('lokasi'), 0, 200), 'unit' => p_in('unit'), 'keterangan' => mb_substr(p_in('keterangan'), 0, 1500)];
        $id = (int)p_in('id');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['tanggal']) || !strtotime($f['tanggal'])) $err = 'Isi tanggal agenda dengan benar.';
        elseif ($f['judul'] === '') $err = 'Isi nama kegiatan.';
        elseif (!isset(AGENDA_UNIT[$f['unit']])) $err = 'Pilih satuan penyelenggara.';
        else {
            $ok = $id
              ? p_fitur_exec('UPDATE portal_agenda SET tanggal=?,jam=?,judul=?,lokasi=?,unit=?,keterangan=? WHERE id=?', [...array_values($f), $id])
              : p_fitur_exec('INSERT INTO portal_agenda (tanggal,jam,judul,lokasi,unit,keterangan,created_at) VALUES (?,?,?,?,?,?,?)', [...array_values($f), date('Y-m-d H:i:s')]);
            if ($ok) $back($id ? 'Agenda diperbarui.' : 'Agenda ditambahkan dan tampil di kalender Beranda.');
            $err = 'Agenda belum tersimpan. Periksa koneksi database Satpol PP.';
        }
    }
}
$edit = ['id' => 0, 'tanggal' => date('Y-m-d'), 'jam' => '', 'judul' => '', 'lokasi' => '', 'unit' => 'gabungan', 'keterangan' => ''];
if ($eid = (int)p_in('edit', 'get')) $edit = p_fitur_rows('SELECT * FROM portal_agenda WHERE id=?', [$eid])[0] ?? $edit;
if ($err) $edit = array_merge($edit, array_intersect_key($_POST, $edit));
$semua = p_fitur_rows('SELECT * FROM portal_agenda WHERE tanggal >= ? ORDER BY tanggal, jam, id', [date('Y-m-d', strtotime('-30 days'))]);

$GLOBALS['adm_active'] = 'agenda';
adm_head('Agenda kegiatan', 'Kalender Beranda', 'Agenda kegiatan.', 'Tanggal yang berisi agenda otomatis ditandai pada kalender di Beranda.', 'index.php#agenda', 'Lihat kalender');
?>
<?php if ($flash): ?><div class="admin-alert success"><?= e($flash) ?></div><?php endif; ?>
<?php if ($err): ?><div class="admin-alert error"><?= e($err) ?></div><?php endif; ?>
<form class="linmas-editor" method="post" action="<?= e(purl('admin/agenda.php')) ?>">
  <?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
  <div class="editor-title"><div><h2><?= $edit['id'] ? 'Ubah agenda' : 'Tambah agenda' ?></h2><p>Kolom bertanda wajib diisi: tanggal, nama kegiatan, dan satuan.</p></div></div>
  <div class="adm-2"><div><label for="tanggal">Tanggal</label><input type="date" id="tanggal" name="tanggal" required value="<?= e($edit['tanggal']) ?>"></div>
    <div><label for="jam">Waktu <small>(contoh: 08.00–11.00 WIB)</small></label><input id="jam" name="jam" maxlength="40" value="<?= e($edit['jam']) ?>"></div></div>
  <label for="judul">Nama kegiatan</label><input id="judul" name="judul" maxlength="200" required value="<?= e($edit['judul']) ?>">
  <div class="adm-2"><div><label for="lokasi">Lokasi</label><input id="lokasi" name="lokasi" maxlength="200" value="<?= e($edit['lokasi']) ?>"></div>
    <div><label for="unit">Satuan penyelenggara</label><select id="unit" name="unit"><?php foreach (AGENDA_UNIT as $k => $l): ?><option value="<?= $k ?>" <?= $edit['unit'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div></div>
  <label for="keterangan">Keterangan <small>(opsional)</small></label><textarea id="keterangan" name="keterangan" rows="3" maxlength="1500"><?= e((string)$edit['keterangan']) ?></textarea>
  <div class="editor-actions"><?php if ($edit['id']): ?><a class="visit-site secondary" href="<?= e(purl('admin/agenda.php')) ?>">Batal ubah</a><?php endif; ?><button type="submit" class="primary-submit"><?= $edit['id'] ? 'Simpan perubahan' : 'Tambah agenda' ?> <span>✓</span></button></div>
</form>
<section class="adm-list"><h2>Agenda terjadwal</h2>
<?php if (!$semua): ?><p class="adm-empty">Belum ada agenda. Tambahkan agenda pertama dengan formulir di atas.</p><?php else: ?>
<div class="adm-table"><table><thead><tr><th>Tanggal</th><th>Kegiatan</th><th>Satuan</th><th></th></tr></thead><tbody>
<?php foreach ($semua as $a): ?><tr<?= $a['tanggal'] < date('Y-m-d') ? ' class="lewat"' : '' ?>>
  <td><?= e(p_tgl($a['tanggal'])) ?><small><?= e($a['jam']) ?></small></td>
  <td><b><?= e($a['judul']) ?></b><small><?= e($a['lokasi']) ?></small></td>
  <td><?= e(AGENDA_UNIT[$a['unit']] ?? $a['unit']) ?></td>
  <td class="adm-act"><a href="<?= e(purl('admin/agenda.php?edit=' . (int)$a['id'])) ?>">Ubah</a>
    <form method="post" action="<?= e(purl('admin/agenda.php')) ?>" onsubmit="return confirm('Hapus agenda ini?')"><?= p_csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button type="submit">Hapus</button></form></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php adm_foot();
