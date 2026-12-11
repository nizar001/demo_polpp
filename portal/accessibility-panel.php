<?php /* Shared portal accessibility panel. Included by public and sign-in layouts. */ ?>
<div class="accessibility-backdrop" id="accessibilityBackdrop" hidden></div>
<aside class="accessibility-panel" id="accessibilityPanel" role="dialog" aria-modal="true" aria-labelledby="accessibilityTitle" hidden>
  <div class="accessibility-head"><div><span class="accessibility-kicker">Portal inklusif</span><h2 id="accessibilityTitle">Aksesibilitas</h2><p>Sesuaikan tampilan agar lebih nyaman digunakan.</p></div><button type="button" id="accessibilityClose" class="accessibility-close" aria-label="Tutup pengaturan aksesibilitas">×</button></div>
  <div class="accessibility-content">
    <section class="access-group"><h3>Ukuran teks</h3><div class="access-segment"><button type="button" data-a11y="font-down" aria-label="Perkecil teks">A−</button><output id="a11yFontValue">100%</output><button type="button" data-a11y="font-up" aria-label="Perbesar teks">A+</button></div></section>
    <section class="access-group"><h3>Mode tampilan</h3><div class="access-choice"><button type="button" data-a11y="theme-light" aria-pressed="true">Terang</button><button type="button" data-a11y="theme-dark" aria-pressed="false">Gelap</button><button type="button" data-a11y="theme-sepia" aria-pressed="false">Sepia</button></div></section>
    <section class="access-group"><h3>Kontras dan warna</h3><div class="access-choice"><button type="button" data-a11y="contrast-normal" aria-pressed="true">Normal</button><button type="button" data-a11y="contrast-high" aria-pressed="false">Kontras tinggi</button><button type="button" data-a11y="grayscale" aria-pressed="false">Monokrom</button></div></section>
    <section class="access-group"><h3>Kenyamanan membaca</h3>
      <label class="access-toggle"><span>Mode teks ramah baca</span><input type="checkbox" data-a11y="dyslexia"><i></i></label>
      <label class="access-toggle"><span>Perbesar jarak huruf</span><input type="checkbox" data-a11y="spacing"><i></i></label>
      <label class="access-toggle"><span>Tinggi baris lebih lega</span><input type="checkbox" data-a11y="lineHeight"><i></i></label>
      <label class="access-toggle"><span>Garis bantu membaca</span><input type="checkbox" data-a11y="readingGuide"><i></i></label>
      <div class="access-choice access-align"><button type="button" data-a11y="align-left" aria-pressed="true">Rata kiri</button><button type="button" data-a11y="align-justify" aria-pressed="false">Rata penuh</button><button type="button" data-a11y="align-center" aria-pressed="false">Tengah</button></div>
    </section>
    <section class="access-group"><h3>Navigasi dan media</h3>
      <label class="access-toggle"><span>Garis bawah semua tautan</span><input type="checkbox" data-a11y="underlineLinks"><i></i></label>
      <label class="access-toggle"><span>Sorot tautan</span><input type="checkbox" data-a11y="highlightLinks"><i></i></label>
      <label class="access-toggle"><span>Sembunyikan gambar</span><input type="checkbox" data-a11y="hideImages"><i></i></label>
      <label class="access-toggle"><span>Kurangi animasi</span><input type="checkbox" data-a11y="reduceMotion"><i></i></label>
    </section>
    <section class="access-group"><h3>Bantuan suara</h3><button type="button" class="access-action" id="a11yReadAloud">Bacakan halaman</button><button type="button" class="access-action secondary" id="a11yStopReading">Hentikan pembacaan</button></section>
    <div class="access-quicklinks"><a href="#isi">Lewati ke konten</a><a href="#main-navigation">Lewati ke menu</a><a href="#site-map">Lewati ke footer</a></div>
  </div>
  <div class="accessibility-foot"><span>Pengaturan tersimpan di perangkat ini.</span><button type="button" id="a11yReset">Atur ulang</button></div>
</aside>
