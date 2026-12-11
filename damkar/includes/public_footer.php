</main>
<div class="tape"></div>
<footer class="footer">
  <div class="wrap">
    <div class="grid">
      <div>
        <a class="brand" href="<?= e(url('index.php')) ?>"><img src="<?= e(logo_url()) ?>" alt="" width="46" height="46"><span><b><?= e(setting('nama_singkat')) ?></b><small><?= e(setting('nama_instansi')) ?></small></span></a>
        <p style="margin-top:18px;max-width:340px">Siaga memadamkan api, menyelamatkan warga, dan membantu masyarakat Majalengka setiap hari.</p>
      </div>
      <div>
        <h4>Jelajahi</h4>
        <a href="<?= e(url('profil.php')) ?>">Profil instansi</a>
        <a href="<?= e(url('biodata.php')) ?>">Biodata personel</a>
        <a href="<?= e(url('layanan.php')) ?>">Layanan</a>
        <a href="<?= e(url('berita.php')) ?>">Berita</a>
        <a href="<?= e(url('galeri.php')) ?>">Galeri</a>
      </div>
      <div>
        <h4>Layanan online</h4>
        <a href="<?= e(portal_home() . 'layanan.php#hubungi') ?>">Hubungi CS Damkar</a>
        <a href="<?= e(url('kontak.php')) ?>">Kontak &amp; pos damkar</a>
        <a href="<?= e(url('admin/index.php')) ?>">Panel admin</a>
      </div>
      <div>
        <h4>Hubungi kami</h4>
        <div class="big113"><?= e(setting('darurat', '113')) ?></div>
        <p style="margin:6px 0 12px">Nomor darurat kebakaran, gratis</p>
        <div><?= e(setting('alamat')) ?></div>
        <div>Telp. <?= e(setting('telepon')) ?></div>
        <div><?= e(setting('email')) ?></div>
      </div>
    </div>
    <div class="copy"><span>&copy; <?= date('Y') ?> <?= e(setting('nama_instansi')) ?> Kabupaten Majalengka.</span><span>Sistem informasi layanan kebakaran</span></div>
  </div>
</footer>
<a class="float-call" href="tel:<?= e(setting('darurat', '113')) ?>"><?= icon('phone', 20) ?> Darurat <?= e(setting('darurat', '113')) ?></a>
<script src="<?= e(url('assets/js/main.js')) ?>?v=1"></script>
</body>
</html>
