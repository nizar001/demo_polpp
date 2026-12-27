<?php
declare(strict_types=1);
/**
 * Admin > Data kartu biodata (CRUD).
 * Satu kotak di bagan = satu kartu. Tambah, lihat, ubah, hapus. Kartu yang belum diisi tetap bisa dibuka di halaman publik
 * (berisi jabatan saja), jadi tidak ada kotak yang mati saat diklik.
 */
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';
require_once __DIR__ . '/../portal/bagan.php';

const KARTU_SATUAN = ['satpolpp' => 'Satpol PP', 'damkar' => 'Damkar'];

/* ---------- data dasar ---------- */
$bagan = bagan_data();
$kotak = [];                      // id => node (hanya kotak yang bisa membuka kartu)
foreach ($bagan['node'] as $n) if (in_array($n['tipe'], KARTU_TIPE, true)) $kotak[$n['id']] = $n;
uasort($kotak, static fn($a, $b) => [$a['y'], $a['x']] <=> [$b['y'], $b['x']]);
$semua = kartu_semua();

function kartu_hapus_foto(?string $rel): void {
    $rel = (string)$rel;
    if (!str_starts_with($rel, 'uploads/kartu/')) return;
    if ($f = adm_berkas_unit('satpolpp', $rel)) @unlink($f);
}

/* ---------- simpan / hapus ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $node = p_in('node');
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        if (!isset($kotak[$node])) throw new RuntimeException('Kotak bagan tidak ditemukan. Mungkin sudah dihapus dari struktur.');
        $do = p_in('do');
        $lama = $semua[$node] ?? null;

        if ($do === 'hapus') {
            if ($lama) {
                unset($semua[$node]);
                $err = kartu_simpan($semua);
                if ($err !== '') throw new RuntimeException($err);
                kartu_hapus_foto($lama['foto']);
                portal_log('kartu-hapus', $kotak[$node]['jabatan']);
            }
            adm_pesan('success', 'Kartu "' . $kotak[$node]['jabatan'] . '" dihapus. Kotak tetap bisa diklik dan menampilkan kartu kosong.');
            adm_kembali('admin/kartu.php');
        }

        $nama = kartu_str(p_in('nama'), 120);
        if ($nama === '') throw new RuntimeException('Nama lengkap wajib diisi.');
        $r = [
            'unit' => p_in('unit') === 'damkar' ? 'damkar' : 'satpolpp',
            'nama' => $nama, 'nip' => p_in('nip'), 'tempat_lahir' => p_in('tempat_lahir'), 'tgl_lahir' => p_in('tgl_lahir'),
            'status_nikah' => p_in('status_nikah'), 'alamat' => p_in('alamat'), 'jabatan' => p_in('jabatan'),
            'foto' => $lama['foto'] ?? '',
        ];
        $up = p_upload('foto', 'satpolpp', 'uploads/kartu', ['jpg', 'jpeg', 'png', 'webp'], 3);
        if ($up) $r['foto'] = $up['path'];
        elseif (isset($_POST['hapus_foto'])) $r['foto'] = '';
        $bersih = kartu_bersih($node, $r);
        $semua[$node] = $bersih;
        $err = kartu_simpan($semua);
        if ($err !== '') throw new RuntimeException($err);
        if ($lama && $lama['foto'] !== '' && $lama['foto'] !== $bersih['foto']) kartu_hapus_foto($lama['foto']);
        portal_log($lama ? 'kartu-ubah' : 'kartu-tambah', $kotak[$node]['jabatan'] . ' - ' . $nama);
        adm_pesan('success', 'Kartu "' . $kotak[$node]['jabatan'] . '" disimpan. Klik kotaknya di halaman Struktur Organisasi untuk melihat hasilnya.');
        adm_kembali('admin/kartu.php');
    } catch (RuntimeException $e) {
        adm_pesan('error', $e->getMessage());
    } catch (Throwable $e) {
        adm_pesan('error', 'Perubahan belum tersimpan. Coba lagi.');
    }
    adm_kembali('admin/kartu.php' . (isset($kotak[$node]) ? '?aksi=ubah&node=' . rawurlencode($node) : ''));
}

/* ---------- tampilan ---------- */
$aksi = p_in('aksi', 'get');
$pilih = p_in('node', 'get');
$mode = in_array($aksi, ['baru', 'ubah'], true) ? $aksi : '';
if ($mode === 'ubah' && !isset($kotak[$pilih])) $mode = '';
$kosongSemua = array_values(array_filter(array_keys($kotak), static fn($id) => !isset($semua[$id])));
if ($mode === 'baru' && $pilih !== '' && !isset($kotak[$pilih])) $pilih = '';
if ($mode === 'baru' && $pilih === '' && $kosongSemua) $pilih = $kosongSemua[0];

