<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_halaman.php';

const GALERI_KAT = ['SDA/Linmas', 'Gakda', 'Tibumtranmas', 'Damkar'];
$pdo = unit_pdo('damkar');

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!p_csrf_ok()) throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman.');
        $do = p_in('do'); $id = (int)p_in('id');
        if ($do === 'hapus') {
            $st = $pdo->prepare('SELECT * FROM galeri WHERE id=?'); $st->execute([$id]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r) throw new RuntimeException('Foto tidak ditemukan.');
            if (!adm_sampah_masuk('damkar', 'galeri', (string)$r['judul'], $r)) throw new RuntimeException('Tempat sampah belum siap, foto tidak dihapus.');
            $pdo->prepare('DELETE FROM galeri WHERE id=?')->execute([$id]);
            portal_log('galeri-hapus', (string)$r['judul']);
            adm_pesan('success', 'Foto “' . $r['judul'] . '” dipindah ke Tempat sampah.');
        } elseif ($do === 'simpan') {
            $judul = mb_substr(p_in('judul'), 0, 150);
            $kat = in_array(p_in('kategori'), GALERI_KAT, true) ? p_in('kategori') : GALERI_KAT[0];
            $desk = mb_substr(p_in('deskripsi'), 0, 300);
            if ($judul === '') throw new RuntimeException('Judul wajib diisi.');
            $up = p_upload('gambar', 'damkar', 'uploads/galeri', ['jpg', 'jpeg', 'png', 'webp'], 5);
            $path = $up ? (preg_replace('~^uploads/~', '', $up['path']) ?: $up['path']) : null;
            if ($id > 0) {
                $st = $pdo->prepare('SELECT gambar FROM galeri WHERE id=?'); $st->execute([$id]);
                $lama = $st->fetchColumn();
                if ($lama === false) throw new RuntimeException('Foto tidak ditemukan.');
                $pdo->prepare('UPDATE galeri SET judul=?, kategori=?, deskripsi=?' . ($path ? ', gambar=?' : '') . ' WHERE id=?')
                    ->execute($path ? [$judul, $kat, $desk ?: null, $path, $id] : [$judul, $kat, $desk ?: null, $id]);
                if ($path && ($f = adm_berkas_unit('damkar', (string)$lama))) @unlink($f);
                portal_log('galeri-ubah', $judul);
                adm_pesan('success', 'Foto diperbarui.');
            } else {
                if (!$path) throw new RuntimeException('Pilih foto dulu.');
                $pdo->prepare('INSERT INTO galeri (judul,kategori,deskripsi,gambar,created_at) VALUES (?,?,?,?,?)')
                    ->execute([$judul, $kat, $desk ?: null, $path, date('Y-m-d H:i:s')]);
                portal_log('galeri-tambah', $judul);
                adm_pesan('success', 'Foto ditambahkan ke galeri.');
            }
        }
    } catch (RuntimeException $e) { adm_pesan('error', $e->getMessage()); }
    catch (Throwable $e) { adm_pesan('error', 'Perubahan belum tersimpan. Coba lagi atau buka Cek dan perbaiki.'); }
    adm_kembali('admin/galeri.php' . (p_in('k') !== '' ? '?k=' . rawurlencode(p_in('k')) : ''));
}

$k = p_in('k', 'get');
$semua = $pdo ? unit_rows('damkar', 'SELECT * FROM galeri ORDER BY created_at DESC, id DESC') : [];
$hitung = array_count_values(array_column($semua, 'kategori'));
$tampil = $k === '' ? $semua : array_values(array_filter($semua, static fn($g) => $g['kategori'] === $k));

adm_buka('Galeri foto', 'galeri', $admin, 'Media', 'Foto dokumentasi yang tampil di halaman Galeri website. Tambah, ubah, atau hapus langsung dari sini.',
  '<button class="btn" type="button" data-buka="baru">＋ Tambah foto</button>');
if (!$pdo): ?>
  <div class="admin-alert error">Database Damkar belum tersambung, jadi galeri belum bisa dikelola. Buka <a href="<?= e(purl('admin/perbaiki.php')) ?>"><u>Cek dan perbaiki</u></a>.</div>
