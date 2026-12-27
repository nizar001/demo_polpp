<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/konten.php';
require_once __DIR__ . '/../portal/ppid-data.php';
$pdo = konten_pdo();

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir atau berkas terlalu besar. Muat ulang halaman.');
        $do = p_in('do'); $id = (int)p_in('id');
        if ($do === 'hapus' || $do === 'pulihkan') {
            $pdo->prepare('UPDATE portal_konten SET dihapus=? WHERE id=?')->execute([$do === 'hapus' ? 1 : 0, $id]);
            portal_log('konten-' . $do, '#' . $id);
            adm_pesan('success', $do === 'hapus' ? 'Dipindah ke daftar terhapus. Bisa dipulihkan di bawah.' : 'Dipulihkan.');
        } elseif ($do === 'video' || $do === 'sosmed') {
            $judul = mb_substr(p_in('judul'), 0, 200); $url = p_in('url');
            if ($judul === '') throw new RuntimeException('Judul wajib diisi.');
            if (!url_aman($url) || mb_strlen($url) > 500) throw new RuntimeException('Tautan harus diawali https://');
            if ($do === 'video' && youtube_id($url) === '') throw new RuntimeException('Tautan bukan video YouTube.');
            $gambar = '';
            if ($do === 'sosmed') {
                $up = p_upload('gambar', 'satpolpp', 'uploads/sosmed', ['jpg', 'jpeg', 'png', 'webp'], 2);
                if (!$up) throw new RuntimeException('Pilih gambar.');
                $gambar = $up['path'];
            }
            $pdo->prepare('INSERT INTO portal_konten (jenis,judul,isi,url,gambar,dibuat) VALUES (?,?,?,?,?,?)')->execute([$do, $judul, mb_substr((string)($_POST['isi'] ?? ''), 0, 5000), $url, $gambar, date('Y-m-d H:i:s')]);
            portal_log('konten-tambah', $do . ': ' . $judul);
            adm_pesan('success', 'Diterbitkan.');
        } elseif ($do === 'ppid') {
            $kv = [];
            foreach (['sejarah', 'makna', 'warna', 'makna_pp', 'makna_linmas'] as $k) $kv['ppid_' . $k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 8000);
            if (!portal_setting_save($kv)) throw new RuntimeException('Teks profil belum tersimpan.');
            portal_log('ppid-ubah'); adm_pesan('success', 'Teks profil disimpan.');
        }
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Perubahan belum tersimpan.'); }
    adm_kembali('admin/konten.php');
}
$sp = unit_settings('satpolpp');
adm_buka('Sosmed, video, dan profil', 'konten', $admin, 'Konten', 'Isi beranda media sosial, halaman Publikasi Video, dan halaman Logo dan Sejarah.');
if (!$pdo): ?><div class="admin-alert error">Penyimpanan belum tersambung.</div><?php adm_tutup(); exit; endif; ?>
<style>.fk{display:grid;gap:10px;max-width:720px;margin:0 0 34px}.fk label{font-weight:700;font-size:14px}.fk input,.fk textarea{width:100%;font:inherit;padding:11px 13px;border-radius:12px;border:1px solid var(--line);background:transparent;color:inherit}.fk textarea{min-height:100px}.fk .btn{justify-self:start}</style>
<?php foreach (['sosmed' => 'Konten media sosial', 'video' => 'Publikasi video'] as $j => $n): ?>
<h2><?= e($n) ?></h2>
<form class="fk" method="post" enctype="multipart/form-data"><?= p_csrf_field() ?><input type="hidden" name="do" value="<?= $j ?>">
  <label>Judul<input name="judul" required maxlength="200"></label>
  <label><?= $j === 'video' ? 'Tautan YouTube' : 'Tautan unggahan (https://...)' ?><input name="url" type="url" required></label>
  <?php if ($j === 'sosmed'): ?><label>Gambar (maksimal 2 MB)<input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp" required></label>
  <?php else: ?><label>Keterangan<textarea name="isi" maxlength="5000"></textarea></label><?php endif; ?>
  <button class="btn">Terbitkan</button>
</form>
<div class="tbl-bungkus"><table class="tbl"><tbody>
<?php foreach (array_merge(konten_list($j), konten_list($j, 20, true)) as $r): ?>
<tr><td><b><?= e($r['judul']) ?></b><small><?= e(substr($r['dibuat'], 0, 10)) ?><?= $r['dihapus'] ? ', terhapus' : '' ?></small></td>
<td><form method="post"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn kecil <?= $r['dihapus'] ? 'line' : 'bahaya' ?>" name="do" value="<?= $r['dihapus'] ? 'pulihkan' : 'hapus' ?>"><?= $r['dihapus'] ? 'Pulihkan' : 'Hapus' ?></button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endforeach; ?>
<h2 style="margin-top:34px">Teks Logo dan Sejarah</h2>
<form class="fk" method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="ppid">
  <?php foreach (['sejarah' => 'Sejarah (dari dokumen resmi)', 'makna' => 'Makna elemen logo Damkar (satu baris per unsur, format "Unsur: makna")', 'warna' => 'Makna warna (satu baris per warna, format "Warna: makna")', 'makna_pp' => 'Makna lambang Satpol PP (format "Unsur: makna")', 'makna_linmas' => 'Makna lambang Satlinmas (format "Unsur: makna")'] as $k => $n): ?>
  <label><?= e($n) ?><textarea name="<?= $k ?>" maxlength="8000"><?= e(trim((string)($sp['ppid_' . $k] ?? '')) ?: PPID_BAKU[$k]) ?></textarea></label>
  <?php endforeach; ?>
  <p>Tugas dan Fungsi serta visi-misi diubah lewat menu pengaturan yang sudah ada.</p>
  <button class="btn">Simpan teks profil</button>
</form>
<?php adm_tutup();