$judulHal = 'Data kartu biodata';
$tombol = '<a class="btn" href="' . e(purl('admin/kartu.php?aksi=baru')) . '">＋ Tambah kartu</a>';
adm_buka($judulHal, 'kartu', $admin, 'Satuan', 'Satu kotak di bagan struktur = satu kartu. Isi, ubah, atau hapus kartu di sini. Foto latar kartu memakai foto kantor, diatur di menu Tampilan kartu.', $mode === '' ? $tombol : '');
?>
<link rel="stylesheet" href="<?= e(purl('assets/kta.css')) ?>?v=2">
<link rel="stylesheet" href="<?= e(purl('admin/assets/kartu.css')) ?>?v=1">
<script src="<?= e(purl('assets/kta.js')) ?>?v=2"></script>
<?php if ($mode !== ''):
    /* ================= FORMULIR TAMBAH / UBAH ================= */
    $ada = $mode === 'ubah';
    $v = $semua[$pilih] ?? ['unit' => kartu_unit_kotak($bagan, $pilih), 'nama' => '', 'nip' => '', 'tempat_lahir' => '', 'tgl_lahir' => '', 'status_nikah' => '', 'alamat' => '', 'jabatan' => '', 'foto' => ''];
    // Salin dari Data personel (isi awal saja, tetap bisa diubah sebelum disimpan)
    $orang = bagan_orang_lengkap();
    $dari = p_in('dari', 'get');
    foreach ($orang as $o) {
        if ($dari === $o['unit'] . ':' . $o['id']) {
            $v['nama'] = (string)$o['nama']; $v['nip'] = (string)($o['nip'] ?? ''); $v['tempat_lahir'] = (string)($o['tempat_lahir'] ?? '');
            $v['tgl_lahir'] = (string)($o['tgl_lahir'] ?? ''); if (str_starts_with($v['tgl_lahir'], '0000')) $v['tgl_lahir'] = '';
            $v['status_nikah'] = (string)($o['status_nikah'] ?? ''); $v['unit'] = $o['unit'];
            if (!empty($o['foto']) && $v['foto'] === '') $v['salin_foto'] = p_foto($o['unit'], (string)$o['foto']);
        }
    }
    $jabNode = $pilih !== '' ? (string)$kotak[$pilih]['jabatan'] : '';
    $fotoUrl = $v['foto'] !== '' ? p_img('satpolpp', $v['foto']) : '';
    $basis = [];
    foreach (KARTU_SATUAN as $uu => $_) {
        $b = kta_kartu(['unit' => $uu, 'nama' => '', 'foto' => ''], '');
        $c = kta_config()[$uu];
        $basis[$uu] = ['tema' => $b['tema'], 'j1' => $b['j1'], 'j2' => $b['j2'], 'j3' => $b['j3'], 'logo_kiri' => $b['logo_kiri'], 'logo_kanan' => $b['logo_kanan'], 'latar' => $b['latar'], 'motto' => $b['motto'], 'tampil' => $c['tampil'], 'alamat' => kta_alamat_kantor($uu)];
    }
    $flag = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<p><a class="btn line kecil" href="<?= e(purl('admin/kartu.php')) ?>">← Kembali ke daftar kartu</a></p>
