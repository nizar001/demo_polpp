<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$u = require_login('operator', 'pimpinan');
$canEdit = can('operator');
$act = get('act'); $id = (int)get('id');

/* ---------- Ekspor Excel ---------- */
if (get('export') === '1') {
    $rows = [['NIP', 'Nama', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Pangkat/Golongan', 'Jabatan', 'Bidang', 'Status', 'Pendidikan', 'Telepon', 'Alamat']];
    foreach (rows('SELECT * FROM personel WHERE aktif=1 ORDER BY urutan, nama') as $r) $rows[] = [$r['nip'], $r['nama'], $r['jk'], $r['tempat_lahir'], $r['tgl_lahir'], $r['pangkat'], $r['jabatan'], $r['bidang'], $r['status'], $r['pendidikan'], $r['telp'], $r['alamat']];
    log_act('Ekspor personel', (count($rows) - 1) . ' data');
    send_temp_file(xlsx_write($rows, 'Personel'), 'Data_Personel_' . date('Ymd') . '.xlsx');
}

if (is_post() && $canEdit) {
    csrf_check();
    try {
        $do = post('do');
        if ($do === 'simpan') {
            $pid = (int)post('id');
            if (post('nama') === '') throw new RuntimeException('Nama wajib diisi.');
            $d = ['nip' => post('nip'), 'nama' => post('nama'), 'jk' => post('jk'), 'tempat_lahir' => post('tempat_lahir'), 'tgl_lahir' => post('tgl_lahir') ?: null, 'pangkat' => post('pangkat'),
                'jabatan' => post('jabatan'), 'bidang' => post('bidang'), 'status' => post('status', 'PNS'), 'pendidikan' => post('pendidikan'), 'telp' => post('telp'), 'alamat' => post('alamat'),
                'tampil' => post('tampil') === '1' ? 1 : 0, 'aktif' => post('aktif') === '0' ? 0 : 1, 'urutan' => (int)post('urutan')];
            $old = $pid ? row('SELECT * FROM personel WHERE id=?', [$pid]) : null;
            $up = save_upload('foto', 'foto', ['jpg', 'jpeg', 'png', 'webp'], 3);
            if ($up) { if ($old) delete_file($old['foto']); $d['foto'] = $up['path']; }
            if ($old) { update('personel', $pid, $d); log_act('Ubah personel', $d['nama']); }
            else { insert('personel', $d + ['created_at' => now()]); log_act('Tambah personel', $d['nama']); }
            flash('success', 'Data personel disimpan.'); redirect('admin/personel.php');
        }
        if ($do === 'hapus') {
            $r = row('SELECT * FROM personel WHERE id=?', [(int)post('id')]);
            if ($r) { delete_file($r['foto']); q('DELETE FROM personel WHERE id=?', [$r['id']]); log_act('Hapus personel', $r['nama']); flash('success', 'Data personel dihapus.'); }
            redirect('admin/personel.php');
        }
        if ($do === 'import') {
            if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Pilih berkas Excel (.xlsx) atau CSV.');
            $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx', 'csv'], true)) throw new RuntimeException('Gunakan berkas .xlsx atau .csv.');
            $t = read_table_file($_FILES['file']['tmp_name'], $ext); $n = 0;
            $pick = fn(array $r, array $keys) => (function () use ($r, $keys) { foreach ($keys as $k) if (isset($r[$k]) && $r[$k] !== '') return $r[$k]; return ''; })();
            foreach ($t['data'] as $r) {
                $nama = $pick($r, ['nama', 'nama_lengkap']); if ($nama === '') continue;
                $nip = $pick($r, ['nip']);
                if ($nip !== '' && val('SELECT 1 FROM personel WHERE nip=?', [$nip])) continue;
                $tl = $pick($r, ['tanggal_lahir', 'tgl_lahir']); $ts = $tl ? strtotime($tl) : false;
                insert('personel', ['nip' => $nip, 'nama' => $nama, 'jk' => $pick($r, ['jenis_kelamin', 'jk']), 'tempat_lahir' => $pick($r, ['tempat_lahir']), 'tgl_lahir' => $ts ? date('Y-m-d', $ts) : null,
                    'pangkat' => $pick($r, ['pangkat_golongan', 'pangkat', 'golongan']), 'jabatan' => $pick($r, ['jabatan']), 'bidang' => $pick($r, ['bidang', 'seksi']), 'status' => $pick($r, ['status']) ?: 'PNS',
                    'pendidikan' => $pick($r, ['pendidikan']), 'telp' => $pick($r, ['telepon', 'telp', 'no_hp', 'hp']), 'alamat' => $pick($r, ['alamat']), 'tampil' => 0, 'aktif' => 1, 'urutan' => 99, 'created_at' => now()]);
                $n++;
            }
            log_act('Impor personel', "$n data");
            flash('success', "$n personel berhasil diimpor.");
            redirect('admin/personel.php');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); $act = $do === 'simpan' ? 'form' : ''; $id = (int)post('id'); }
}

if ($act === 'form' && $canEdit) {
    $r = $id ? row('SELECT * FROM personel WHERE id=?', [$id]) : null;
    $v = fn(string $k, string $d = '') => e($_POST[$k] ?? ($r[$k] ?? $d));
    admin_header($r ? 'Ubah Personel' : 'Tambah Personel', 'personel.php');
    page_head($r ? 'Ubah data personel' : 'Tambah personel', 'Data biodata personel Satpol PP.', '<a class="btn btn-ghost" href="' . e(url('admin/personel.php')) . '">&larr; Kembali</a>');
    ?>
<form method="post" enctype="multipart/form-data" class="card form" style="max-width:920px"><?= csrf_field() ?><input type="hidden" name="do" value="simpan"><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="grid2">
    <div class="field"><label class="lbl">Nama lengkap <span class="req">*</span></label><input class="inp" name="nama" required value="<?= $v('nama') ?>"></div>
    <div class="field"><label class="lbl">NIP / NRK</label><input class="inp" name="nip" value="<?= $v('nip') ?>"></div>
    <div class="field"><label class="lbl">Jenis kelamin</label><select class="inp" name="jk"><?= opt_list(['Laki-laki', 'Perempuan'], $_POST['jk'] ?? ($r['jk'] ?? 'Laki-laki')) ?></select></div>
    <div class="field"><label class="lbl">Status kepegawaian</label><select class="inp" name="status"><?= opt_list(['PNS', 'PPPK', 'Non-ASN / Honorer'], $_POST['status'] ?? ($r['status'] ?? 'PNS')) ?></select></div>
    <div class="field"><label class="lbl">Tempat lahir</label><input class="inp" name="tempat_lahir" value="<?= $v('tempat_lahir') ?>"></div>
    <div class="field"><label class="lbl">Tanggal lahir</label><input class="inp" type="date" name="tgl_lahir" value="<?= $v('tgl_lahir') ?>"></div>
    <div class="field"><label class="lbl">Pangkat / golongan</label><input class="inp" name="pangkat" value="<?= $v('pangkat') ?>"></div>
    <div class="field"><label class="lbl">Jabatan</label><input class="inp" name="jabatan" value="<?= $v('jabatan') ?>"></div>
    <div class="field"><label class="lbl">Bidang / seksi</label><input class="inp" name="bidang" value="<?= $v('bidang') ?>"></div>
    <div class="field"><label class="lbl">Pendidikan terakhir</label><input class="inp" name="pendidikan" value="<?= $v('pendidikan') ?>"></div>
    <div class="field"><label class="lbl">Telepon / WhatsApp</label><input class="inp" name="telp" value="<?= $v('telp') ?>"></div>
    <div class="field"><label class="lbl">Foto <small>(maks 3 MB)</small></label><input class="inp" type="file" name="foto" accept="image/jpeg,image/png,image/webp"><?php if (!empty($r['foto'])): ?><img class="up-prev" style="margin-top:8px;width:80px" src="<?= e(url($r['foto'])) ?>" alt=""><?php endif; ?></div>
    <div class="field span2"><label class="lbl">Alamat</label><textarea class="inp" name="alamat" rows="2"><?= $v('alamat') ?></textarea></div>
    <div class="field"><label class="lbl">Urutan tampil di website</label><input class="inp" type="number" name="urutan" value="<?= $v('urutan', '99') ?>"></div>
    <div class="field" style="align-self:end"><label class="check"><input type="checkbox" name="tampil" value="1" <?= ($_POST ? isset($_POST['tampil']) : ($r['tampil'] ?? 0)) ? 'checked' : '' ?>> Tampilkan di halaman Profil website</label>
      <label class="check" style="margin-top:6px"><input type="checkbox" name="aktif" value="1" <?= ($_POST ? isset($_POST['aktif']) : ($r['aktif'] ?? 1)) ? 'checked' : '' ?>> Personel aktif</label></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary"><?= icon('save', 16) ?> Simpan</button><a class="btn btn-ghost" href="<?= e(url('admin/personel.php')) ?>">Batal</a></div>
</form>
    <?php admin_footer(); exit;
}

$qv = get('q'); $bd = get('bidang');
$w = ['1=1']; $p = [];
if ($qv !== '') { $w[] = '(nama LIKE ? OR nip LIKE ? OR jabatan LIKE ?)'; array_push($p, "%$qv%", "%$qv%", "%$qv%"); }
if ($bd !== '') { $w[] = 'bidang=?'; $p[] = $bd; }
$pg = paginate('personel WHERE ' . implode(' AND ', $w), $p, 15, '*', 'ORDER BY aktif DESC, urutan, nama');
$bidList = array_column(rows("SELECT DISTINCT bidang FROM personel WHERE bidang<>'' ORDER BY bidang"), 'bidang');
admin_header('Personel', 'personel.php');
page_head('Biodata personel', 'Data anggota Satpol PP Kabupaten Majalengka.',
    '<a class="btn btn-ghost" href="?export=1">' . icon('download', 16) . ' Ekspor Excel</a>' . ($canEdit ? '<button class="btn btn-ghost" data-open="imp-modal">' . icon('upload', 16) . ' Impor Excel</button><a class="btn btn-primary" href="' . e(url('admin/personel.php?act=form')) . '">' . icon('plus', 16) . ' Tambah</a>' : ''));
?>
<form class="filters" method="get"><div class="search grow"><?= icon('search', 16) ?><input type="search" name="q" placeholder="Cari nama, NIP, jabatan…" value="<?= e($qv) ?>"></div>
  <select class="inp" name="bidang" data-auto><option value="">Semua bidang</option><?= opt_list($bidList, $bd) ?></select><button class="btn btn-ghost">Cari</button></form>
<div class="card p0">
<?php if (!$pg['rows']): ?><div class="empty"><div class="empty-ic"><?= icon('users', 32) ?></div><h2>Belum ada data personel</h2><p>Tambahkan satu per satu, atau impor sekaligus dari Excel.</p><?php if ($canEdit): ?><a class="btn btn-primary" href="<?= e(url('admin/personel.php?act=form')) ?>"><?= icon('plus', 16) ?> Tambah personel</a><?php endif; ?></div>
<?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Personel</th><th>Jabatan</th><th>Bidang</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?><tr style="<?= $r['aktif'] ? '' : 'opacity:.55' ?>"><td><div class="row-flex" style="flex-wrap:nowrap"><?= avatar($r['foto'], $r['nama'], 40) ?><div><div class="t-main"><?= e($r['nama']) ?></div><div class="t-sub"><?= e($r['nip'] ?: '-') ?></div></div></div></td>
  <td><?= e($r['jabatan'] ?: '-') ?><div class="t-sub"><?= e($r['pangkat']) ?></div></td><td><?= e($r['bidang'] ?: '-') ?></td><td><?= badge($r['status'], 'blue') ?> <?= $r['tampil'] ? '<span class="badge b-green" title="Tampil di profil website">Web</span>' : '' ?></td>
  <td><div class="row-actions"><?php if ($canEdit): ?><a class="ibtn" title="Ubah" href="<?= e(url('admin/personel.php?act=form&id=' . $r['id'])) ?>"><?= icon('edit', 16) ?></a>
    <form method="post" data-confirm="Hapus data <?= e($r['nama']) ?>?" data-cyes="Ya, hapus" style="display:inline"><?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="ibtn danger" title="Hapus"><?= icon('trash', 16) ?></button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php if ($canEdit): ?><dialog id="imp-modal" class="modal"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="import">
  <div class="modal-h"><h3><?= icon('upload', 20) ?> Impor personel dari Excel</h3><button type="button" class="icon-btn" onclick="this.closest('dialog').close()"><?= icon('x', 18) ?></button></div>
  <div class="modal-b"><p class="muted" style="margin-top:0">Baris pertama berisi judul kolom: <code>Nama</code>, <code>NIP</code>, <code>Jenis Kelamin</code>, <code>Tempat Lahir</code>, <code>Tanggal Lahir</code>, <code>Pangkat</code>, <code>Jabatan</code>, <code>Bidang</code>, <code>Status</code>, <code>Pendidikan</code>, <code>Telepon</code>, <code>Alamat</code>. Tip: tombol <b>Ekspor Excel</b> menghasilkan format yang sama. NIP yang sudah ada dilewati.</p>
    <label class="drop"><input type="file" name="file" accept=".xlsx,.csv" required><?= icon('table', 22) ?><br><b>Pilih berkas</b><span class="fn"></span></label></div>
  <div class="modal-f"><button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Batal</button><button class="btn btn-primary">Impor</button></div></form></dialog><?php endif; ?>
<?php admin_footer();
