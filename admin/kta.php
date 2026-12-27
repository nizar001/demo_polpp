<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/bagan.php';

const KTA_UNIT = ['satpolpp' => 'Satpol PP', 'damkar' => 'Damkar'];
$u = isset(KTA_UNIT[p_in('u', 'get')]) ? p_in('u', 'get') : 'satpolpp';
$cfg = kta_config();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        $u = isset(KTA_UNIT[p_in('u')]) ? p_in('u') : 'satpolpp';
        $c = $cfg[$u]; $def = kta_default()[$u]; $lama = [];
        foreach (['judul1', 'judul2', 'judul3'] as $k) $c[$k] = mb_strtoupper(mb_substr(p_in($k), 0, 80));
        $c['motto'] = mb_substr(p_in('motto'), 0, 160);
        $c['alamat'] = mb_substr(p_in('alamat'), 0, 200);
        foreach (array_keys(KTA_BARIS) as $k) $c['tampil'][$k] = isset($_POST['tampil'][$k]) ? 1 : 0;
        foreach (['logo_kiri' => ['png', 'jpg', 'jpeg', 'webp'], 'logo_kanan' => ['png', 'jpg', 'jpeg', 'webp'], 'latar' => ['jpg', 'jpeg', 'png', 'webp']] as $f => $ext) {
            if (isset($_POST['bawaan_' . $f])) { $lama[] = $c[$f]; $c[$f] = $def[$f]; continue; }
            $up = p_upload($f, 'satpolpp', 'uploads/kta', $ext, $f === 'latar' ? 5 : 2);
            if ($up) { $lama[] = $c[$f]; $c[$f] = $up['path']; }
        }
        $cfg[$u] = $c;
        $err = kta_simpan($cfg);
        if ($err !== '') throw new RuntimeException($err);
        foreach ($lama as $o) { if (str_starts_with($o, 'uploads/kta/') && ($f = adm_berkas_unit('satpolpp', $o))) @unlink($f); }
        portal_log('kartu-ubah', KTA_UNIT[$u]);
        adm_pesan('success', 'Kartu biodata ' . KTA_UNIT[$u] . ' disimpan.');
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Perubahan belum tersimpan. Coba lagi.'); }
    adm_kembali('admin/kta.php?u=' . $u);
}

$c = $cfg[$u];
$contoh = kta_kartu(['unit' => $u, 'nama' => 'Nama Anggota', 'nip' => '19900101 201501 1 001', 'tempat_lahir' => 'Majalengka', 'tgl_lahir' => '1990-01-01', 'status_nikah' => 'Menikah', 'foto' => ''], 'Jabatan Anggota');
adm_buka('Tampilan kartu', 'kta', $admin, 'Satuan', 'Atur judul, logo, foto latar kantor, motto, dan baris yang tampil pada kartu. Isi data tiap kartu (nama, foto, NIP, dan lain-lain) di menu Data kartu biodata.', '<a class="btn" href="' . e(purl('admin/kartu.php')) . '">Isi data kartu →</a>');
?>
<link rel="stylesheet" href="<?= e(purl('assets/kta.css')) ?>?v=1">
<div class="chips"><?php foreach (KTA_UNIT as $k => $n): ?><a class="chip<?= $u === $k ? ' on' : '' ?>" href="<?= e(purl('admin/kta.php?u=' . $k)) ?>"><?= e($n) ?></a><?php endforeach; ?></div>
<div class="kta-adm">
  <form method="post" enctype="multipart/form-data" class="kta-form"><?= p_csrf_field() ?><input type="hidden" name="u" value="<?= e($u) ?>">
    <fieldset><legend>Judul kartu</legend>
      <label>Baris 1 <input name="judul1" maxlength="80" value="<?= e($c['judul1']) ?>"></label>
      <label>Baris 2 <small>(huruf besar emas, boleh kosong)</small><input name="judul2" maxlength="80" value="<?= e($c['judul2']) ?>"></label>
      <label>Baris 3 <input name="judul3" maxlength="80" value="<?= e($c['judul3']) ?>"></label>
      <label>Motto di kaki kartu <input name="motto" maxlength="160" value="<?= e($c['motto']) ?>"></label>
    </fieldset>
    <fieldset><legend>Alamat kantor</legend>
      <label>Alamat yang tampil di kartu <small>(alamat instansi, bukan alamat rumah anggota)</small><input name="alamat" maxlength="200" value="<?= e($c['alamat']) ?>" placeholder="Kosong = pakai alamat di menu Kontak"></label>
    </fieldset>
    <fieldset><legend>Logo dan latar</legend>
      <?php foreach (['logo_kiri' => 'Lambang kiri (lambang kabupaten)', 'logo_kanan' => 'Logo kanan (logo satuan)', 'latar' => 'Foto latar (kantor)'] as $f => $lbl): $src = kta_url($c[$f]); ?>
      <div class="kta-up"><?php if ($src): ?><img src="<?= e($src) ?>" alt=""><?php endif; ?>
        <div><b><?= e($lbl) ?></b><input type="file" name="<?= e($f) ?>" accept="image/png,image/jpeg,image/webp"><label class="kta-ck"><input type="checkbox" name="bawaan_<?= e($f) ?>"> Kembalikan ke bawaan</label></div></div>
      <?php endforeach; ?>
    </fieldset>
    <fieldset><legend>Baris yang tampil</legend>
      <?php foreach (KTA_BARIS as $k => $lbl): ?><label class="kta-ck"><input type="checkbox" name="tampil[<?= e($k) ?>]"<?= !empty($c['tampil'][$k]) ? ' checked' : '' ?>> <?= e($lbl) ?></label><?php endforeach; ?>
      <small>Nama dan foto selalu tampil. Baris yang datanya belum diisi menampilkan tanda minus (-).</small>
    </fieldset>
    <button class="btn" type="submit">Simpan kartu <?= e(KTA_UNIT[$u]) ?></button>
  </form>
  <div class="kta-prev"><p>Pratinjau (data contoh)</p><div id="ktaPrev"></div></div>
</div>
<script src="<?= e(purl('assets/kta.js')) ?>?v=1"></script>
<script>document.getElementById('ktaPrev').appendChild(window.KTA.render(<?= json_encode($contoh, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>));</script>
<?php adm_tutup();
