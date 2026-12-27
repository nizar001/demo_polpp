<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';
require_once __DIR__ . '/portal/libur.php';

$d = p_data(); $sp = $d['sp']; $dk = $d['dk']; $lm = $d['linmas'];
$tupoksi = array_slice(p_lines($sp['tupoksi'] ?? ''), 0, 3);
$tugas = array_slice(p_lines($dk['tugas'] ?? ''), 0, 3);
$linmasTugas = array_slice($lm['tugas'], 0, 3);
$berita = array_slice(berita_gabungan(8), 0, 8);
/* ---- Agenda kegiatan: kalender bulanan ---- */
$blnIn = p_in('bln', 'get');
$t0 = strtotime((preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $blnIn) ? $blnIn : date('Y-m')) . '-01');
$agBulan = agenda_antara(date('Y-m-01', $t0), date('Y-m-t', $t0));
$agHari = [];
foreach ($agBulan as $a) $agHari[$a['tanggal']][] = $a;
$agYm = date('Y-m', $t0);
$libHari = libur_per_hari($agYm);
$libBulan = libur_bulan($agYm);
$agNext = array_slice(agenda_antara(date('Y-m-d'), date('Y-m-d', strtotime('+90 days'))), 0, 4);
$agUnitCls = ['satpolpp' => 'sp', 'damkar' => 'dk', 'satlinmas' => 'lm', 'gabungan' => 'gb'];
$pemda = $sp['pemda'] ?? ($dk['pemda'] ?? 'PEMERINTAH KABUPATEN MAJALENGKA');

/* ---- Video sambutan transparan: diputar senyap lalu berganti ke PNG akhir. ---- */
$vdir = __DIR__ . '/assets/video/';
$vmp4 = is_file($vdir . 'sambutan.mp4');
$vweb = is_file($vdir . 'sambutan.webm');
$hasVideo = $vmp4 || $vweb;
$kalimat = 'Menjaga ketertiban umum, melindungi masyarakat, dan memberikan pelayanan yang cepat serta profesional.';

portal_header('', 'home', ['css' => ['assets/home.css', 'assets/cctv.css', 'assets/agenda.css', 'assets/baru.css'], 'js' => ['assets/baru.js'], 'body' => 'home']);
?>
<!-- ============ 1. HERO ============ -->
<section class="hero3" id="beranda" aria-label="Beranda">
  <div class="hb" aria-hidden="true"></div>
  <div class="hc">
    <div class="hero-foto">
    <h1 class="ttl"><span class="plate"><span class="tl">Satuan Polisi Pamong Praja <br> &amp; <br>Pemadam Kebakaran</span><span class="tl">KABUPATEN MAJALENGKA</span></span></h1>
    <p class="lead"><?= e($kalimat) ?></p>
    <div class="cta">
      <a class="mulai" href="#layanan">Lihat layanan</a>
      <a class="hero-secondary" href="<?= e(purl('profil.php')) ?>">Profil organisasi</a>
    </div>
    </div>
    <div class="orb" id="orb" data-state="<?= $hasVideo ? 'siap' : 'selesai' ?>" data-has-video="<?= $hasVideo ? '1' : '0' ?>">
      <?php if ($hasVideo): ?>
      <video class="orb-video" muted autoplay playsinline webkit-playsinline preload="auto" poster="<?= e(purl('assets/video/sambutan-akhir.png')) ?>" aria-label="Video sambutan Satpol PP dan Damkar">
        <?php if ($vweb): ?><source src="<?= e(purl('assets/video/sambutan.webm')) ?>" type="video/webm"><?php endif; ?>
        <?php if ($vmp4): ?><source src="<?= e(purl('assets/video/sambutan.mp4')) ?>" type="video/mp4"><?php endif; ?>
      </video>
      <?php endif; ?>
      <img class="orb-still" src="<?= e(purl('assets/video/sambutan-akhir.png')) ?>" alt="Logo Satpol PP, Damkar, dan Perlindungan Masyarakat Kabupaten Majalengka" width="1000" height="562" fetchpriority="high">
    </div>
  </div>