<div class="kta-adm">
  <form method="post" enctype="multipart/form-data" class="kta-form" id="kartuForm" autocomplete="off"><?= p_csrf_field() ?>
    <input type="hidden" name="do" value="simpan">
    <fieldset><legend><?= $ada ? 'Ubah kartu' : 'Tambah kartu' ?></legend>
      <?php if ($ada): ?>
        <input type="hidden" name="node" value="<?= e($pilih) ?>">
        <label>Kotak bagan<input type="text" value="<?= e($jabNode) ?>" disabled></label>
      <?php else: ?>
        <?php if (!$kosongSemua): ?><p class="kartu-info">Semua kotak sudah punya kartu. Ubah kartu yang ada dari daftar.</p><?php endif; ?>
        <label for="fNode">Kotak bagan <small>(pilih kotak yang kartunya mau dibuat)</small></label>
        <select name="node" id="fNode" required onchange="location.href='<?= e(purl('admin/kartu.php')) ?>?aksi=baru&node='+encodeURIComponent(this.value)">
          <?php foreach ($kosongSemua as $id): ?><option value="<?= e($id) ?>"<?= $id === $pilih ? ' selected' : '' ?>><?= e($kotak[$id]['jabatan'] !== '' ? $kotak[$id]['jabatan'] : $id) ?></option><?php endforeach; ?>
        </select>
      <?php endif; ?>
      <?php if ($orang): ?>
        <label for="fDari">Isi cepat dari Data personel <small>(opsional, data tetap bisa diubah sebelum disimpan)</small></label>
        <select id="fDari" onchange="location.href='<?= e(purl('admin/kartu.php')) ?>?aksi=<?= e($mode) ?>&node=<?= e(rawurlencode($pilih)) ?>&dari='+encodeURIComponent(this.value)">
          <option value="">— pilih anggota —</option>
          <?php foreach ($orang as $o): ?><option value="<?= e($o['unit'] . ':' . $o['id']) ?>"<?= $dari === $o['unit'] . ':' . $o['id'] ? ' selected' : '' ?>><?= e($o['nama']) ?> (<?= e(KARTU_SATUAN[$o['unit']] ?? '') ?>)</option><?php endforeach; ?>
        </select>
      <?php endif; ?>
      <div class="kartu-satuan" role="radiogroup" aria-label="Satuan (tema kartu)"><span>Tema kartu</span>
        <?php foreach (KARTU_SATUAN as $k => $nm): ?><label class="kta-ck"><input type="radio" name="unit" value="<?= e($k) ?>"<?= $v['unit'] === $k ? ' checked' : '' ?>> <?= e($nm) ?></label><?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset><legend>Biodata</legend>
      <label for="fNama">Nama lengkap *<input type="text" id="fNama" name="nama" required maxlength="120" value="<?= e($v['nama']) ?>"></label>
      <div class="kartu-dua">
        <label for="fTempat">Tempat lahir<input type="text" id="fTempat" name="tempat_lahir" maxlength="80" value="<?= e($v['tempat_lahir']) ?>"></label>
        <label for="fTgl">Tanggal lahir<input type="date" id="fTgl" name="tgl_lahir" value="<?= e($v['tgl_lahir']) ?>"></label>
      </div>
      <label for="fNip">NIP / NIK<input type="text" id="fNip" name="nip" maxlength="40" value="<?= e($v['nip']) ?>"></label>
      <label for="fJab">Jabatan <small>(kosong = pakai tulisan kotak: <?= e($jabNode) ?>)</small><input type="text" id="fJab" name="jabatan" maxlength="200" value="<?= e($v['jabatan']) ?>" placeholder="<?= e($jabNode) ?>"></label>
      <div class="kartu-dua">
        <label for="fSt">Status pernikahan
          <select id="fSt" name="status_nikah"><option value="">—</option><?php foreach (KARTU_STATUS as $sn): ?><option<?= $v['status_nikah'] === $sn ? ' selected' : '' ?>><?= e($sn) ?></option><?php endforeach; ?></select></label>
        <label for="fAlamat">Alamat <small>(kosong = alamat kantor satuan)</small><input type="text" id="fAlamat" name="alamat" maxlength="200" value="<?= e($v['alamat']) ?>"></label>
      </div>
    </fieldset>
    <fieldset><legend>Foto</legend>
      <div class="kta-up"><img id="fFotoLama" src="<?= e($fotoUrl ?: ($v['salin_foto'] ?? '')) ?>" alt=""<?= ($fotoUrl || !empty($v['salin_foto'])) ? '' : ' hidden' ?>>
        <div><b>Foto anggota (JPG, PNG, WebP, maks 3 MB)</b><input type="file" name="foto" id="fFoto" accept="image/png,image/jpeg,image/webp">
          <?php if ($fotoUrl): ?><label class="kta-ck"><input type="checkbox" name="hapus_foto" id="fHapusFoto"> Hapus foto ini</label><?php endif; ?>
          <?php if (!empty($v['salin_foto']) && !$fotoUrl): ?><small>Foto dari Data personel tampil di pratinjau. Unggah ulang berkasnya di sini bila ingin dipakai di kartu.</small><?php endif; ?></div></div>
    </fieldset>
    <div class="kartu-aksi"><button class="btn" type="submit">Simpan kartu</button><a class="btn line" href="<?= e(purl('admin/kartu.php')) ?>">Batal</a></div>
  </form>
  <div class="kta-prev"><p>Pratinjau langsung (sama dengan yang tampil saat kotak diklik)</p><div id="ktaPrev"></div></div>