<?php else: ?>
  <div class="chips">
    <a class="chip<?= $k === '' ? ' on' : '' ?>" href="<?= e(purl('admin/galeri.php')) ?>">Semua<b><?= count($semua) ?></b></a>
    <?php foreach (GALERI_KAT as $c): ?><a class="chip<?= $k === $c ? ' on' : '' ?>" href="<?= e(purl('admin/galeri.php?k=' . rawurlencode($c))) ?>"><?= e($c) ?><b><?= (int)($hitung[$c] ?? 0) ?></b></a><?php endforeach; ?>
  </div>
  <?php if (!$tampil): ?>
    <div class="kosong"><b>Belum ada foto<?= $k !== '' ? ' di kategori ini' : '' ?>.</b>Tekan “Tambah foto” untuk mengunggah dokumentasi pertama.</div>
  <?php else: ?>
  <div class="gal-grid">
    <?php foreach ($tampil as $g): $src = p_img('damkar', (string)$g['gambar']); ?>
    <article class="gal-kartu">
      <div class="gal-foto"><?php if ($src): ?><img src="<?= e($src) ?>" alt="<?= e($g['judul']) ?>" loading="lazy"><?php else: ?><div class="hilang">Berkas foto tidak ditemukan di server. Unggah ulang lewat Ubah.</div><?php endif; ?><span class="gal-tag"><?= e($g['kategori']) ?></span></div>
      <div class="gal-isi">
        <h3><?= e($g['judul']) ?></h3>
        <small><?= e(date('d M Y', strtotime((string)$g['created_at']) ?: time())) ?><?= !empty($g['deskripsi']) ? ' · ' . e(mb_strimwidth((string)$g['deskripsi'], 0, 60, '…')) : '' ?></small>
        <div class="gal-aksi">
          <button class="btn line kecil" type="button" data-buka="ubah" data-id="<?= (int)$g['id'] ?>" data-judul="<?= e($g['judul']) ?>" data-kategori="<?= e($g['kategori']) ?>" data-deskripsi="<?= e((string)$g['deskripsi']) ?>" data-foto="<?= e($src) ?>">Ubah</button>
          <form method="post" onsubmit="return confirm('Pindahkan “<?= e(addslashes($g['judul'])) ?>” ke Tempat sampah?')"><?= p_csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><input type="hidden" name="k" value="<?= e($k) ?>"><button class="btn bahaya kecil" type="submit">Hapus</button></form>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <dialog class="dlg" id="dlg">
    <form method="post" enctype="multipart/form-data"><?= p_csrf_field() ?>
      <input type="hidden" name="do" value="simpan"><input type="hidden" name="id" id="f-id" value="0"><input type="hidden" name="k" value="<?= e($k) ?>">
      <h2 id="f-judul-dlg">Tambah foto</h2><p class="bantu">JPG, PNG, atau WebP, maksimal 5 MB. Pakai foto dokumentasi asli.</p>
      <label>Foto <i id="f-wajib">*</i></label>
      <div class="drop" id="drop"><input type="file" name="gambar" id="f-gambar" accept=".jpg,.jpeg,.png,.webp"><div class="petunjuk"><b>Tarik foto ke sini</b>atau klik untuk memilih berkas</div><img id="f-prev" alt="Pratinjau"></div>
      <label for="f-judul">Judul <i>*</i></label><input type="text" id="f-judul" name="judul" required maxlength="150">
      <label for="f-kat">Kategori</label><select id="f-kat" name="kategori"><?php foreach (GALERI_KAT as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select>
      <label for="f-desk">Keterangan <small>(boleh kosong)</small></label><textarea id="f-desk" name="deskripsi" maxlength="300"></textarea>
      <div class="aksi"><button class="btn line" type="button" data-tutup>Batal</button><button class="btn" type="submit">Simpan</button></div>
    </form>
  </dialog>
  <script>
  (function(){
    var d=document.getElementById('dlg'),$=function(i){return document.getElementById(i)},drop=$('drop'),inp=$('f-gambar'),prev=$('f-prev');
    function pratinjau(src){if(src){prev.src=src;drop.classList.add('ada')}else{prev.removeAttribute('src');drop.classList.remove('ada')}}
    inp.addEventListener('change',function(){var f=inp.files[0];if(!f)return pratinjau('');var r=new FileReader();r.onload=function(e){pratinjau(e.target.result)};r.readAsDataURL(f)});
    ['dragenter','dragover'].forEach(function(t){drop.addEventListener(t,function(){drop.classList.add('over')})});
    ['dragleave','drop'].forEach(function(t){drop.addEventListener(t,function(){drop.classList.remove('over')})});
    document.querySelectorAll('[data-buka]').forEach(function(b){b.addEventListener('click',function(){
      var ubah=b.dataset.buka==='ubah';
      $('f-id').value=ubah?b.dataset.id:'0';$('f-judul').value=ubah?b.dataset.judul:'';$('f-kat').value=ubah?b.dataset.kategori:'<?= e(GALERI_KAT[0]) ?>';$('f-desk').value=ubah?b.dataset.deskripsi:'';
      $('f-judul-dlg').textContent=ubah?'Ubah foto':'Tambah foto';$('f-wajib').style.display=ubah?'none':'';inp.required=!ubah;inp.value='';pratinjau(ubah?b.dataset.foto:'');
      d.showModal();$('f-judul').focus();
    })});
    d.querySelectorAll('[data-tutup]').forEach(function(b){b.addEventListener('click',function(){d.close()})});
    d.addEventListener('click',function(e){if(e.target===d)d.close()});
  })();
  </script>
<?php endif; adm_tutup();