</section>

<!-- ============ 2. TIGA SATUAN ============ -->
<section class="lt units-sec" id="satuan"><div class="wrap">
  <div class="sh2" data-r><h2 data-word-reveal>Satu komitmen untuk masyarakat.</h2><p>Kenali peran masing-masing satuan dan akses informasi maupun layanan publik dari satu portal.</p></div>
  <div class="units2" data-stagger>
    <article class="u2 sp spot" data-motion-card>
      <div class="u2-h"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="" width="72" height="72"><div><h3>Satuan Polisi Pamong Praja</h3><small>Penegakan Perda, ketertiban, dan ketenteraman</small></div></div>
      <ul><?php foreach ($tupoksi as $t): ?><li><span><?= e($t) ?></span></li><?php endforeach; ?>
      <?php if (!$tupoksi): ?><li><span>Menegakkan peraturan daerah dan menjaga ketertiban umum.</span></li><?php endif; ?></ul>
      <div class="u2-m"><div><b><?= (int)$d['sp_personel'] ?></b><span>Personel aktif</span></div></div>
      <div class="u2-a">
        <a class="btn btn-gold btn-sm" href="<?= e(purl('profil.php#satpolpp')) ?>">Profil Satpol PP</a>
        <a class="btn btn-line btn-sm" href="<?= e(p_cs_wa('satpolpp')) ?>" target="_blank" rel="noopener">Hubungi CS</a>
      </div>
    </article>
    <article class="u2 dk spot" data-motion-card style="--d:.1s">
      <div class="u2-h"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="" width="72" height="72"><div><h3>Pemadam Kebakaran</h3><small>Pemadaman, penyelamatan, dan evakuasi</small></div></div>
      <ul><?php foreach ($tugas as $t): ?><li><span><?= e($t) ?></span></li><?php endforeach; ?>
      <?php if (!$tugas): ?><li><span>Pemadaman kebakaran, penyelamatan, dan evakuasi korban.</span></li><?php endif; ?></ul>
      <div class="u2-m"><div><b><?= (int)$d['dk_personel'] ?></b><span>Personel siaga</span></div><div><b><?= (int)$d['dk_laporan'] ?></b><span>Laporan tercatat</span></div><div><b><?= (int)$d['dk_respon'] ?><i>mnt</i></b><span>Target tiba</span></div></div>
      <div class="u2-a">
        <a class="btn btn-red btn-sm" href="<?= e(purl('profil.php#damkar')) ?>">Profil Damkar</a>
        <a class="btn btn-line btn-sm" href="<?= e(p_cs_wa('damkar')) ?>" target="_blank" rel="noopener">Hubungi CS</a>
      </div>
    </article>
    <article class="u2 lm spot" data-motion-card>
      <div class="u2-h"><img src="<?= e(purl('assets/img/logo-satlinmas.png')) ?>" alt="Logo Satlinmas" width="72" height="72"><div><h3>Satlinmas</h3><small>Perlindungan masyarakat (Linmas)</small></div></div>
      <p class="u2-desc"><?= e($lm['deskripsi']) ?></p>
      <ul><?php foreach ($linmasTugas as $t): ?><li><span><?= e($t) ?></span></li><?php endforeach; ?></ul>
      <div class="u2-m"><div><b><?= number_format($lm['personel'], 0, ',', '.') ?></b><span>Personel aktif</span></div><div><b><?= number_format($lm['poskamling'], 0, ',', '.') ?></b><span>Pos kamling se-Majalengka</span></div></div>
      <div class="u2-a">
        <a class="btn btn-gold btn-sm" href="<?= e(purl('satlinmas.php')) ?>">Profil Linmas</a>
        <a class="btn btn-line btn-sm" href="<?= e(purl('kontak.php')) ?>">Kontak instansi</a>
      </div>
    </article>
  </div>
  <p class="cctv-cta"><a class="cctv-btn" href="<?= e(purl('cctv.php')) ?>"><span class="live" aria-hidden="true"></span>CCTV ATCS KABUPATEN MAJALENGKA</a></p>