</div>
<script>
(function () {
  var BASIS = <?= json_encode($basis, $flag) ?>, JAB = <?= json_encode($jabNode, $flag) ?>, FOTO0 = <?= json_encode($fotoUrl ?: ($v['salin_foto'] ?? ''), $flag) ?>;
  var BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var f = document.getElementById('kartuForm'), box = document.getElementById('ktaPrev'), fotoBaru = '';
  function v(n) { var e = f.elements[n]; return e ? String(e.value || '').trim() : ''; }
  function tgl(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s); return m ? (+m[3]) + ' ' + BLN[+m[2]] + ' ' + m[1] : ''; }
  function satuan() { var r = f.querySelector('input[name=unit]:checked'); return r ? r.value : 'satpolpp'; }
  function data() {
    var B = BASIS[satuan()], ttl = [v('tempat_lahir'), tgl(v('tgl_lahir'))].filter(Boolean).join(', ');
    var nilai = { ttl: ttl, nip: v('nip'), alamat: v('alamat') || B.alamat, status: v('status_nikah'), jabatan: v('jabatan') || JAB };
    var lab = { ttl: 'TTL', nip: 'NIP/NIK', alamat: 'Alamat', status: 'Status', jabatan: 'Jabatan' };
    var hapus = f.elements.hapus_foto && f.elements.hapus_foto.checked;
    var baris = ['ttl', 'nip', 'alamat', 'status', 'jabatan'].filter(function (k) { return B.tampil[k]; }).map(function (k) { return { k: k, label: lab[k], nilai: nilai[k] || '-' }; });
    return { tema: B.tema, j1: B.j1, j2: B.j2, j3: B.j3, logo_kiri: B.logo_kiri, logo_kanan: B.logo_kanan, latar: B.latar, motto: B.motto, nama: v('nama'), foto: fotoBaru || (hapus ? '' : FOTO0), baris: baris };
  }
  function gambar() { box.textContent = ''; box.appendChild(window.KTA.render(data())); }
  f.addEventListener('input', gambar); f.addEventListener('change', gambar);
  var up = document.getElementById('fFoto');
  up.addEventListener('change', function () {
    if (fotoBaru) URL.revokeObjectURL(fotoBaru);
    fotoBaru = up.files && up.files[0] ? URL.createObjectURL(up.files[0]) : '';
    var im = document.getElementById('fFotoLama'); if (fotoBaru) { im.src = fotoBaru; im.hidden = false; }
    gambar();
  });
  gambar();
})();
</script>
<?php else:
    /* ================= DAFTAR ================= */
    $d = bagan_isi_biodata(bagan_isi_nama($bagan));
    $peta = []; foreach ($d['node'] as $n) $peta[$n['id']] = $n;
    $filter = in_array(p_in('f', 'get'), ['satpolpp', 'damkar', 'kosong'], true) ? p_in('f', 'get') : '';
    $baris = []; $hit = ['' => 0, 'satpolpp' => 0, 'damkar' => 0, 'kosong' => 0];
    foreach ($kotak as $id => $n) {
        $rec = $semua[$id] ?? null;
        $un = kartu_unit_kotak($bagan, $id, $rec);
        $isi = $rec !== null;
        $hit['']++; $hit[$un]++; if (!$isi) $hit['kosong']++;
        if ($filter === 'kosong' ? $isi : ($filter !== '' && $filter !== $un)) continue;
        $baris[] = ['id' => $id, 'n' => $peta[$id] ?? $n, 'rec' => $rec, 'un' => $un];
    }
    $flag = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<div class="chips">
  <?php foreach ([''=>'Semua', 'satpolpp'=>'Satpol PP', 'damkar'=>'Damkar', 'kosong'=>'Belum diisi'] as $k => $nm): ?>
    <a class="chip<?= $filter === $k ? ' on' : '' ?>" href="<?= e(purl('admin/kartu.php' . ($k !== '' ? '?f=' . $k : ''))) ?>"><?= e($nm) ?><b><?= (int)$hit[$k] ?></b></a>
  <?php endforeach; ?>
  <a class="chip" href="<?= e(purl('admin/kta.php')) ?>">Tampilan kartu (judul, logo, latar) →</a>
