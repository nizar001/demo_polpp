/* SI-PRAJA · editor surat: toolbar, kolom otomatis {{...}}, logo geser & ubah ukuran */
(function () {
  'use strict';
  var paper = document.getElementById('paper');
  if (!paper) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var CFG = window.EDITOR || {};
  var BASE = (window.APP && APP.base) || '';
  var FIXED = ['nomor', 'tanggal', 'sifat', 'lampiran', 'perihal', 'tujuan'];
  var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var dirtyFlag = false, selected = null, savedRange = null;
  var view = { zoom: 1 };   // diisi modul tampilan di bagian bawah
  function dirty() { dirtyFlag = true; var s = $('#dirty-ind'); if (s) s.hidden = false; }
  function clean() { dirtyFlag = false; var s = $('#dirty-ind'); if (s) s.hidden = true; }
  window.addEventListener('beforeunload', function (e) { if (dirtyFlag) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------- Kolom {{...}} ---------- */
  function tglId(v) { if (!v) return ''; var p = v.split('-'); return parseInt(p[2], 10) + ' ' + BULAN[parseInt(p[1], 10) - 1] + ' ' + p[0]; }
  function fieldVal(k) {
    var el = $('[data-field="' + k + '"]'); if (!el) return null;
    return k === 'tanggal' ? tglId(el.value) : el.value;
  }
  function setBind(k, v) {
    $$('[data-bind="' + k + '"]', paper).forEach(function (el) {
      el.textContent = v ? v : '{{' + k + '}}';
      el.classList.toggle('unfilled', !v);
    });
  }
  function wrapTokens() {
    var w = document.createTreeWalker(paper, NodeFilter.SHOW_TEXT, null), nodes = [], n;
    while ((n = w.nextNode())) {
      if (/\{\{\s*[a-z0-9_]+\s*\}\}/i.test(n.nodeValue) && !(n.parentNode.closest && n.parentNode.closest('[data-bind]'))) nodes.push(n);
    }
    nodes.forEach(function (n) {
      var frag = document.createDocumentFragment(), s = n.nodeValue, re = /\{\{\s*([a-z0-9_]+)\s*\}\}/ig, last = 0, m;
      while ((m = re.exec(s))) {
        if (m.index > last) frag.appendChild(document.createTextNode(s.slice(last, m.index)));
        var sp = document.createElement('span');
        sp.setAttribute('data-bind', m[1].toLowerCase()); sp.textContent = '{{' + m[1].toLowerCase() + '}}';
        frag.appendChild(sp); last = m.index + m[0].length;
      }
      if (last < s.length) frag.appendChild(document.createTextNode(s.slice(last)));
      n.parentNode.replaceChild(frag, n);
    });
  }
  function markUnfilled() {
    $$('[data-bind]', paper).forEach(function (el) {
      var k = el.getAttribute('data-bind');
      el.classList.toggle('unfilled', el.textContent.trim() === '{{' + k + '}}');
    });
  }
  function unresolvedCount() {
    var t = paper.innerText || paper.textContent, m = t.match(/\{\{\s*[a-z0-9_]+\s*\}\}/gi);
    return m ? m.length : 0;
  }
  function label(k) { var s = k.replace(/_/g, ' '); return s.charAt(0).toUpperCase() + s.slice(1); }
  function buildCustomFields() {
    var box = $('#custom-fields'); if (!box) return;
    var keys = [], seen = {};
    $$('[data-bind]', paper).forEach(function (el) {
      var k = el.getAttribute('data-bind');
      if (FIXED.indexOf(k) === -1 && !seen[k]) { seen[k] = 1; keys.push({ k: k, v: el.textContent.trim() === '{{' + k + '}}' ? '' : el.textContent }); }
    });
    var keep = {};
    $$('input[data-custom]', box).forEach(function (i) { keep[i.dataset.custom] = i.value; });
    box.innerHTML = '';
    $('#custom-card') && ($('#custom-card').hidden = keys.length === 0);
    keys.forEach(function (o) {
      var d = document.createElement('div'); d.className = 'field';
      var l = document.createElement('label'); l.className = 'lbl'; l.textContent = label(o.k);
      var i = document.createElement('input'); i.className = 'inp'; i.dataset.custom = o.k; i.value = keep[o.k] !== undefined ? keep[o.k] : o.v;
      i.addEventListener('input', function () { setBind(o.k, i.value.trim() ? i.value : ''); dirty(); });
      d.appendChild(l); d.appendChild(i); box.appendChild(d);
    });
  }
  function syncFixed() { FIXED.forEach(function (k) { var v = fieldVal(k); if (v !== null) setBind(k, v); }); }
  $$('[data-field]').forEach(function (el) {
    el.addEventListener('input', function () { var k = el.dataset.field; setBind(k, fieldVal(k)); dirty(); });
    el.addEventListener('change', function () { var k = el.dataset.field; setBind(k, fieldVal(k)); dirty(); });
  });

  /* ---------- Toolbar ---------- */
  function rememberRange() {
    var sel = window.getSelection();
    if (sel && sel.rangeCount && paper.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0).cloneRange();
  }
  function restoreRange() {
    if (!savedRange) return;
    try { var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(savedRange); } catch (e) {}
  }
  function exec(cmd, val) {
    paper.focus(); restoreRange(); document.execCommand(cmd, false, val || null); rememberRange(); dirty();
  }
  $$('.toolbar [data-cmd]').forEach(function (b) {
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });
    b.addEventListener('click', function () { exec(b.dataset.cmd); refreshState(); });
  });
  function refreshState() {
    $$('.toolbar [data-cmd]').forEach(function (b) {
      var c = b.dataset.cmd; if (!/^(bold|italic|underline|justify)/.test(c)) return;
      try { b.classList.toggle('active', document.queryCommandState(c)); } catch (e) {}
    });
  }
  document.addEventListener('selectionchange', function () { rememberRange(); refreshState(); });
  var fs = $('#tb-size');
  if (fs) fs.addEventListener('change', function () {
    var pt = fs.value; if (!pt) return;
    paper.focus(); document.execCommand('fontSize', false, '7');
    $$('font[size="7"]', paper).forEach(function (f) { var s = document.createElement('span'); s.style.fontSize = pt + 'pt'; s.innerHTML = f.innerHTML; f.parentNode.replaceChild(s, f); });
    fs.value = ''; dirty();
  });
  var fontPick = $('#tb-font');
  if (fontPick) {
    fontPick.addEventListener('mousedown', rememberRange);
    fontPick.addEventListener('change', function () { var f = fontPick.value; if (f) exec('fontName', f); fontPick.value = ''; });
  }
  ['#tb-color', '#tb-highlight', '#tb-lineheight'].forEach(function (sel) {
    var el = $(sel); if (el) el.addEventListener('mousedown', rememberRange);
  });
  var fore = $('#tb-color');
  if (fore) fore.addEventListener('change', function () { exec('foreColor', fore.value); });
  var hi = $('#tb-highlight');
  if (hi) hi.addEventListener('change', function () { exec('hiliteColor', hi.value); });
  var line = $('#tb-lineheight');
  if (line) line.addEventListener('change', function () {
    var v = line.value; if (!v) return;
    paper.focus(); restoreRange();
    var sel = window.getSelection(), node = sel && sel.rangeCount ? sel.anchorNode : null;
    var block = node ? (node.nodeType === 1 ? node : node.parentElement) : null;
    while (block && block !== paper && !/^(P|DIV|LI|H[1-6])$/.test(block.tagName)) block = block.parentElement;
    if (!block || block === paper) { document.execCommand('formatBlock', false, 'p'); sel = window.getSelection(); node = sel && sel.rangeCount ? sel.anchorNode : null; block = node ? (node.nodeType === 1 ? node : node.parentElement) : null; while (block && block !== paper && !/^(P|DIV|LI|H[1-6])$/.test(block.tagName)) block = block.parentElement; }
    if (block && block !== paper) { block.style.lineHeight = v; dirty(); rememberRange(); }
    line.value = '';
  });
  var pageBreak = $('#tb-break');
  if (pageBreak) {
    pageBreak.addEventListener('mousedown', function (e) { e.preventDefault(); });
    pageBreak.addEventListener('click', function () { exec('insertHTML', '<div class="page-break" style="page-break-before:always;break-before:page"><br></div><p><br></p>'); });
  }
  var tbl = $('#tb-table');
  if (tbl) tbl.addEventListener('click', function () {
    var r = parseInt(prompt('Jumlah baris:', '3'), 10), c = parseInt(prompt('Jumlah kolom:', '3'), 10);
    if (!r || !c || r > 30 || c > 10) return;
    var h = '<table style="width:100%;border-collapse:collapse" border="1" cellpadding="4"><tbody>';
    for (var i = 0; i < r; i++) { h += '<tr>'; for (var j = 0; j < c; j++) h += '<td style="border:1px solid #000;padding:4px">&nbsp;</td>'; h += '</tr>'; }
    exec('insertHTML', h + '</tbody></table><p><br></p>');
  });
  var ttd = $('#tb-ttd');
  function htmlEsc(s) { return String(s || '').replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c]; }); }
  if (ttd) ttd.addEventListener('click', function () {
    var nm=$('#f-ttd-nama'), jb=$('#f-ttd-jabatan'), pk=$('#f-ttd-pangkat'), nip=$('#f-ttd-nip');
    if (!nm || !nm.value.trim()) { if (CFG.ttd) exec('insertHTML', CFG.ttd); return; }
    var dateValue=$('#f-tgl') ? $('#f-tgl').value : '', parts=dateValue.split('-'), date=parts.length===3 ? (parseInt(parts[2],10)+' '+BULAN[parseInt(parts[1],10)-1]+' '+parts[0]) : '';
    var city=(window.EDITOR && EDITOR.city) || 'Majalengka';
    var h='<div style="margin-top:28px;margin-left:50%;text-align:center;line-height:1.35"><div>'+htmlEsc(city)+', '+date+'</div><div>'+htmlEsc(jb ? jb.value : '')+'</div><div style="height:70px"></div><div><b><u>'+htmlEsc(nm.value)+'</u></b></div><div>'+htmlEsc(pk ? pk.value : '')+'</div><div>'+(nip && nip.value.trim() ? 'NIP. '+htmlEsc(nip.value) : '')+'</div></div><p><br></p>' ;
    exec('insertHTML', h);
  });
  var signerPick=$('#f-ttd-pilih');
  if (signerPick) signerPick.addEventListener('change',function(){var o=signerPick.options[signerPick.selectedIndex];[['nama','f-ttd-nama'],['jabatan','f-ttd-jabatan'],['pangkat','f-ttd-pangkat'],['nip','f-ttd-nip']].forEach(function(p){var el=$('#'+p[1]);if(el)el.value=o.getAttribute('data-'+p[0])||'';});dirty();});
  ['#f-ttd-nama','#f-ttd-jabatan','#f-ttd-pangkat','#f-ttd-nip','#f-jenis'].forEach(function(sel){var el=$(sel);if(el)el.addEventListener('input',dirty);});
  var kopBtn = $('#tb-kop');
  if (kopBtn) kopBtn.addEventListener('click', function () {
    if (!CFG.kop) return;
    window.confirmBox('Kop surat akan diganti sesuai Profil Instansi terbaru. Logo yang sudah Anda geser akan kembali ke posisi awal. Lanjutkan?', 'Perbarui kop surat?', 'Ya, perbarui').then(function (ok) {
      if (!ok) return;
      var tmp = document.createElement('div'); tmp.innerHTML = CFG.kop;
      var nk = tmp.firstChild, old = $('.kop', paper);
      if (old) old.parentNode.replaceChild(nk, old); else paper.insertBefore(nk, paper.firstChild);
      selectLogo(null); dirty();
    });
  });
  $$('[data-token]').forEach(function (b) {
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });
    b.addEventListener('click', function () { exec('insertText', '{{' + b.dataset.token + '}}'); });
  });
  var addTok = $('#add-token');
  if (addTok) addTok.addEventListener('click', function () {
    var k = (prompt('Nama kolom baru (huruf kecil, tanpa spasi). Contoh: nama_pegawai', '') || '').toLowerCase().replace(/[^a-z0-9_]+/g, '_').replace(/^_+|_+$/g, '');
    if (k) exec('insertText', '{{' + k + '}}');
  });
  paper.addEventListener('input', dirty);
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
  paper.addEventListener('keydown', function (e) {
    if (e.key !== 'Tab' || e.ctrlKey || e.altKey || e.metaKey) return;
    e.preventDefault();
    var sel = window.getSelection(), n = sel && sel.anchorNode, inLi = n && (n.nodeType === 1 ? n : n.parentElement).closest && (n.nodeType === 1 ? n : n.parentElement).closest('li');
    if (inLi) document.execCommand(e.shiftKey ? 'outdent' : 'indent'); else if (!e.shiftKey) document.execCommand('insertText', false, '\u2003\u2003');
  });
  paper.addEventListener('paste', function (e) {
    e.preventDefault();
    var t = (e.clipboardData || window.clipboardData).getData('text/plain');
    document.execCommand('insertText', false, t);
  });

  /* ---------- Logo: geser, ubah ukuran, tambah ---------- */
  var tools = $('#logo-tools'), size = $('#lg-size'), sizeV = $('#lg-size-v');
  function selectLogo(img) {
    if (selected) selected.classList.remove('selected');
    selected = img;
    if (img) { img.classList.add('selected'); if (tools) { tools.hidden = false; size.value = Math.round(img.offsetWidth); if (sizeV) sizeV.textContent = size.value + ' px'; } }
    else if (tools) tools.hidden = true;
    if (view.fitHeight) view.fitHeight();
  }
  paper.addEventListener('pointerdown', function (e) {
    var img = e.target.closest && e.target.closest('img[data-logo]');
    if (!img) { selectLogo(null); return; }
    e.preventDefault(); selectLogo(img);
    var kop = img.closest('.kop'); if (!kop) return;
    var r = { width: kop.clientWidth, height: kop.offsetHeight }, z = view.zoom || 1, sx = e.clientX, sy = e.clientY, ol = parseFloat(img.style.left) || 0, ot = parseFloat(img.style.top) || 0;
    try { img.setPointerCapture(e.pointerId); } catch (x) {}
    function mv(ev) {
      var l = ol + (ev.clientX - sx) / z, t = ot + (ev.clientY - sy) / z;
      l = Math.max(-10, Math.min(r.width - img.offsetWidth + 10, l)); t = Math.max(-10, Math.min(r.height - img.offsetHeight + 10, t));
      img.style.left = Math.round(l) + 'px'; img.style.top = Math.round(t) + 'px'; img.style.right = ''; dirty();
    }
    function up() { img.removeEventListener('pointermove', mv); img.removeEventListener('pointerup', up); img.removeEventListener('pointercancel', up); }
    img.addEventListener('pointermove', mv); img.addEventListener('pointerup', up); img.addEventListener('pointercancel', up);
  });
  paper.addEventListener('dragstart', function (e) { if (e.target.matches && e.target.matches('img[data-logo]')) e.preventDefault(); });
  if (size) size.addEventListener('input', function () { if (!selected) return; selected.style.width = size.value + 'px'; selected.style.height = 'auto'; if (sizeV) sizeV.textContent = size.value + ' px'; dirty(); });
  function place(side) {
    if (!selected) return; var kop = selected.closest('.kop'); if (!kop) return;
    selected.style.left = side === 'l' ? '2px' : Math.max(0, kop.clientWidth - selected.offsetWidth - 2) + 'px'; dirty();
  }
  var b;
  if ((b = $('#lg-left'))) b.addEventListener('click', function () { place('l'); });
  if ((b = $('#lg-right'))) b.addEventListener('click', function () { place('r'); });
  if ((b = $('#lg-top'))) b.addEventListener('click', function () { if (selected) { selected.style.top = '4px'; dirty(); } });
  if ((b = $('#lg-dup'))) b.addEventListener('click', function () {
    if (!selected) return; var c = selected.cloneNode(true); c.classList.remove('selected');
    c.style.left = (parseFloat(selected.style.left) + 18) + 'px'; c.style.top = (parseFloat(selected.style.top) + 18) + 'px';
    selected.parentNode.insertBefore(c, selected.nextSibling); selectLogo(c); dirty();
  });
  if ((b = $('#lg-del'))) b.addEventListener('click', function () { if (selected) { selected.remove(); selectLogo(null); dirty(); } });
  document.addEventListener('keydown', function (e) {
    if (!selected || document.activeElement !== paper && !selected.matches('.selected')) return;
    var step = e.shiftKey ? 10 : 2, dx = 0, dy = 0;
    if (e.key === 'ArrowLeft') dx = -step; else if (e.key === 'ArrowRight') dx = step; else if (e.key === 'ArrowUp') dy = -step; else if (e.key === 'ArrowDown') dy = step; else return;
    if (!window.getSelection().isCollapsed) return;
    if (e.target !== document.body && e.target !== paper) return;
    e.preventDefault(); selected.style.left = ((parseFloat(selected.style.left) || 0) + dx) + 'px'; selected.style.top = ((parseFloat(selected.style.top) || 0) + dy) + 'px'; dirty();
  });

  function addLogo(src) {
    var kop = $('.kop', paper);
    if (!kop) { window.toast('Surat ini belum punya kop. Klik tombol "Kop" di toolbar untuk memasangnya.', 'error'); return; }
    var n = $$('img[data-logo]', kop).length, img = document.createElement('img');
    img.setAttribute('data-logo', '1'); img.alt = 'Logo'; img.src = src;
    img.style.cssText = 'position:absolute;top:4px;width:92px;height:auto;left:' + (n % 2 === 0 ? 2 : Math.max(0, kop.clientWidth - 94)) + 'px';
    kop.insertBefore(img, kop.firstChild); selectLogo(img); dirty();
  }
  var pop = $('#logo-pop'), addBtn = $('#kop-add'), grid = $('#logo-grid'), loaded = false;
  function api(a, fd) {
    var o = fd ? { method: 'POST', body: fd, credentials: 'same-origin' } : { credentials: 'same-origin' };
    return fetch(BASE + '/admin/api.php?a=' + a, o).then(function (r) { return r.json(); });
  }
  function renderLogos(list) {
    grid.innerHTML = '';
    if (!list.length) { grid.innerHTML = '<p class="hint" style="grid-column:1/-1">Belum ada logo tersimpan.</p>'; return; }
    list.forEach(function (it) {
      var bt = document.createElement('button'); bt.type = 'button'; bt.title = it.nama;
      var im = document.createElement('img'); im.src = it.url; im.alt = it.nama; bt.appendChild(im);
      bt.addEventListener('click', function () { addLogo(it.url); pop.hidden = true; });
      grid.appendChild(bt);
    });
  }
  if (addBtn && pop) {
    addBtn.addEventListener('click', function (e) {
      e.stopPropagation(); pop.hidden = !pop.hidden;
      if (!pop.hidden && !loaded) api('logo_list').then(function (r) { loaded = true; renderLogos(r.items || []); }).catch(function () { grid.innerHTML = '<p class="hint">Gagal memuat logo.</p>'; });
    });
    document.addEventListener('click', function (e) { if (!pop.hidden && !pop.contains(e.target) && e.target !== addBtn) pop.hidden = true; });
    var up = $('#logo-file');
    if (up) up.addEventListener('change', function () {
      if (!up.files.length) return;
      var fd = new FormData(); fd.append('file', up.files[0]); fd.append('_csrf', APP.csrf);
      var nm = $('#logo-name'); fd.append('nama', nm && nm.value ? nm.value : up.files[0].name.replace(/\.[^.]+$/, ''));
      api('logo_upload', fd).then(function (r) {
        if (!r.ok) { window.toast(r.error || 'Gagal mengunggah logo.', 'error'); return; }
        loaded = false; addLogo(r.item.url); pop.hidden = true; if (nm) nm.value = ''; up.value = '';
        window.toast('Logo diunggah dan ditambahkan ke surat.');
      }).catch(function () { window.toast('Gagal mengunggah logo.', 'error'); });
    });
  }

  /* ---------- Template & penyimpanan ---------- */
  function cleanHtml() {
    var c = paper.cloneNode(true);
    $$('.selected,.unfilled', c).forEach(function (el) { el.classList.remove('selected'); el.classList.remove('unfilled'); if (!el.getAttribute('class')) el.removeAttribute('class'); });
    $$('[contenteditable]', c).forEach(function (el) { el.removeAttribute('contenteditable'); });
    $$('.pg-gap', c).forEach(function (el) { el.remove(); });
    return c.innerHTML;
  }
  window.PaperEditor = {
    html: cleanHtml, dirty: dirty, clean: clean, unresolved: unresolvedCount,
    refresh: function () { wrapTokens(); buildCustomFields(); markUnfilled(); },
    sync: syncFixed, deselect: function () { selectLogo(null); },
    setHtml: function (h) { paper.innerHTML = h; if (!CFG.template) { wrapTokens(); syncFixed(); buildCustomFields(); } markUnfilled(); selectLogo(null); dirty(); if (view.repaginate) view.repaginate(); },
  };
  window.addEventListener('beforeprint', function () { selectLogo(null); });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); var s = $('#btn-save'); if (s) s.click(); }
  });

  if (!CFG.template) { wrapTokens(); syncFixed(); buildCustomFields(); }
  markUnfilled();
  paper.querySelectorAll('img[data-logo]').forEach(function (i) { i.setAttribute('draggable', 'false'); });

  /* ---------- Tampilan ala Word: halaman A4 berpaginasi, zoom, penggaris, bilah status ---------- */
  (function () {
    var wrap = $('#paper-wrap'), zoomer = $('#zoomer'), ruler = $('#ruler');
    if (!wrap || !zoomer) return;
    var MM = 96 / 25.4, PH = 297 * MM, GAP = 18, P = PH + GAP, MT = 20 * MM, MB = 20 * MM, ML = 30, MR = 20, W = 210 * MM;
    var rng = $('#z-range'), zval = $('#z-val'), stPage = $('#st-page'), stWords = $('#st-words'), timer = null, fitMode = true;
    var pages = 1;

    /* Penggaris (cm) */
    if (ruler) {
      var inner = document.createElement('div'); inner.className = 'r-in'; inner.style.left = ML + 'mm'; inner.style.width = (210 - ML - MR) + 'mm'; ruler.appendChild(inner);
      for (var mm = 0; mm <= 210 - ML - MR; mm += 5) {
        var t = document.createElement('i'); t.style.left = (ML + mm) + 'mm';
        if (mm % 10 === 0) { t.className = 'c'; if (mm > 0) { var b = document.createElement('b'); b.style.left = (ML + mm) + 'mm'; b.textContent = mm / 10; ruler.appendChild(b); } } else t.className = 'h';
        ruler.appendChild(t);
      }
    }

    /* Paginasi lunak: blok yang melewati batas bawah halaman didorong ke halaman berikutnya lewat spacer .pg-gap */
    function repaginate() {
      var kids = Array.prototype.slice.call(paper.children), i, c, sp, t, h, k, end, startNext, forced = -1;
      kids.forEach(function (n) { if (n.classList.contains('pg-gap') && n.style.height !== '0px') n.style.height = '0px'; });
      var blocks = kids.filter(function (n) { return !n.classList.contains('pg-gap'); });
      var need = [];
      for (i = 0; i < blocks.length; i++) {
        c = blocks[i];
        sp = c.previousElementSibling; if (sp && !sp.classList.contains('pg-gap')) sp = null;
        t = c.offsetTop; h = c.offsetHeight; k = Math.floor((t + 0.5) / P);
        end = k * P + PH - MB; startNext = (k + 1) * P + MT;
        var target = -1;
        if (forced >= 0) { target = forced * P + MT; forced = -1; if (t >= target - 1) target = -1; }
        else if (t + h > end + 0.5 && h <= PH - MT - MB && t > k * P + MT + 2) target = startNext;
        if (target >= 0) {
          if (!sp) { sp = document.createElement('div'); sp.className = 'pg-gap'; sp.setAttribute('contenteditable', 'false'); paper.insertBefore(sp, c); }
          sp.style.height = Math.round(target - t) + 'px';
          var drift = target - c.offsetTop;                      // koreksi margin yang tidak lagi menyatu
          if (Math.abs(drift) > 0.5) sp.style.height = Math.max(0, Math.round(target - t + drift)) + 'px';
          need.push(sp);
        }
        if (c.classList.contains('page-break')) forced = Math.floor((c.offsetTop + 1) / P) + 1;
      }
      Array.prototype.slice.call(paper.querySelectorAll(':scope > .pg-gap')).forEach(function (n) { if (need.indexOf(n) === -1) n.remove(); });
      var last = null; for (i = paper.children.length - 1; i >= 0; i--) if (!paper.children[i].classList.contains('pg-gap')) { last = paper.children[i]; break; }
      var bottom = last ? last.offsetTop + last.offsetHeight : 0;
      pages = Math.max(1, Math.floor(Math.max(0, bottom - 1) / P) + 1);
      paper.style.minHeight = (pages * P - GAP) + 'px';
      applyZoom(view.zoom, true); status();
    }
    function schedule() { clearTimeout(timer); timer = setTimeout(repaginate, 140); }

    /* Zoom: transform pada pembungkus, tinggi/lebar disesuaikan agar gulir benar */
    function applyZoom(z, silent) {
      z = Math.max(0.5, Math.min(2, z)); view.zoom = z;
      zoomer.style.transform = 'scale(' + z + ')';
      var avail = wrap.clientWidth - 36, left = Math.max(0, (avail - W * z) / 2);
      zoomer.style.marginLeft = left + 'px';
      zoomer.style.marginBottom = ((z - 1) * zoomer.offsetHeight) + 'px';
      if (rng) rng.value = Math.round(z * 100);
      if (zval) zval.textContent = Math.round(z * 100) + '%';
      if (!silent) status();
    }
    function fit() { applyZoom(Math.max(0.5, Math.min(1, (wrap.clientWidth - 36) / W))); fitMode = true; }
    function setZoom(z) { fitMode = false; applyZoom(z); }
    function status() {
      if (stPage) {
        var cur = 1, sel = window.getSelection();
        if (sel && sel.rangeCount && paper.contains(sel.anchorNode)) {
          var r = sel.getRangeAt(0), rc = r.getClientRects()[0], top;
          if (rc && rc.height) top = (rc.top - paper.getBoundingClientRect().top) / view.zoom;
          else { var el = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement; while (el && el.parentElement !== paper) el = el.parentElement; top = el ? el.offsetTop : 0; }
          cur = Math.min(pages, Math.max(1, Math.floor(top / P) + 1));
        }
        stPage.textContent = 'Halaman ' + cur + ' dari ' + pages;
      }
      if (stWords) { var tx = (paper.innerText || '').replace(/\{\{[^}]*\}\}/g, ' ').trim(); stWords.textContent = (tx ? tx.split(/\s+/).length : 0).toLocaleString('id-ID') + ' kata'; }
    }
    function fitHeight() {
      if (window.innerWidth < 900) { wrap.style.height = Math.round(window.innerHeight * 0.75) + 'px'; return; }
      var top = wrap.getBoundingClientRect().top + window.scrollY, sb = $('#statusbar'), h = window.innerHeight - (top - window.scrollY) - (sb ? sb.offsetHeight : 0) - 16;
      wrap.style.height = Math.max(440, Math.round(h)) + 'px';
    }
    view.repaginate = repaginate; view.fitHeight = fitHeight; view.setZoom = setZoom;

    paper.addEventListener('input', schedule);
    document.addEventListener('selectionchange', function () { if (document.activeElement === paper) status(); });
    paper.addEventListener('load', schedule, true);
    window.addEventListener('resize', function () { fitHeight(); if (fitMode) fit(); schedule(); });
    if (rng) rng.addEventListener('input', function () { setZoom(rng.value / 100); });
    var zi = $('#z-in'), zo = $('#z-out'), zf = $('#z-fit');
    if (zi) zi.addEventListener('click', function () { setZoom(view.zoom + 0.1); });
    if (zo) zo.addEventListener('click', function () { setZoom(view.zoom - 0.1); });
    if (zf) zf.addEventListener('click', fit);
    wrap.addEventListener('wheel', function (e) { if (!e.ctrlKey) return; e.preventDefault(); setZoom(view.zoom + (e.deltaY < 0 ? 0.05 : -0.05)); }, { passive: false });
    window.addEventListener('beforeprint', function () { Array.prototype.forEach.call(paper.querySelectorAll(':scope > .pg-gap'), function (n) { n.style.display = 'none'; }); });
    window.addEventListener('afterprint', function () { Array.prototype.forEach.call(paper.querySelectorAll(':scope > .pg-gap'), function (n) { n.style.display = ''; }); });

    fitHeight(); fit();
    repaginate();
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(repaginate);
    window.addEventListener('load', function () { fitHeight(); if (fitMode) fit(); repaginate(); });
  })();
})();
