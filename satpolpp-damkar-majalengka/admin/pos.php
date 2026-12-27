<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
$pdo = unit_pdo('damkar');

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        $do = p_in('do'); $id = (int)p_in('id');
        if ($do === 'hapus') {
            $st = $pdo->prepare('SELECT * FROM pos_damkar WHERE id=?'); $st->execute([$id]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r) throw new RuntimeException('Pos tidak ditemukan.');
            if (!adm_sampah_masuk('damkar', 'pos_damkar', (string)$r['nama'], $r)) throw new RuntimeException('Tempat sampah belum siap, pos tidak dihapus.');
            $pdo->prepare('DELETE FROM pos_damkar WHERE id=?')->execute([$id]);
            portal_log('pos-hapus', (string)$r['nama']);
            adm_pesan('success', 'Pos “' . $r['nama'] . '” dipindah ke Tempat sampah.');
        } else {
            $v = [mb_substr(p_in('nama'), 0, 120), mb_substr(p_in('alamat'), 0, 255) ?: null, mb_substr(p_in('kecamatan'), 0, 80) ?: null, mb_substr(p_in('telepon'), 0, 30) ?: null, mb_substr(p_in('jam'), 0, 50) ?: '24 Jam', max(1, min(999, (int)p_in('urut') ?: 99))];
            if ($v[0] === '') throw new RuntimeException('Nama pos wajib diisi.');
            if ($id > 0) { $pdo->prepare('UPDATE pos_damkar SET nama=?,alamat=?,kecamatan=?,telepon=?,jam=?,urut=? WHERE id=?')->execute([...$v, $id]); portal_log('pos-ubah', $v[0]); adm_pesan('success', 'Pos diperbarui.'); }
            else { $pdo->prepare('INSERT INTO pos_damkar (nama,alamat,kecamatan,telepon,jam,urut) VALUES (?,?,?,?,?,?)')->execute($v); portal_log('pos-tambah', $v[0]); adm_pesan('success', 'Pos ditambahkan.'); }
        }
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Perubahan belum tersimpan. Coba lagi.'); }
    adm_kembali('admin/pos.php');
}
$pos = $pdo ? unit_rows('damkar', 'SELECT * FROM pos_damkar ORDER BY urut, nama') : [];
adm_buka('Pos pemadam', 'pos', $admin, 'Damkar', 'Daftar pos dan nomor telepon yang tampil di halaman Layanan.', '<button class="btn" type="button" data-buka="baru">＋ Tambah pos</button>');
if (!$pdo): ?><div class="admin-alert error">Database Damkar belum tersambung. Buka <a href="<?= e(purl('admin/perbaiki.php')) ?>"><u>Cek dan perbaiki</u></a>.</div>
<?php elseif (!$pos): ?><div class="kosong"><b>Belum ada pos.</b>Tekan “Tambah pos” untuk mengisi yang pertama.</div>
<?php else: ?>
<div class="tbl-bungkus"><table class="tbl"><thead><tr><th>Pos</th><th>Kecamatan</th><th>Telepon</th><th>Jam</th><th></th></tr></thead><tbody>
<?php foreach ($pos as $p): ?><tr><td><b><?= e($p['nama']) ?></b><small><?= e((string)$p['alamat']) ?></small></td><td><?= e((string)$p['kecamatan']) ?></td><td><?= e((string)$p['telepon']) ?></td><td><?= e((string)$p['jam']) ?></td>
<td><div class="aksi-sel"><button class="btn line kecil" type="button" data-buka="ubah" data-r="<?= e(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>">Ubah</button>
<form method="post" onsubmit="return confirm('Pindahkan pos ini ke Tempat sampah?')"><?= p_csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn bahaya kecil">Hapus</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; if ($pdo): ?>
<dialog class="dlg" id="dlg"><form method="post"><?= p_csrf_field() ?><input type="hidden" name="do" value="simpan"><input type="hidden" name="id" id="f-id" value="0">
<h2 id="f-t">Tambah pos</h2><p class="bantu">Isi data yang benar dan sudah diverifikasi petugas.</p>
<label for="f-nama">Nama pos <i>*</i></label><input type="text" id="f-nama" name="nama" required maxlength="120">
<label for="f-alamat">Alamat</label><input type="text" id="f-alamat" name="alamat" maxlength="255">
<div class="baris"><div><label for="f-kec">Kecamatan</label><input type="text" id="f-kec" name="kecamatan" maxlength="80"></div><div><label for="f-tel">Telepon</label><input type="text" id="f-tel" name="telepon" maxlength="30"></div></div>
<div class="baris"><div><label for="f-jam">Jam layanan</label><input type="text" id="f-jam" name="jam" maxlength="50" value="24 Jam"></div><div><label for="f-urut">Urutan tampil</label><input type="number" id="f-urut" name="urut" min="1" max="999" value="99"></div></div>
<div class="aksi"><button class="btn line" type="button" data-tutup>Batal</button><button class="btn" type="submit">Simpan</button></div></form></dialog>
<script>(function(){var d=document.getElementById('dlg'),$=function(i){return document.getElementById(i)},m={id:'f-id',nama:'f-nama',alamat:'f-alamat',kecamatan:'f-kec',telepon:'f-tel',jam:'f-jam',urut:'f-urut'};
document.querySelectorAll('[data-buka]').forEach(function(b){b.addEventListener('click',function(){var u=b.dataset.buka==='ubah',r=u?JSON.parse(b.dataset.r):{id:0,nama:'',alamat:'',kecamatan:'',telepon:'',jam:'24 Jam',urut:99};
for(var k in m)$(m[k]).value=r[k]==null?'':r[k];$('f-t').textContent=u?'Ubah pos':'Tambah pos';d.showModal();$('f-nama').focus()})});
d.querySelectorAll('[data-tutup]').forEach(function(b){b.addEventListener('click',function(){d.close()})});d.addEventListener('click',function(e){if(e.target===d)d.close()})})();</script>
<?php endif; adm_tutup();