</div>
<?php if (!$baris): ?>
  <div class="kosong"><b>Tidak ada kotak di filter ini</b>Ganti filter di atas atau tambah kartu baru.</div>
<?php else: ?>
<div class="tbl-bungkus"><table class="tbl kartu-tbl">
  <thead><tr><th>Foto</th><th>Kotak bagan</th><th>Nama pada kartu</th><th>Satuan</th><th>Status</th><th class="r">Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($baris as $b): $rec = $b['rec']; $ft = $rec && $rec['foto'] !== '' ? p_img('satpolpp', $rec['foto']) : ''; ?>
    <tr>
      <td><?php if ($ft): ?><img class="kartu-th" src="<?= e($ft) ?>" alt="" loading="lazy"><?php else: ?><span class="kartu-th kosong-th" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)($rec['nama'] ?? '?'), 0, 1)) ?: '?') ?></span><?php endif; ?></td>
      <td><b><?= e($b['n']['jabatan'] !== '' ? $b['n']['jabatan'] : $b['id']) ?></b><small><?= e($b['id']) ?></small></td>
      <td><?= $rec ? e($rec['nama']) : ($b['n']['nama'] !== '' ? e($b['n']['nama']) . '<small>dari data personel / bagan</small>' : '<span class="redup">Belum diisi</span>') ?></td>
      <td><?= e(KARTU_SATUAN[$b['un']]) ?></td>
      <td><?= $rec ? '<span class="lencana ok">Terisi</span>' : '<span class="lencana">Kartu kosong</span>' ?></td>
      <td class="aksi-sel">
        <button type="button" class="btn line kecil" data-lihat="<?= e($b['id']) ?>">Lihat</button>
        <a class="btn kecil" href="<?= e(purl('admin/kartu.php?aksi=' . ($rec ? 'ubah' : 'baru') . '&node=' . rawurlencode($b['id']))) ?>"><?= $rec ? 'Ubah' : 'Isi' ?></a>
        <?php if ($rec): ?><form method="post" onsubmit="return confirm('Hapus kartu ini? Kotak tetap bisa diklik tetapi kartunya kosong lagi.')"><?= p_csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="node" value="<?= e($b['id']) ?>"><button class="btn bahaya kecil" type="submit">Hapus</button></form><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<script>
(function () {
  var BIO = {}; <?php foreach ($baris as $b) if (!empty($b['n']['bio'])) echo 'BIO[' . json_encode($b['id'], $flag) . '] = ' . json_encode($b['n']['bio'], $flag) . ";\n"; ?>
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-lihat]'); if (!t) return;
    var b = BIO[t.getAttribute('data-lihat')]; if (b && window.KTA) window.KTA.open(b);
  });
})();
</script>
<?php endif; endif; ?>
<?php adm_tutup();
