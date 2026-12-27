<?php
/* Panel aksesibilitas premium untuk portal Satpol PP, Damkar, dan Satlinmas. */
$ax = static fn(string $d, int $s = 22): string => '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$icons = [
 'safe'=>'<path d="M12 3 4 7v5c0 4 3 7 8 9 5-2 8-5 8-9V7z"/><path d="m8 8 8 8M16 8l-8 8"/>',
 'blind'=>'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="2.5"/><path d="m4 4 16 16"/>',
 'eye'=>'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
 'adhd'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'book'=>'<path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5A2.5 2.5 0 0 1 21 23z"/>',
 'motor'=>'<circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18"/>',
 'focus'=>'<path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M3 16v3a2 2 0 0 0 2 2h3"/><circle cx="12" cy="12" r="3"/>',
 'pdf'=>'<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M8 16h8M8 12h5"/>',
 'sound'=>'<path d="M4 10v4h4l5 4V6l-5 4z"/><path d="M16 9a4 4 0 0 1 0 6M18.5 6.5a8 8 0 0 1 0 11"/>',
 'guide'=>'<path d="M4 4h16v16H4zM4 9h16M4 15h16"/>',
 'cursor'=>'<path d="m5 3 14 10-7 1-3 7z"/>',
 'layers'=>'<path d="m12 3 9 5-9 5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5"/>',
 'info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
 'reset'=>'<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>'
];
$profiles = [
 ['seizure','safe','Profil aman kejang','Mengurangi animasi dan saturasi warna'],
 ['blind','blind','Profil tunanetra','Navigasi papan ketik dan pembacaan teks'],
 ['lowvision','eye','Profil gangguan penglihatan','Kontras tinggi dan teks lebih besar'],
 ['adhd','adhd','Profil ramah ADHD','Mengurangi gangguan visual dan fokus konten'],
 ['cognitive','book','Profil kognitif dan belajar','Tampilan sederhana dan jarak baca lega'],
 ['motor','motor','Profil hambatan motorik','Navigasi keyboard dan target kontrol lebih besar']
];
?>
<button type="button" class="ax-fab" id="axFab" aria-expanded="false" aria-controls="axPanel" aria-label="Buka menu aksesibilitas (Alt + Shift + A)"><svg class="ax-fab-ic" width="30" height="30" viewBox="0 0 32 32" fill="none" aria-hidden="true"><circle cx="16" cy="16" r="14" stroke="currentColor" stroke-width="2"/><circle cx="16" cy="8.6" r="2.5" fill="currentColor"/><path d="M7.6 12.4c5.5 1.6 11.3 1.6 16.8 0M16 13.2v5.2m0 0-3.6 7m3.6-7 3.6 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="ax-fab-tx">Aksesibilitas</span></button>
<a class="sv-fab" href="<?= e(SURVEI_FORM_URL) ?>" target="_blank" rel="noopener" aria-label="Isi survei kepuasan (membuka Google Form)"><svg class="sv-fab-ic" width="24" height="24" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect x="5" y="4.5" width="17" height="23" rx="2.4" stroke="currentColor" stroke-width="2"/><path d="M9.2 10.5h8.6M9.2 15h8.6M9.2 19.5h4.4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="m26.6 9.6-9.5 11.7-.9 4.3 4.1-1.6 9.5-11.7a1.9 1.9 0 0 0-.3-2.6l-.8-.6a1.9 1.9 0 0 0-2.1.5Z" fill="currentColor" stroke="var(--fab-bg,#0c2347)" stroke-width="1.6" stroke-linejoin="round"/></svg><span>Survei</span></a>
<nav class="sosmed" aria-label="Media sosial">
<?php foreach (p_sosmed() as $sos): if ($sos['url'] !== ''): ?>
  <a href="<?= e($sos['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($sos['nama']) ?> (membuka tab baru)" title="<?= e($sos['nama']) ?>"><i class="bi <?= e($sos['ikon']) ?>" aria-hidden="true"></i></a>
<?php else: ?>
  <span class="is-kosong" role="img" aria-label="<?= e($sos['nama']) ?> belum tersedia" title="<?= e($sos['nama']) ?> belum tersedia"><i class="bi <?= e($sos['ikon']) ?>" aria-hidden="true"></i></span>
<?php endif; endforeach; ?>
  <a href="<?= e(purl('index.php')) ?>" aria-label="Beranda website" title="Beranda website"><i class="bi bi-globe-asia-australia" aria-hidden="true"></i></a>
</nav>
<div class="ax-backdrop" id="axBackdrop" hidden></div>
<aside class="ax-panel" id="axPanel" role="dialog" aria-modal="true" aria-labelledby="axTitle" aria-describedby="axDescription" hidden>
 <header class="ax-head">
  <span class="ax-stripe" aria-hidden="true"></span>
  <span class="ax-brand notranslate" translate="no" aria-hidden="true"><img src="<?= e(purl('assets/img/logo-satpolpp.png')) ?>" alt="" width="34" height="34" loading="lazy" decoding="async"><img src="<?= e(purl('assets/img/logo-damkar.png')) ?>" alt="" width="34" height="34" loading="lazy" decoding="async"><img src="<?= e(purl('assets/img/logo-satlinmas.png')) ?>" alt="" width="34" height="34" loading="lazy" decoding="async"></span>
  <div class="ax-ht"><h2 id="axTitle">Menu Aksesibilitas</h2><p id="axDescription">Atur tampilan dan bahasa website sesuai kebutuhan Anda.</p></div>
  <div class="ax-head-actions"><button type="button" class="ax-reset-icon" id="axReset" aria-label="Atur ulang semua pengaturan" title="Atur ulang"><?= $ax($icons['reset'],20) ?></button><button type="button" class="ax-x" id="axClose" aria-label="Tutup menu aksesibilitas"><?= $ax('<path d="M6 6l12 12M18 6L6 18"/>',20) ?></button></div>
 </header>
 <div class="ax-body">
  <section class="ax-language" id="axLangBox">
   <label class="ax-lang-label" for="axLanguage">Bahasa website</label>
   <div class="ax-lang notranslate" translate="no">
    <button type="button" class="ax-lang-btn" id="axLanguage" aria-haspopup="listbox" aria-expanded="false" aria-controls="axLangPop">
     <?= $ax('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.8 3.9 5.8 3.9 9S14.600 18.200 12 21c-2.600-2.800-3.900-5.800-3.900-9S9.400 5.800 12 3z"/>',22) ?>
     <span class="ax-lang-cur"><b id="axLangNative">Bahasa Indonesia</b><small id="axLangSub">Indonesian</small></span>
     <?= $ax('<path d="M6 9l6 6 6-6"/>',18) ?>
    </button>
    <div class="ax-lang-pop" id="axLangPop" hidden>
     <input type="search" id="axLangSearch" class="ax-lang-search" placeholder="Cari bahasa" aria-label="Cari bahasa" autocomplete="off" spellcheck="false">
     <ul id="axLangList" role="listbox" aria-label="Daftar bahasa"></ul>
     <p class="ax-lang-empty" id="axLangEmpty" hidden>Bahasa tidak ditemukan.</p>
    </div>
   </div>
   <p class="ax-lang-note" id="axLangNote" hidden>Isi website diterjemahkan otomatis oleh Google Translate. Untuk informasi resmi, rujuk versi Bahasa Indonesia.</p>
  </section>
  <section class="ax-section"><div class="ax-section-title"><h3>Profil aksesibilitas</h3></div>
   <div class="ax-profiles"><?php foreach ($profiles as [$key,$icon,$name,$desc]): ?><button type="button" class="ax-profile" data-profile="<?= e($key) ?>" aria-pressed="false"><span class="ax-profile-icon"><?= $ax($icons[$icon],25) ?></span><span class="ax-switch" aria-hidden="true"></span><b><?= e($name) ?></b><small><?= e($desc) ?></small></button><?php endforeach; ?></div>
  </section>
  <section class="ax-section"><div class="ax-section-title"><h3>Bantuan darurat</h3></div>
   <div class="ax-cepat">
    <a class="dk" href="tel:<?= e(PORTAL_CALL_CENTER['damkar']['tel']) ?>"><b>Telepon Damkar</b><span><?= e(PORTAL_CALL_CENTER['damkar']['nomor']) ?></span></a>
    <a href="tel:<?= e(PORTAL_CALL_CENTER['satpolpp']['tel']) ?>"><b>Telepon Satpol PP</b><span><?= e(PORTAL_CALL_CENTER['satpolpp']['nomor']) ?></span></a>
    <button type="button" id="axLokasi" data-wa="<?= e(PORTAL_CALL_CENTER['damkar']['wa']) ?>"><b>Kirim lokasi saya</b><span>Ke WhatsApp Damkar</span></button>
   </div>
   <p class="ax-hint" id="axLokasiInfo" aria-live="polite"></p>
  </section>
  <section class="ax-section"><div class="ax-section-title"><h3>Baca dan cari</h3></div>
   <div class="ax-cepat">
    <button type="button" id="axMudah" aria-pressed="false"><b>Mode mudah</b><span>Huruf dan tombol besar</span></button>
    <button type="button" id="axReadPage"><b>Bacakan halaman</b><span>Dengarkan isinya</span></button>
    <button type="button" data-tool="reader" aria-pressed="false"><b>Ketuk untuk dibacakan</b><span>Ketuk teks mana saja</span></button>
    <button type="button" id="axStopRead"><b>Hentikan suara</b><span>Diam</span></button>
   </div>
   <p class="ax-hint" id="axToolHint" aria-live="polite"></p>
   <label class="ax-cari">Mau ke mana?<input type="search" id="axCari" placeholder="Contoh: berita, sejarah, CCTV" autocomplete="off"></label>
   <ul class="ax-hasil" id="axHasil" aria-live="polite"></ul>
  </section>
 </div>
 <footer class="ax-foot"><span>Pengaturan tersimpan pada perangkat ini.</span><span><span class="ax-kbdlbl">Pintasan</span> <kbd>Alt</kbd> + <kbd>Shift</kbd> + <kbd>A</kbd></span></footer>
</aside>
<div class="ax-guide" id="axGuide" hidden></div>
<div class="ax-mask" id="axMask" hidden><i></i><i></i></div>
<div id="gt_el" class="notranslate" translate="no" aria-hidden="true"></div>
