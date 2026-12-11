</main>

<footer class="footer-damkar">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="brand-icon brand-icon-sm"><i class="bi bi-fire"></i></div>
                    <strong>Damkar Kabupaten Majalengka</strong>
                </div>
                <p class="mb-1 small opacity-75"><?= e(getSetting('alamat')) ?></p>
                <p class="mb-0 small opacity-75">
                    Telp: <?= e(getSetting('telepon')) ?> · Darurat: <strong>113</strong>
                </p>
            </div>
            <div class="col-md-3">
                <h6 class="footer-heading">Menu</h6>
                <ul class="list-unstyled small">
                    <li><a href="<?= BASE_URL ?>/index.php">Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>/surat-masuk.php">Surat Masuk</a></li>
                    <li><a href="<?= BASE_URL ?>/buat-surat.php">Buat Surat</a></li>
                    <li><a href="<?= BASE_URL ?>/agenda.php">Buku Agenda</a></li>
                    <li><a href="<?= BASE_URL ?>/profil.php">Profil Instansi</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6 class="footer-heading">Informasi</h6>
                <p class="small opacity-75 mb-0">
                    Sistem Informasi Penerimaan, Penghitungan, Penyimpanan &amp; Pembuatan Surat resmi Bidang Pemadam Kebakaran Kabupaten Majalengka.
                </p>
            </div>
        </div>
        <hr class="footer-divider">
        <div class="d-flex flex-wrap justify-content-between gap-2 small opacity-75">
            <span>&copy; <?= date('Y') ?> Bidang Pemadam Kebakaran Kab. Majalengka</span>
            <span>Metode Word-Excel · Print · WhatsApp Share</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