</div></section>

<!-- ============ 3. LAYANAN ============ -->
<section class="lt bento-sec" id="layanan"><div class="wrap">
  <div class="sh2" data-r><h2 data-word-reveal>Apa yang bisa kami bantu?</h2><p>Kebakaran, keadaan darurat, atau gangguan ketertiban? Chat langsung CS kami lewat WhatsApp.</p></div>
  <?php portal_cs_band(); ?>
  <p class="service-all"><a href="<?= e(purl('layanan.php')) ?>">Lihat seluruh layanan</a></p>
</div></section>

<!-- ============ 4. BERITA ============ -->
<section class="lt news-sec" id="berita"><div class="wrap">
  <div class="news-h">
    <div class="sh2 left" data-r><h2 data-word-reveal>Kabar dari lapangan.</h2><p>Kegiatan, pengumuman, dan informasi terbaru dari tiga satuan.</p></div>
    <?php if ($berita): ?><div class="rail-nav"><button type="button" id="rPrev" aria-label="Sebelumnya"><?= pic('left', 20) ?></button><button type="button" id="rNext" aria-label="Berikutnya"><?= pic('right', 20) ?></button></div><?php endif; ?>
  </div>
</div>
<?php if ($berita): ?>
  <div class="rail" id="rail" tabindex="0" aria-label="Daftar berita">
    <div class="rail-in"><?php foreach ($berita as $b): $logo = $b['unit'] === 'damkar' ? 'logo-damkar.png' : 'logo-satpolpp.png'; ?>
      <a class="nc" href="<?= e($b['url']) ?>">
        <div class="im<?= $b['img'] ? '' : ' ph ' . ($b['unit'] === 'damkar' ? 'dk' : 'sp') ?>"><?php if ($b['img']): ?><img src="<?= e($b['img']) ?>" alt="" loading="lazy"><?php else: ?><img class="lg" src="<?= e(purl('assets/img/' . $logo)) ?>" alt="" loading="lazy"><?php endif; ?></div>
        <div class="bd"><div class="meta"><span class="tag <?= $b['unit'] === 'damkar' ? 'dk' : '' ?>"><?= e($b['badge']) ?></span><time><?= e(p_tgl($b['tgl'])) ?></time></div>
          <h3><?= e($b['judul']) ?></h3><?php if ($b['ringkasan'] !== ''): ?><p><?= e(mb_strimwidth($b['ringkasan'], 0, 110, '…')) ?></p><?php endif; ?><span class="baca">Baca selengkapnya</span></div>
      </a><?php endforeach; ?></div>
  </div>
  <div class="wrap"><p class="all"><a class="btn btn-navy" href="<?= e(purl('berita.php')) ?>">Semua berita</a></p></div>
<?php else: ?>
  <div class="wrap"><div class="empty">Belum ada berita yang diterbitkan.</div></div>
<?php endif; ?>
</section>

<!-- ============ 5. AGENDA KEGIATAN ============ -->
<?php require_once __DIR__ . '/portal/konten.php'; $pos = konten_list('sosmed', 12); ?>
<section class="lt sos-sec" id="konten-sosmed"><div class="wrap">
  <h2>Konten media sosial</h2>
  <p>Unggahan terbaru dari Satpol PP dan Damkar Majalengka.</p>
  <?php if ($pos): ?>
  <ul class="geser" tabindex="0" aria-label="Konten media sosial, geser ke samping">
    <?php foreach ($pos as $s): ?><li><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= e(p_img('satpolpp', $s['gambar'])) ?>" alt="<?= e($s['judul']) ?>" loading="lazy"><span><?= e($s['judul']) ?></span></a></li><?php endforeach; ?>
  </ul>
  <div class="geser-tbl"><button type="button" data-geser="-1">Sebelumnya</button><button type="button" data-geser="1">Berikutnya</button></div>
  <?php else: ?><div class="empty">Belum ada konten. Admin dapat menambahkannya di menu Sosmed, video, dan PPID.</div><?php endif; ?>
