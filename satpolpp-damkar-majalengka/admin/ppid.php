<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/dokumen.php';
$pdo = dok_pdo();

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir atau berkas terlalu besar. Muat ulang halaman.');
        $do = p_in('do'); $id = (int)p_in('id');
        if ($do === 'hapus' || $do === 'pulihkan') {
            $pdo->prepare('UPDATE portal_dokumen SET dihapus=? WHERE id=?')->execute([$do === 'hapus' ? 1 : 0, $id]);
            portal_log('dokumen-' . $do, '#' . $id);
            adm_pesan('success', $do === 'hapus' ? 'Dipindah ke daftar terhapus. Bisa dipulihkan di bawah.' : 'Dipulihkan.');
        } elseif ($do === 'tambah') {
            $judul = mb_substr(p_in('judul'), 0, 200); $kat = p_in('kategori'); $tahun = (int)p_in('tahun');
            if ($judul === '' || !isset(DOK_KATEGORI[$kat]) || $tahun < 1945 || $tahun > (int)date('Y') + 1) throw new RuntimeException('Isi judul, kategori, dan tahun dengan benar.');
            $berkas = ''; $ukuran = 0;
            if ($kat !== 'dikecualikan') {
                $f = $_FILES['berkas'] ?? null;
                if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Pilih berkas PDF (maksimal 8 MB).');
                if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') throw new RuntimeException('Berkas bukan PDF.');
                $ukuran = (int)$f['size'];
                $berkas = p_upload('berkas', 'portal', 'data/dokumen', ['pdf'], 8)['path'];
            }
            $pdo->prepare('INSERT INTO portal_dokumen (judul,kategori,tahun,ringkas,berkas,ukuran,dibuat) VALUES (?,?,?,?,?,?,?)')
                ->execute([$judul, $kat, $tahun, mb_substr(trim(p_in('ringkas')), 0, 2000), $berkas, $ukuran, date('Y-m-d H:i:s')]);
            portal_log('dokumen-tambah', $judul);
            adm_pesan('success', '"' . $judul . '" sudah terbit di halaman PPID.');
        } elseif ($do === 'teks') {
            $kv = [];
            foreach (['profil', 'faq', 'wa'] as $k) $kv['ppid_' . $k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 8000);
            if (!portal_setting_save($kv)) throw new RuntimeException('Teks PPID belum tersimpan.');
            portal_log('ppid-ubah'); adm_pesan('success', 'Teks PPID disimpan.');
        }
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Perubahan belum tersimpan.'); }
    adm_kembali('admin/ppid.php');
}
$sp = unit_settings('satpolpp');
adm_buka('Dokumen PPID', 'ppid', $admin, 'Konten', 'Unggah dokumen informasi publik dan atur teks halaman PPID.');
if (!$pdo): ?><div class="admin-alert error">Penyimpanan belum tersambung.</div><?php adm_tutup(); exit; endif; ?>
<style>.fk{display:grid;gap:10px;max-width:720px;margin:0 0 34px}.fk label{font-weight:700;font-size:14px;display:grid;gap:5px}.fk input,.fk textarea,.fk select{width:100%;font:inherit;padding:11px 13px;border-radius:12px;border:1px solid var(--line);background:transparent;color:inherit}.fk textarea{min-height:90px}.fk .btn{justify-self:start}</style>
<h2>Unggah dokumen</h2>
<form class="fk" method="post" enctype="multipart/form-data"><?= p_csrf_field() ?><input type="hidden" name="do" value="tambah">
  <label>Judul<input name="judul" required maxlength="200"></label>
  <label>Kategori<select name="kategori"><?php foreach (DOK_KATEGORI as $k => [$n]): ?><option value="<?= $k ?>"><?= e($n) ?></option><?php endforeach; ?></select></label>
  <label>Tahun<input name="tahun" type="number" required min="1945" max="<?= date('Y') + 1 ?>" value="<?= date('Y') ?>"></label>
  <label>Ringkasan (boleh kosong)<textarea name="ringkas" maxlength="2000"></textarea></label>
  <label>Berkas PDF, maksimal 8 MB<input name="berkas" type="file" accept="application/pdf"></label>
  <p>Dokumen yang diunggah langsung bisa diunduh siapa saja. Pastikan tidak memuat data pribadi. Kategori "Dikecualikan" hanya menampilkan judul; berkasnya tidak disimpan.</p>
  <button class="btn">Terbitkan dokumen</button>
</form>
<?php foreach ([false => 'Dokumen terbit', true => 'Terhapus'] as $hapus => $judul): [$rows] = dok_cari('', '', 'baru', 500, 1, (bool)$hapus); if ($hapus && !$rows) continue; ?>
<h2><?= $judul ?></h2>
<?php if (!$rows): ?><div class="kosong"><b>Belum ada dokumen.</b>Unggah dokumen pertama lewat formulir di atas.</div><?php else: ?>
<div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Judul</th><th>Kategori</th><th>Tahun</th><th>Diunduh</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['judul']) ?></td><td><?= e(DOK_KATEGORI[$r['kategori']][0]) ?></td><td><?= (int)$r['tahun'] ?></td><td><?= (int)$r['diunduh'] ?></td>
<td><form method="post"><?= p_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn line kecil" name="do" value="<?= $hapus ? 'pulihkan' : 'hapus' ?>"><?= $hapus ? 'Pulihkan' : 'Hapus' ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; endforeach; ?>
<h2 style="margin-top:34px">Teks halaman PPID</h2>
<form class="fk" method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="teks">
  <label>Profil dan petugas PPID<textarea name="profil" maxlength="8000"><?= e((string)($sp['ppid_profil'] ?? '')) ?></textarea></label>
  <label>Tanya jawab (satu baris: Pertanyaan|Jawaban). Kosong memakai bawaan.<textarea name="faq" maxlength="8000"><?= e((string)($sp['ppid_faq'] ?? '')) ?></textarea></label>
  <label>Nomor WhatsApp PPID. Kosong memakai nomor Satpol PP.<input name="wa" inputmode="numeric" maxlength="20" value="<?= e((string)($sp['ppid_wa'] ?? '')) ?>"></label>
  <button class="btn">Simpan teks PPID</button>
</form>
<?php adm_tutup();
