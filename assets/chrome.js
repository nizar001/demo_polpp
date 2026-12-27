(function () {
  'use strict';
  var d = document, root = d.documentElement;
  var $ = function (s, r) { return (r || d).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };

  /* Header navigation */
  var hd = $('#gnav'), burger = $('#hdBurger');
  function closeMenus(except) {
    $$('.hd-item.open').forEach(function (item) {
      if (item !== except) { item.classList.remove('open'); var b = $('.hd-top', item); if (b) b.setAttribute('aria-expanded', 'false'); }
    });
  }
  $$('.hd-item').forEach(function (item) {
    var button = $('.hd-top', item);
    if (!button) return;
    button.addEventListener('click', function () {
      var opening = !item.classList.contains('open'); closeMenus(item);
      item.classList.toggle('open', opening); button.setAttribute('aria-expanded', String(opening));
    });
  });
  if (burger && hd) burger.addEventListener('click', function () {
    var opening = !hd.classList.contains('open'); hd.classList.toggle('open', opening);
    burger.setAttribute('aria-expanded', String(opening)); burger.setAttribute('aria-label', opening ? 'Tutup menu' : 'Buka menu');
  });
  d.addEventListener('click', function (event) {
    if (hd && !hd.contains(event.target)) { closeMenus(); hd.classList.remove('open'); if (burger) burger.setAttribute('aria-expanded', 'false'); }
  });

  /* Accessibility menu */
  var fab = $('#axFab'), panel = $('#axPanel'), backdrop = $('#axBackdrop');
  if (!fab || !panel || !backdrop) return;
  var KEY = 'ax-majalengka-v3', zoomSteps = [0.9, 1, 1.1, 1.2, 1.35, 1.5];
  var defaultState = function () { return { z: 1, color: 'normal', toggles: {}, extras: {}, profile: '', align: 'default', language: (typeof cookieLang === 'string' && cookieLang) || 'id', tools: {} }; };
  var state = defaultState(), lastFocus = null, activeRead = null, speechVoice = null;
  try {
    var stored = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (stored && typeof stored === 'object') {
      state.z = Number.isInteger(stored.z) ? stored.z : 1;
      state.color = ['normal','mono','low','highsat','hc','light','dark'].indexOf(stored.color) >= 0 ? stored.color : 'normal';
      state.toggles = stored.toggles && typeof stored.toggles === 'object' ? stored.toggles : {};
      state.extras = stored.extras && typeof stored.extras === 'object' ? stored.extras : {};
      state.profile = typeof stored.profile === 'string' ? stored.profile : '';
      state.align = ['default','left','center','justify'].indexOf(stored.align) >= 0 ? stored.align : 'default';
      state.language = typeof stored.language === 'string' ? stored.language : 'id';
      state.tools = stored.tools && typeof stored.tools === 'object' ? stored.tools : {};
    }
  } catch (_) { state = defaultState(); }

  var profiles = {
    seizure: { z: 1, color: 'low', toggles: { motion: true }, extras: { motion: true } },
    blind: { z: 1, color: 'normal', toggles: {}, extras: { keyboard: true } , tools: { reader: true } },
    lowvision: { z: 4, color: 'hc', toggles: { bold: true, underline: true }, extras: { links: true } },
    adhd: { z: 1, color: 'normal', toggles: {}, extras: { motion: true, headings: true }, tools: { focus: true } },
    cognitive: { z: 2, color: 'light', toggles: { line: true, spacing: true, dyslexia: true }, extras: { headings: true } },
    motor: { z: 2, color: 'normal', toggles: {}, extras: { keyboard: true } }
  };
  var classes = ['ax-bold','ax-line','ax-spacing','ax-dyslexia','ax-underline','ax-align-left','ax-align-center','ax-align-justify',
    'ax-color-mono','ax-color-low','ax-color-highsat','ax-color-hc','ax-color-light','ax-color-dark',
    'ax-extra-motion','ax-extra-images','ax-extra-links','ax-extra-headings','ax-extra-keyboard','ax-tool-focus','ax-tool-cursor'];

  function save() { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (_) {} }
  /* ===== Bahasa: seluruh dunia lewat Google Translate (isi halaman) + teks menu id/en buatan sendiri ===== */
  var GT_LANGS = ('id en su jw af sq am ar hy az eu be bn bs bg ca ceb ny zh-CN zh-TW co hr cs da nl eo et tl fi fr fy gl ka de el gu ht ha haw iw hi hmn hu is ig ga it ja kn kk km rw ko ku ky lo la lv lt lb mk mg ms ml mt mi mr mn my ne no or ps fa pl pt pa ro ru sm gd sr st sn sd si sk sl so es sw sv tg ta tt te th tr tk uk ur ug uz vi cy xh yi yo zu').split(' ');
  var INTL_ALIAS = { iw: 'he', jw: 'jv', 'zh-CN': 'zh-Hans', 'zh-TW': 'zh-Hant', tl: 'fil', no: 'nb' };
  var NATIVE = { id: 'Bahasa Indonesia', su: 'Basa Sunda', jw: 'Basa Jawa', ceb: 'Cebuano', haw: 'ʻŌlelo Hawaiʻi', hmn: 'Hmoob', sm: 'Gagana Samoa', st: 'Sesotho', sn: 'chiShona', xh: 'isiXhosa', zu: 'isiZulu',
    yo: 'Yorùbá', ig: 'Igbo', ha: 'Hausa', ny: 'Chichewa', mg: 'Malagasy', rw: 'Kinyarwanda', co: 'Corsu', fy: 'Frysk', gd: 'Gàidhlig', la: 'Latina', lb: 'Lëtzebuergesch', mi: 'Māori', ht: 'Kreyòl Ayisyen',
    tk: 'Türkmençe', tg: 'Тоҷикӣ', tt: 'Татарча', ug: 'ئۇيغۇرچە', ku: 'Kurdî', ps: 'پښتو', sd: 'سنڌي', or: 'ଓଡ଼ିଆ', ms: 'Bahasa Melayu', 'zh-CN': '简体中文', 'zh-TW': '繁體中文' };
  var PINNED = ['id', 'en', 'su', 'jw'];
  var dnCache = {};
  function dispName(code, loc) {
    try { var dn = dnCache[loc] || (dnCache[loc] = new Intl.DisplayNames([loc], { type: 'language' })); return dn.of(INTL_ALIAS[code] || code) || code; } catch (_) { return code; }
  }
  function nativeName(code) {
    if (NATIVE[code]) return NATIVE[code];
    var n = dispName(code, INTL_ALIAS[code] || code);
    return n.charAt(0).toLocaleUpperCase(INTL_ALIAS[code] || code) + n.slice(1);
  }
  function plain(t) { return String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
  function readCookieLang() { var m = d.cookie.match(/(?:^|;\s*)googtrans=\/[^\/]*\/([^;]+)/); var c = m ? decodeURIComponent(m[1]) : ''; return GT_LANGS.indexOf(c) >= 0 ? c : ''; }
  function writeCookieLang(code) {
    var host = location.hostname, gone = '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
    d.cookie = 'googtrans' + gone;
    if (host.indexOf('.') > 0) { d.cookie = 'googtrans' + gone + '; domain=' + host; d.cookie = 'googtrans' + gone + '; domain=.' + host; }
    if (code && code !== 'id') { var v = 'googtrans=/id/' + code + '; path=/'; d.cookie = v; if (host.indexOf('.') > 0) d.cookie = v + '; domain=' + host; }
  }
  var gtLoaded = false;
  function loadTranslator() {
    if (gtLoaded) return; gtLoaded = true;
    window.googleTranslateElementInit = function () {
      try { new window.google.translate.TranslateElement({ pageLanguage: 'id', autoDisplay: false }, 'gt_el'); } catch (_) {}
    };
    var sc = d.createElement('script'); sc.async = true; sc.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
    sc.onerror = function () { gtLoaded = false; }; d.head.appendChild(sc);
  }
  var cookieLang = readCookieLang();
  state.language = cookieLang || 'id';          // cookie adalah sumber kebenaran bahasa halaman
  if (cookieLang) loadTranslator();

  var I18N = {
    title: ['Menu Aksesibilitas', 'Accessibility Menu'],
    desc: ['Atur tampilan dan bahasa website sesuai kebutuhan Anda.', 'Adjust the website’s look and language to your needs.'],
    langLabel: ['Bahasa website', 'Website language'],
    langSearch: ['Cari bahasa', 'Search language'],
    langEmpty: ['Bahasa tidak ditemukan.', 'No language found.'],
    langList: ['Daftar bahasa', 'Language list'],
    langNote: ['Isi website diterjemahkan otomatis oleh Google Translate. Untuk informasi resmi, rujuk versi Bahasa Indonesia.', 'The website content is machine-translated by Google Translate. For official information, refer to the Indonesian version.'],
    font: ['Ukuran huruf', 'Font size'], align: ['Perataan teks', 'Text alignment'],
    read: ['Bacakan halaman', 'Read this page'], stop: ['Hentikan suara', 'Stop reading'],
    reset: ['Atur ulang semua pengaturan', 'Reset all settings'], close: ['Tutup menu aksesibilitas', 'Close accessibility menu'],
    hint: ['Pilih alat bantu untuk mengaktifkannya.', 'Choose a tool to turn it on.'],
    foot: ['Pengaturan tersimpan pada perangkat ini.', 'Settings are saved on this device.'], kbd: ['Pintasan', 'Shortcut'],
    sections: [['Profil aksesibilitas', 'Penyesuaian konten', 'Bantuan visual dan navigasi', 'Penyesuaian warna', 'Alat tambahan'], ['Accessibility profiles', 'Content adjustments', 'Visual and navigation aids', 'Color adjustments', 'Additional tools']],
    pname: [['Profil aman kejang', 'Profil tunanetra', 'Profil gangguan penglihatan', 'Profil ramah ADHD', 'Profil kognitif dan belajar', 'Profil hambatan motorik'], ['Seizure-safe profile', 'Blind profile', 'Visually impaired profile', 'ADHD-friendly profile', 'Cognitive and learning profile', 'Motor impaired profile']],
    pdesc: [['Mengurangi animasi dan saturasi warna', 'Navigasi papan ketik dan pembacaan teks', 'Kontras tinggi dan teks lebih besar', 'Mengurangi gangguan visual dan fokus konten', 'Tampilan sederhana dan jarak baca lega', 'Navigasi keyboard dan target kontrol lebih besar'], ['Reduces animation and color saturation', 'Keyboard navigation and text-to-speech support', 'Higher contrast and larger text', 'Fewer visual distractions, better focus', 'Simplified layout and comfortable reading', 'Keyboard navigation and larger controls']],
    adjust: [['Ketebalan huruf', 'Tinggi baris', 'Jarak huruf', 'Huruf mudah dibaca', 'Perataan teks', 'Garis bawah tautan'], ['Font weight', 'Line height', 'Letter spacing', 'Readable font', 'Text alignment', 'Underline links']],
    alignOpt: [['Bawaan', 'Rata kiri', 'Tengah', 'Rata kanan-kiri'], ['Default', 'Left', 'Center', 'Justify']],
    tools: [['Fokus super', 'Pembaca PDF', 'Pembaca layar', 'Panduan membaca', 'Kursor besar', 'Struktur halaman'], ['Super focus', 'PDF reader', 'Screen reader', 'Reading guide', 'Big cursor', 'Page structure']],
    colors: [['Normal', 'Monokrom', 'Saturasi rendah', 'Saturasi tinggi', 'Kontras tinggi', 'Kontras terang', 'Kontras gelap'], ['Normal', 'Monochrome', 'Low saturation', 'High saturation', 'High contrast', 'Light contrast', 'Dark contrast']],
    extra: [['Kurangi animasi', 'Sembunyikan gambar', 'Sorot tautan', 'Sorot judul', 'Jeda media otomatis', 'Navigasi keyboard'], ['Reduce motion', 'Hide images', 'Highlight links', 'Highlight headings', 'Pause auto media', 'Keyboard navigation']]
  };
  var menuLang = '';
  function translateMenu() {
    /* Teks menu: Indonesia atau Inggris buatan sendiri. Bahasa lain: teks Indonesia, lalu Google Translate yang menerjemahkan. */
    var own = state.language === 'en' ? 'en' : 'id';
    panel.setAttribute('translate', (state.language === 'id' || state.language === 'en') ? 'no' : 'yes');
    panel.classList.toggle('notranslate', state.language === 'id' || state.language === 'en');
    $('#axLangNote').hidden = state.language === 'id';
    if (menuLang === own) return; menuLang = own;
    var i = own === 'en' ? 1 : 0, set = function (sel, key) { var el = $(sel, panel); if (el) el.textContent = I18N[key][i]; };
    set('#axTitle', 'title'); set('#axDescription', 'desc'); set('.ax-lang-label', 'langLabel'); set('#axLangEmpty', 'langEmpty'); set('#axLangNote', 'langNote');
    set('.ax-foot>span:first-child', 'foot'); set('.ax-kbdlbl', 'kbd');
    $('#axLangSearch').placeholder = I18N.langSearch[i]; $('#axLangSearch').setAttribute('aria-label', I18N.langSearch[i]); $('#axLangList').setAttribute('aria-label', I18N.langList[i]);
    $('#axReset').setAttribute('aria-label', I18N.reset[i]); $('#axReset').title = I18N.reset[i]; $('#axClose').setAttribute('aria-label', I18N.close[i]);
    var fill = function (sel, key, sub) { $$(sel, panel).forEach(function (el, n) { var t = I18N[key][i][n], target = sub ? $(sub, el) : el; if (t && target) target.textContent = t; }); };
    fill('.ax-profile', 'pname', 'b'); fill('.ax-profile', 'pdesc', 'small');
  }

  /* Pemilih bahasa: tombol + kotak cari + daftar */
  var langBtn = $('#axLanguage'), langPop = $('#axLangPop'), langSearch = $('#axLangSearch'), langList = $('#axLangList'), langEmpty = $('#axLangEmpty');
  var langRows = [];
  (function buildLangs() {
    var rest = GT_LANGS.filter(function (c) { return PINNED.indexOf(c) < 0; });
    rest.sort(function (a, b) { return dispName(a, 'en').localeCompare(dispName(b, 'en')); });
    PINNED.concat(rest).forEach(function (code, n) {
      var li = d.createElement('li'), b = d.createElement('button');
      b.type = 'button'; b.setAttribute('role', 'option'); b.dataset.lang = code; b.tabIndex = -1;
      var nat = nativeName(code); b.innerHTML = '<span class="nm"></span><small></small><svg class="ck" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7"/></svg>';
      $('.nm', b).textContent = nat; b.setAttribute('lang', INTL_ALIAS[code] || code);
      if (n === PINNED.length - 1) li.className = 'sep';
      li.appendChild(b); langList.appendChild(li);
      langRows.push({ code: code, li: li, btn: b, nat: nat, key: '' });
    });
  })();
  function langSecondary(code) { var loc = state.language === 'en' ? 'en' : 'id'; var n = dispName(code, loc); return n.charAt(0).toLocaleUpperCase(loc) + n.slice(1); }
  var labelsFor = '';
  function refreshLangLabels() {
    var own = state.language === 'en' ? 'en' : 'id';
    if (labelsFor !== own) { labelsFor = own; langRows.forEach(function (r) { r.sec = langSecondary(r.code); $('small', r.btn).textContent = r.sec; r.key = plain(r.nat + ' ' + r.sec + ' ' + dispName(r.code, 'en') + ' ' + r.code); }); }
    var cur = state.language;
    $('#axLangNative').textContent = nativeName(cur); $('#axLangSub').textContent = langSecondary(cur) + ' · ' + cur;
    langRows.forEach(function (r) { r.btn.setAttribute('aria-selected', String(r.code === cur)); });
  }
  function filterLangs() {
    var q = plain(langSearch.value.trim()), shown = 0;
    langRows.forEach(function (r) { var ok = !q || r.key.indexOf(q) >= 0; r.li.hidden = !ok; if (ok) shown++; });
    langEmpty.hidden = shown > 0;
  }
  function openLang(open) {
    langPop.hidden = !open; langBtn.setAttribute('aria-expanded', String(open));
    if (open) {
      langSearch.value = ''; filterLangs();
      var sel = langRows.filter(function (r) { return r.code === state.language; })[0];
      requestAnimationFrame(function () { langSearch.focus({ preventScroll: true }); if (sel) langList.scrollTop = Math.max(0, sel.li.getBoundingClientRect().top - langList.getBoundingClientRect().top + langList.scrollTop - 70); });
    }
  }
  function chooseLang(code) {
    openLang(false);
    if (code === state.language) { langBtn.focus(); return; }
    state.language = code; save();
    writeCookieLang(code);
    try { sessionStorage.setItem('ax-reopen', '1'); } catch (_) {}
    location.reload();                            // Google Translate paling andal bila halaman dimuat ulang
  }
  langBtn.addEventListener('click', function () { openLang(langPop.hidden); });
  langSearch.addEventListener('input', filterLangs);
  langList.addEventListener('click', function (e) { var b = e.target.closest('button[data-lang]'); if (b) chooseLang(b.dataset.lang); });
  function visibleLangBtns() { return langRows.filter(function (r) { return !r.li.hidden; }).map(function (r) { return r.btn; }); }
  langPop.addEventListener('keydown', function (e) {
    var items = visibleLangBtns(), at = items.indexOf(d.activeElement);
    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); openLang(false); langBtn.focus(); }
    else if (e.key === 'ArrowDown') { e.preventDefault(); (items[at + 1] || items[0] || langSearch).focus(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (at <= 0) langSearch.focus(); else items[at - 1].focus(); }
    else if (e.key === 'Enter' && d.activeElement === langSearch && items[0]) { e.preventDefault(); chooseLang(items[0].dataset.lang); }
    else if (e.key === 'Home' && at >= 0) { e.preventDefault(); items[0].focus(); }
    else if (e.key === 'End' && at >= 0) { e.preventDefault(); items[items.length - 1].focus(); }
  });
  var motionWasApplied = false;
  function applyMotionPreference() {
    var reduce = !!state.extras.motion;
    if (reduce && !motionWasApplied) {
      if (window.gsap && window.gsap.globalTimeline) window.gsap.globalTimeline.pause();
      if (window.lenis && typeof window.lenis.stop === 'function') window.lenis.stop();
      motionWasApplied = true;
    } else if (!reduce && motionWasApplied) {
      if (window.gsap && window.gsap.globalTimeline) window.gsap.globalTimeline.resume();
      if (window.lenis && typeof window.lenis.start === 'function') window.lenis.start();
      motionWasApplied = false;
    }
  }
  function apply() {
    state.z = Math.max(0, Math.min(zoomSteps.length - 1, state.z));
    root.style.setProperty('--axz', zoomSteps[state.z]);
    root.classList.toggle('ax-z', state.z !== 1);
    classes.forEach(function (name) { root.classList.remove(name); });
    ['bold','line','spacing','dyslexia','underline'].forEach(function (key) { root.classList.toggle('ax-' + key, !!state.toggles[key]); });
    root.classList.toggle('ax-align-left', state.align === 'left' || !!state.toggles.align);
    root.classList.toggle('ax-align-center', state.align === 'center');
    root.classList.toggle('ax-align-justify', state.align === 'justify');
    ['mono','low','highsat','hc','light','dark'].forEach(function (key) { root.classList.toggle('ax-color-' + key, state.color === key); });
    ['motion','images','links','headings','keyboard'].forEach(function (key) { root.classList.toggle('ax-extra-' + key, !!state.extras[key]); });
    root.classList.toggle('ax-tool-focus', !!state.tools.focus);
    root.classList.toggle('ax-tool-cursor', !!state.tools.cursor);
    applyMotionPreference();
    var mudah = $('#axMudah'); if (mudah) mudah.setAttribute('aria-pressed', String(state.profile === 'mudah'));
    $$('[data-profile]', panel).forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.profile === state.profile)); });
    $$('[data-toggle]', panel).forEach(function (b) { b.setAttribute('aria-pressed', String(!!state.toggles[b.dataset.toggle])); });
    $$('[data-color]', panel).forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.color === state.color)); });
    $$('[data-extra]', panel).forEach(function (b) { b.checked = !!state.extras[b.dataset.extra]; });
    $$('[data-tool]', panel).forEach(function (b) { b.setAttribute('aria-pressed', String(!!state.tools[b.dataset.tool])); });
    translateMenu();
    refreshLangLabels();
    $('#axGuide').hidden = !state.tools.guide;
    $('#axMask').hidden = !state.tools.focus;
    fab.classList.toggle('aktif', state.z !== 1 || state.color !== 'normal' || Object.keys(state.toggles).some(function(k){return state.toggles[k];}) || Object.keys(state.extras).some(function(k){return state.extras[k];}) || Object.keys(state.tools).some(function(k){return state.tools[k];}));
    save();
  }

  function openPanel(open) {
    if (open) {
      lastFocus = d.activeElement; panel.hidden = false; backdrop.hidden = false; panel.classList.add('open');
      d.body.classList.add('ax-open'); fab.setAttribute('aria-expanded', 'true');
      requestAnimationFrame(function () { var first = $('button,select,input', panel); if (first) first.focus(); });
    } else {
      openLang(false);
      panel.classList.remove('open'); panel.hidden = true; backdrop.hidden = true; d.body.classList.remove('ax-open');
      fab.setAttribute('aria-expanded', 'false'); if (lastFocus && lastFocus.focus) lastFocus.focus(); else fab.focus();
    }
  }
  fab.addEventListener('click', function () { openPanel(panel.hidden); });
  try { if (sessionStorage.getItem('ax-reopen')) { sessionStorage.removeItem('ax-reopen'); setTimeout(function () { if (panel.hidden) openPanel(true); }, 400); } } catch (_) {}
  $('#axClose').addEventListener('click', function () { openPanel(false); });
  backdrop.addEventListener('click', function () { openPanel(false); });
  d.addEventListener('keydown', function (event) {
    if (event.altKey && event.shiftKey && event.key.toLowerCase() === 'a') { event.preventDefault(); openPanel(panel.hidden); }
    if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); openPanel(false); }
    if (event.key === 'Tab' && !panel.hidden) {
      var focusable = $$('button:not([disabled]),select:not([disabled]),input:not([disabled]),a[href]', panel).filter(function(el){return !el.closest('[hidden]');});
      if (!focusable.length) return;
      if (event.shiftKey && d.activeElement === focusable[0]) { event.preventDefault(); focusable[focusable.length - 1].focus(); }
      else if (!event.shiftKey && d.activeElement === focusable[focusable.length - 1]) { event.preventDefault(); focusable[0].focus(); }
    }
  });

  $$('[data-zoom]', panel).forEach(function (button) { button.addEventListener('click', function () { state.z += Number(button.dataset.zoom); state.profile = ''; apply(); }); });
  $$('[data-toggle]', panel).forEach(function (button) { button.addEventListener('click', function () { var key = button.dataset.toggle; state.toggles[key] = !state.toggles[key]; state.profile = ''; apply(); }); });
  $$('[data-color]', panel).forEach(function (button) { button.addEventListener('click', function () { state.color = button.dataset.color; state.profile = ''; apply(); }); });
  $$('[data-extra]', panel).forEach(function (input) { input.addEventListener('change', function () { state.extras[input.dataset.extra] = input.checked; state.profile = ''; apply(); }); });
  $$('[data-profile]', panel).forEach(function (button) { button.addEventListener('click', function () {
    var key = button.dataset.profile;
    if (state.profile === key) state = defaultState();
    else { var p = profiles[key]; state = defaultState(); state.z = p.z; state.color = p.color; state.toggles = Object.assign({}, p.toggles); state.extras = Object.assign({}, p.extras); state.tools = Object.assign({}, p.tools); state.profile = key; }
    apply();
  }); });
  $$('[data-tool]', panel).forEach(function (button) { button.addEventListener('click', function () { var key = button.dataset.tool; state.tools[key] = !state.tools[key]; state.profile = ''; handleTool(key); apply(); }); });

  function announce(message) { $('#axToolHint').textContent = message; }
  $('#axMudah').addEventListener('click', function () {
    var on = state.profile === 'mudah'; state = defaultState();
    if (!on) { state.z = 3; state.extras = { links: true, keyboard: true, motion: true }; state.profile = 'mudah'; }
    apply();
  });
  $('#axLokasi').addEventListener('click', function () {
    var tombol = this, info = $('#axLokasiInfo');
    if (!navigator.geolocation) { info.textContent = 'Perangkat ini tidak bisa membaca lokasi. Telepon saja nomor di atas.'; return; }
    tombol.classList.add('sibuk'); info.textContent = 'Mencari lokasi Anda…';
    navigator.geolocation.getCurrentPosition(function (pos) {
      tombol.classList.remove('sibuk');
      var teks = 'Halo Damkar Majalengka, saya butuh bantuan. Lokasi saya: https://maps.google.com/?q=' + pos.coords.latitude.toFixed(6) + ',' + pos.coords.longitude.toFixed(6);
      var a = d.createElement('a'); a.href = 'https://wa.me/' + tombol.dataset.wa + '?text=' + encodeURIComponent(teks); a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'Buka WhatsApp dan kirim lokasi';
      info.textContent = 'Lokasi didapat. '; info.appendChild(a); a.focus();
    }, function () { tombol.classList.remove('sibuk'); info.textContent = 'Lokasi tidak diizinkan atau tidak ditemukan. Telepon saja nomor di atas.'; }, { enableHighAccuracy: true, timeout: 15000 });
  });
  $('#axCari').addEventListener('input', function () {
    var q = plain(this.value.trim()), hasil = $('#axHasil'), sudah = {}; hasil.innerHTML = '';
    if (q.length < 2) return;
    $$('#hdNav a[href], .foot a[href]').forEach(function (a) {
      var nama = (($('b', a) || a).textContent || '').trim();
      if (hasil.children.length >= 6 || sudah[a.href] || plain(a.textContent).indexOf(q) < 0) return;
      sudah[a.href] = 1;
      var li = d.createElement('li'), l = d.createElement('a'); l.href = a.href; l.textContent = nama; li.appendChild(l); hasil.appendChild(li);
    });
    if (!hasil.children.length) hasil.innerHTML = '<li>Tidak ditemukan. Coba kata lain.</li>';
  });
  function buildStructure() {
    var list = $('#axHeadingList'); list.innerHTML = '';
    var headings = $$('#isi h1,#isi h2,#isi h3,#isi h4');
    if (!headings.length) { var li = d.createElement('li'); li.textContent = 'Belum ada judul pada halaman ini.'; list.appendChild(li); return; }
    headings.forEach(function (heading, index) {
      if (!heading.id) heading.id = 'ax-heading-' + index;
      var li = d.createElement('li'), a = d.createElement('a'); a.href = '#' + heading.id; a.textContent = heading.textContent.trim() || 'Judul tanpa teks';
      a.style.marginLeft = Math.max(0, Number(heading.tagName.slice(1)) - 1) * 10 + 'px';
      a.addEventListener('click', function (event) { event.preventDefault(); heading.scrollIntoView({ behavior: state.extras.motion ? 'auto' : 'smooth', block: 'start' }); heading.setAttribute('tabindex', '-1'); heading.focus({ preventScroll: true }); });
      li.appendChild(a); list.appendChild(li);
    });
  }
  function handleTool(key) {
    if (key === 'structure' && state.tools.structure) buildStructure();
    if (key === 'reader') announce(state.tools.reader ? 'Screen Reader aktif: pilih teks atau gunakan tombol Bacakan halaman.' : 'Screen Reader dinonaktifkan.');
    else if (key === 'pdf') {
      var links = $$('#isi a[href]').filter(function (a) { return /\.pdf(?:$|[?#])/i.test(a.href); });
      announce(links.length ? 'Ditemukan ' + links.length + ' tautan PDF. Pembacaan PDF menggunakan pembaca bawaan browser.' : 'Tidak ditemukan tautan PDF pada halaman ini.');
      if (links[0]) { links[0].setAttribute('data-ax-pdf-found', 'true'); links[0].scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    } else if (key === 'focus') announce(state.tools.focus ? 'Super Focus aktif: arahkan kursor ke bagian yang ingin dibaca.' : 'Super Focus dinonaktifkan.');
    else if (key === 'guide') announce(state.tools.guide ? 'Reading Guide aktif. Gerakkan kursor atau jari untuk memindahkan garis bantu.' : 'Reading Guide dinonaktifkan.');
    else if (key === 'cursor') announce(state.tools.cursor ? 'Big Cursor aktif.' : 'Big Cursor dinonaktifkan.');
  }
  $('#axReset').addEventListener('click', function () { stopSpeech(); state = defaultState(); apply(); $$('video[autoplay]').forEach(function (v) { if (v.dataset.axWasPlaying === '1') { v.play().catch(function () {}); delete v.dataset.axWasPlaying; } }); announce('Semua pengaturan telah dikembalikan ke kondisi awal.'); });

  /* Reading guide and focus tracking */
  var guide = $('#axGuide'), mask = $('#axMask');
  function track(y) {
    if (state.tools.guide) guide.style.top = y + 'px';
    if (state.tools.focus) { mask.style.setProperty('--mt', Math.max(0, y - 72) + 'px'); mask.style.setProperty('--mb', (y + 72) + 'px'); }
  }
  d.addEventListener('mousemove', function (event) { if (state.tools.guide || state.tools.focus) track(event.clientY); }, { passive: true });
  d.addEventListener('touchmove', function (event) { if ((state.tools.guide || state.tools.focus) && event.touches[0]) track(event.touches[0].clientY); }, { passive: true });
  var focusTarget = null;
  d.addEventListener('mouseover', function (event) {
    if (!state.tools.focus || panel.contains(event.target)) return;
    var target = event.target.closest('#isi section,#isi article,#isi p,#isi h1,#isi h2,#isi h3, .foot > .wrap > .fgrid > div');
    if (focusTarget) focusTarget.classList.remove('ax-focus-target');
    focusTarget = target; if (focusTarget) focusTarget.classList.add('ax-focus-target');
  });

  /* Speech synthesis: user-initiated only */
  function pickVoice() { if (!window.speechSynthesis) return; var voices = speechSynthesis.getVoices(); speechVoice = voices.filter(function (v) { return /^id/i.test(v.lang); })[0] || null; }
  if (window.speechSynthesis) { pickVoice(); speechSynthesis.onvoiceschanged = pickVoice; }
  function stopSpeech() { if (window.speechSynthesis) speechSynthesis.cancel(); if (activeRead) activeRead.classList.remove('ax-reading'); activeRead = null; }
  function speak(text, element) {
    if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) { announce('Fitur suara tidak didukung browser ini.'); return; }
    stopSpeech(); var utterance = new SpeechSynthesisUtterance(text.slice(0, 12000)); utterance.lang = 'id-ID'; utterance.rate = 0.95; if (speechVoice) utterance.voice = speechVoice;
    activeRead = element || null; if (activeRead) activeRead.classList.add('ax-reading');
    utterance.onend = utterance.onerror = function () { if (activeRead) activeRead.classList.remove('ax-reading'); activeRead = null; };
    speechSynthesis.speak(utterance);
  }
  $('#axReadPage').addEventListener('click', function () { var content = $('#isi') || d.body; speak(content.innerText.replace(/\s+/g, ' ').trim(), null); announce('Pembacaan halaman dimulai.'); });
  $('#axStopRead').addEventListener('click', function () { stopSpeech(); announce('Pembacaan suara dihentikan.'); });
  d.addEventListener('click', function (event) {
    if (!state.tools.reader || panel.contains(event.target) || event.target === fab) return;
    var element = event.target.closest('#isi p,#isi h1,#isi h2,#isi h3,#isi h4,#isi li,#isi a,#isi button,#isi td,#isi dd');
    if (!element) return;
    if (element === activeRead && element.tagName === 'A') { stopSpeech(); return; }
    var text = (element.getAttribute('aria-label') || element.innerText || '').trim(); if (!text) return;
    if (element.tagName === 'A') event.preventDefault();
    speak(text, element); announce('Membacakan: ' + text.slice(0, 90));
  }, true);

  /* Pause decorative auto media without destroying page scripts. */
  $$('video[autoplay]').forEach(function (video) { video.addEventListener('play', function () { if (state.extras.media) { video.dataset.axWasPlaying = '1'; video.pause(); } }); });
  var applyMedia = function () { watchMedia(); if (state.extras.media) { $$('video[autoplay]').forEach(function (v) { if (!v.paused) v.dataset.axWasPlaying = '1'; v.pause(); }); } };
  var observer = new MutationObserver(function () { if (state.extras.media) applyMedia(); });
  /* Pengamat DOM hanya jalan setelah 'Pause Auto Media' dipakai: halaman biasa tidak terbebani. */
  var watching = false;
  function watchMedia() { if (!watching) { watching = true; observer.observe(d.body, { childList: true, subtree: true }); } }
  $$('[data-extra="media"]', panel).forEach(function (input) { input.addEventListener('change', function () { if (input.checked) applyMedia(); else $$('video[autoplay]').forEach(function (v) { if (v.dataset.axWasPlaying === '1') { v.play().catch(function () {}); delete v.dataset.axWasPlaying; } }); }); });

  if (state.tools.structure) buildStructure();
  apply();
  if (state.extras.media) applyMedia();
})();