</div></section>

<section class="lt ag-sec" id="agenda"><div class="wrap">
  <div class="sh2 left" data-r><h2>Agenda kegiatan.</h2><p>Jadwal kegiatan Satpol PP, Damkar, dan Satlinmas. Tanggal bertanda berisi agenda; pilih tanggal untuk melihat rinciannya.</p></div>
  <div class="ag" id="portalAgenda" data-endpoint="<?= e(purl('portal/agenda-ajax.php')) ?>" data-home-url="<?= e(purl('index.php')) ?>" data-current-month="<?= e(date('Y-m', $t0)) ?>">
    <div class="ag-cal">
      <div class="ag-head">
        <span class="ag-navg">
          <a class="ag-nav ag-nav-yr" data-step="-12" href="<?= e(purl('index.php?bln=' . date('Y-m', strtotime('-1 year', $t0)))) ?>#agenda" aria-label="Tahun sebelumnya" title="Tahun sebelumnya"><svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l-7 7 7 7M19 5l-7 7 7 7"/></svg></a>
          <a class="ag-nav" data-step="-1" href="<?= e(purl('index.php?bln=' . date('Y-m', strtotime('-1 month', $t0)))) ?>#agenda" aria-label="Bulan sebelumnya" title="Bulan sebelumnya"><?= pic('left', 18) ?></a>
        </span>
        <h3 id="agMonthLabel" aria-live="polite"><?= BULAN_ID[(int)date('n', $t0)] ?> <?= date('Y', $t0) ?></h3>
        <span class="ag-navg">
          <a class="ag-nav" data-step="1" href="<?= e(purl('index.php?bln=' . date('Y-m', strtotime('+1 month', $t0)))) ?>#agenda" aria-label="Bulan berikutnya" title="Bulan berikutnya"><?= pic('right', 18) ?></a>
          <a class="ag-nav ag-nav-yr" data-step="12" href="<?= e(purl('index.php?bln=' . date('Y-m', strtotime('+1 year', $t0)))) ?>#agenda" aria-label="Tahun berikutnya" title="Tahun berikutnya"><svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5l7 7-7 7M5 5l7 7-7 7"/></svg></a>
        </span>
      </div>
      <div class="ag-grid" id="agGrid" role="grid" aria-label="Kalender <?= BULAN_ID[(int)date('n', $t0)] ?> <?= date('Y', $t0) ?>" aria-busy="false">
        <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h): ?><span class="ag-wd" aria-hidden="true"><?= $h ?></span><?php endforeach; ?>
        <?php for ($i = 1; $i < (int)date('N', $t0); $i++): ?><span class="ag-blank"></span><?php endfor; ?>
        <?php for ($n = 1, $max = (int)date('t', $t0); $n <= $max; $n++):
          $tg = date('Y-m-', $t0) . str_pad((string)$n, 2, '0', STR_PAD_LEFT); $isi = $agHari[$tg] ?? [];
          $lb = $libHari[$tg] ?? []; $lbNama = implode('; ', array_column($lb, 'n'));
          $kls = trim(($isi ? 'has ' : '') . ($tg === date('Y-m-d') ? 'today ' : '') . ((int)date('N', strtotime($tg)) === 7 ? 'sun ' : '') . libur_kelas($lb)); ?>
          <button type="button" class="ag-d <?= $kls ?>" data-date="<?= $tg ?>" aria-pressed="false"<?= $lbNama !== '' ? ' title="' . e($lbNama) . '"' : '' ?> aria-label="<?= e(p_tgl($tg) . ($lbNama !== '' ? ', ' . $lbNama : '') . ($isi ? ', ' . count($isi) . ' agenda' : ', tidak ada agenda')) ?>">
            <span><?= $n ?></span><?php if ($isi): ?><em><?php foreach (array_slice($isi, 0, 3) as $a): ?><i class="u-<?= $agUnitCls[$a['unit']] ?? 'gb' ?>"></i><?php endforeach; ?></em><?php endif; ?>
          </button>
        <?php endfor; ?>
      </div>
      <div class="ag-leg"><span><i class="u-sp"></i>Satpol PP</span><span><i class="u-dk"></i>Damkar</span><span><i class="u-lm"></i>Satlinmas</span><span><i class="u-gb"></i>Gabungan</span></div>
      <div class="ag-leg ag-leg2" aria-label="Keterangan tanggal"><span><b class="k-libur">17</b>Libur nasional / Minggu</span><span><b class="k-cuti">17</b>Cuti bersama</span><span><b class="k-ingat">17</b>Hari peringatan</span></div>
    </div>
    <div class="ag-side">
      <h3 id="agTitle"><?= $agBulan ? 'Agenda bulan ini' : 'Agenda mendatang' ?></h3>
      <ul class="ag-list" id="agList" aria-live="polite">
        <?php $tampil = $agBulan ?: $agNext; foreach (array_slice($tampil, 0, 6) as $a): ?>
        <li class="u-<?= $agUnitCls[$a['unit']] ?? 'gb' ?>"><time><?= e(p_tgl($a['tanggal'])) ?><?= $a['jam'] !== '' ? ', ' . e($a['jam']) : '' ?></time><b><?= e($a['judul']) ?></b><?php if ($a['lokasi'] !== ''): ?><small><?= pic('pin', 14) ?><?= e($a['lokasi']) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
        <?php if (!$tampil): ?><li class="ag-none">Belum ada agenda yang dijadwalkan.</li><?php endif; ?>
      </ul>
      <div class="ag-hol"><h4>Hari libur dan peringatan</h4><ul id="agHolList" aria-live="polite">
        <?php foreach ($libBulan as $h): ?><li class="k-<?= e($h['k']) ?>"><time><?= (int)substr($h['t'], 8, 2) ?> <?= e(mb_substr(BULAN_ID[(int)date('n', $t0)], 0, 3)) ?></time><span><?= e($h['n']) ?></span></li><?php endforeach; ?>
        <?php if (!$libBulan): ?><li class="ag-none">Tidak ada hari libur atau peringatan bulan ini.</li><?php endif; ?>
      </ul></div>
      <a class="ag-survey" href="<?= e(purl('survei.php')) ?>"><b>Bagaimana pelayanan kami?</b><span>Isi survei kepuasan, hanya 1 menit.</span></a>
    </div>
  </div>
  <?php $holSemua = []; for ($yy = (int)date('Y', $t0) - 1; $yy <= (int)date('Y', $t0) + 2; $yy++) for ($mm = 1; $mm <= 12; $mm++) { $kk = sprintf('%04d-%02d', $yy, $mm); $holSemua[$kk] = libur_bulan($kk); } ?>
  <script type="application/json" id="agHolAll"><?= json_encode($holSemua, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script type="application/json" id="agHolData"><?= json_encode(libur_bulan($agYm), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script type="application/json" id="agData"><?= json_encode(array_map(static fn($a) => ['t' => $a['tanggal'], 'j' => $a['jam'], 'n' => $a['judul'], 'l' => $a['lokasi'], 'k' => $a['keterangan'] ?? '', 'u' => $agUnitCls[$a['unit']] ?? 'gb', 'tl' => p_tgl($a['tanggal'])], $agBulan), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</div></section>

<?php portal_footer(['js' => ['assets/home.js', 'assets/agenda.js']]);
