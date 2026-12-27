/* Cangkang panel admin: tema siang/malam, menu ciut, notifikasi, animasi masuk, grafik. */
(function () {
  'use strict';
  var root = document.documentElement;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) {} return null; }

  /* ---------- tema siang / malam ---------- */
  var sw = $('#admTheme');
  function setTheme(t) {
    root.setAttribute('data-theme', t);
    store('adm-theme', t);
    if (sw) { sw.setAttribute('aria-checked', t === 'dark' ? 'true' : 'false'); }
    var m = document.querySelector('meta[name=theme-color]'); if (m) m.setAttribute('content', t === 'dark' ? '#0a0b0f' : '#f4f5f7');
    document.dispatchEvent(new CustomEvent('adm-theme', { detail: t }));
  }
  if (sw) {
    sw.setAttribute('aria-checked', root.getAttribute('data-theme') === 'dark' ? 'true' : 'false');
    sw.addEventListener('click', function (ev) {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      if (reduce) { setTheme(next); return; }
      if (document.startViewTransition) {
        var vt = document.startViewTransition(function () { setTheme(next); });
        vt.ready.then(function () {
          root.animate({ clipPath: ['inset(0 100% 0 0)', 'inset(0 0 0 0)'] },
            { duration: 700, easing: 'cubic-bezier(.65,0,.2,1)', pseudoElement: '::view-transition-new(root)' });
          root.animate({ transform: ['translateX(0)', 'translateX(6%)'], opacity: [1, .6] },
            { duration: 700, easing: 'cubic-bezier(.65,0,.2,1)', pseudoElement: '::view-transition-old(root)' });
        }).catch(function () {});
      } else {
        root.classList.add('theme-anim'); setTheme(next);
        setTimeout(function () { root.classList.remove('theme-anim'); }, 500);
      }
    });
  }

  /* ---------- menu samping: ciut / buka, laci di ponsel ---------- */
  var side = $('#admSide'), scrim = $('#admScrim'), burger = $('#admBurger');
  function laci(open) {
    if (!side) return;
    side.classList.toggle('open', open); if (scrim) scrim.classList.toggle('on', open);
    if (burger) burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (burger) burger.addEventListener('click', function () { laci(!side.classList.contains('open')); });
  if (scrim) scrim.addEventListener('click', function () { laci(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { laci(false); tutupBel(); } });

  /* ---------- notifikasi ---------- */
  var bell = $('#admBell'), pop = $('#admBellPop');
  function tutupBel() { if (pop && !pop.hidden) { pop.hidden = true; bell.setAttribute('aria-expanded', 'false'); } }
  if (bell && pop) {
    bell.addEventListener('click', function (e) { e.stopPropagation(); pop.hidden = !pop.hidden; bell.setAttribute('aria-expanded', pop.hidden ? 'false' : 'true'); });
    document.addEventListener('click', function (e) { if (!pop.contains(e.target)) tutupBel(); });
  }

  /* ---------- hitung naik ---------- */
  function countUp(el) {
    var to = parseFloat(el.getAttribute('data-count')), dec = parseInt(el.getAttribute('data-dec') || '0', 10);
    if (isNaN(to)) return;
    var suf = el.getAttribute('data-suf') || '';
    var fmt = function (v) { return v.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suf; };
    if (reduce) { el.textContent = fmt(to); return; }
    var t0 = performance.now(), dur = 1100;
    (function tick(t) {
      var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(to * e);
      if (p < 1) requestAnimationFrame(tick);
    })(t0);
  }

  /* ---------- animasi masuk setelah login ---------- */
  function siap() {
    root.classList.add('app-ready');
    $$('[data-count]').forEach(countUp);
  }
  var intro = root.classList.contains('intro-run');
  if (intro && !reduce) {
    try { sessionStorage.removeItem('adm-intro'); } catch (e) {}
    requestAnimationFrame(function () {
      root.classList.add('intro-go');                       // 1) panel biru menyusut ke tepi kiri
      setTimeout(function () { root.classList.add('intro-side'); }, 620);   // 2) menu samping dan header masuk
      setTimeout(siap, 1050);                               // 3) kartu naik, batang tumbuh
      setTimeout(function () { root.classList.remove('intro-run', 'intro-go', 'intro-side'); var i = $('#admIntro'); if (i) i.remove(); }, 2300);
    });
  } else {
    if (intro) { try { sessionStorage.removeItem('adm-intro'); } catch (e) {} root.classList.remove('intro-run'); var i0 = $('#admIntro'); if (i0) i0.remove(); }
    requestAnimationFrame(siap);
  }

  /* ---------- grafik batang dasbor ---------- */
  $$('.db-chart').forEach(function (box) {
    var data; try { data = JSON.parse(box.getAttribute('data-sets') || '{}'); } catch (e) { return; }
    var plot = $('.dc-plot', box), tip = $('.dc-tip', box), tabs = $$('[data-set]', box), cur = tabs.length ? tabs[0].getAttribute('data-set') : 'semua';
    function draw(key) {
      var s = data[key]; if (!s) return;
      var max = Math.max.apply(null, s.now.concat(s.prev, [1]));
      var nice = Math.max(4, Math.ceil(max / 4) * 4);
      var ax = $('.dc-axis', box); if (ax) ax.innerHTML = [4, 3, 2, 1, 0].map(function (i) { return '<span>' + Math.round(nice * i / 4) + '</span>'; }).join('');
      plot.innerHTML = s.label.map(function (lb, i) {
        var h = Math.max(s.now[i] / nice * 100, s.now[i] ? 6 : 2), g = Math.max(s.prev[i] / nice * 100, 3);
        var d = s.now[i] - s.prev[i], cls = d > 0 ? 'up' : (d < 0 ? 'down' : 'same');
        return '<div class="dc-col" tabindex="0" data-i="' + i + '" style="--i:' + i + '"><div class="dc-ghost" style="--h:' + g + '%"></div><div class="dc-bar ' + cls + '" style="--h:' + h + '%"><b>' + s.now[i] + '</b></div><span class="dc-lb">' + lb + '</span></div>';
      }).join('');
      var tot = s.now.reduce(function (a, b) { return a + b; }, 0), totp = s.prev.reduce(function (a, b) { return a + b; }, 0);
      var chip = $('.dc-delta', box);
      if (chip) {
        var diff = tot - totp, pct = totp ? Math.round(Math.abs(diff) / totp * 100) : null;
        chip.className = 'dc-delta ' + (diff > 0 ? 'up' : (diff < 0 ? 'down' : 'same'));
        chip.textContent = diff === 0 ? 'Sama dengan minggu lalu' : (diff > 0 ? '▲ ' : '▼ ') + (pct === null ? Math.abs(diff) + ' lebih banyak' : pct + '% ' + (diff > 0 ? 'naik' : 'turun')) + ' dari minggu lalu';
      }
      var tt = $('.dc-total', box); if (tt) tt.textContent = tot.toLocaleString('id-ID');
      box.classList.remove('replay'); void box.offsetWidth; box.classList.add('replay');
    }
    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        tabs.forEach(function (x) { x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
        cur = t.getAttribute('data-set'); draw(cur);
      });
    });
    function showTip(col) {
      var s = data[cur], i = +col.getAttribute('data-i');
      var d = s.now[i] - s.prev[i];
      tip.innerHTML = '<b>' + s.full[i] + '</b><span>' + s.now[i] + ' aktivitas</span><em class="' + (d > 0 ? 'up' : (d < 0 ? 'down' : '')) + '">' + (d === 0 ? 'Sama dengan minggu lalu (' + s.prev[i] + ')' : (d > 0 ? '▲ +' : '▼ ') + d + ' dari minggu lalu (' + s.prev[i] + ')') + '</em>';
      var pr = plot.getBoundingClientRect(), cr = col.getBoundingClientRect();
      tip.style.left = Math.min(Math.max(cr.left - pr.left + cr.width / 2, 80), pr.width - 80) + 'px';
      tip.hidden = false;
    }
    plot.addEventListener('mouseover', function (e) { var c = e.target.closest('.dc-col'); if (c) showTip(c); });
    plot.addEventListener('focusin', function (e) { var c = e.target.closest('.dc-col'); if (c) showTip(c); });
    plot.addEventListener('mouseleave', function () { tip.hidden = true; });
    plot.addEventListener('focusout', function () { tip.hidden = true; });
    draw(cur);
  });
})();

/* ===== Fitur bantu v9: Ctrl+K, alat tabel (cari, urut, CSV, cetak), toast, peringatan belum simpan ===== */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  /* ---------- Toast ---------- */
  var tw = document.createElement('div'); tw.className = 'toasts'; tw.setAttribute('aria-live', 'polite'); document.body.appendChild(tw);
  function toast(msg, tipe) {
    var t = document.createElement('div'); t.className = 'toast ' + (tipe || 'ok'); t.setAttribute('role', 'status');
    t.innerHTML = '<span class="ti">' + (tipe === 'error' ? '!' : '✓') + '</span><span>' + esc(msg) + '</span><button type="button" aria-label="Tutup">×</button>';
    tw.appendChild(t);
    var off = function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 320); };
    t.querySelector('button').onclick = off; setTimeout(off, 5200);
  }
  window.admToast = toast;
  $$('.admin-alert').forEach(function (a) { toast(a.textContent.trim(), a.classList.contains('error') ? 'error' : 'ok'); a.classList.add('sudah-toast'); });

  /* ---------- Ctrl+K ---------- */
  var items = [];
  $$('#admSide .side-nav a').forEach(function (a) {
    var g = a.parentNode.querySelector('.side-h'); var t = a.querySelector('.t');
    items.push({ n: t ? t.textContent.trim() : a.textContent.trim(), h: a.getAttribute('href'), g: 'Menu' });
  });
  var base = (items[0] && items[0].h.replace(/admin\/.*$/, '')) || '/';
  [['Tulis berita baru', base + 'admin/berita.php'], ['Tambah agenda', base + 'admin/agenda.php'], ['Unggah foto galeri', base + 'admin/galeri.php'], ['Lihat website', base + 'index.php']]
    .forEach(function (x) { items.push({ n: x[0], h: x[1], g: 'Aksi cepat' }); });
  items.push({ n: 'Ganti mode siang / malam', fn: function () { var b = $('#admTheme'); if (b) b.click(); }, g: 'Aksi cepat' });
  var dlg = document.createElement('div'); dlg.className = 'cmdk'; dlg.hidden = true;
  dlg.innerHTML = '<div class="cmdk-box" role="dialog" aria-modal="true" aria-label="Cari menu dan aksi"><input type="text" placeholder="Ketik nama menu atau aksi…" aria-label="Cari" autocomplete="off"><ul role="listbox"></ul><p class="cmdk-f"><span><kbd>↑</kbd><kbd>↓</kbd> pilih</span><span><kbd>Enter</kbd> buka</span><span><kbd>Esc</kbd> tutup</span></p></div>';
  document.body.appendChild(dlg);
  var ci = $('input', dlg), cl = $('ul', dlg), cur = 0, hasil = [], lastFocus = null;
  function skor(n, q) { n = n.toLowerCase(); if (!q) return 1; var i = n.indexOf(q); if (i > -1) return 100 - i; var p = 0; for (var k = 0; k < q.length; k++) { p = n.indexOf(q[k], p); if (p < 0) return 0; p++; } return 1; }
  function gambar() {
    var q = ci.value.trim().toLowerCase();
    hasil = items.map(function (it) { return { it: it, s: skor(it.n, q) }; }).filter(function (x) { return x.s > 0; }).sort(function (a, b) { return b.s - a.s; }).map(function (x) { return x.it; }).slice(0, 12);
    if (cur >= hasil.length) cur = 0;
    cl.innerHTML = hasil.length ? hasil.map(function (it, i) { return '<li role="option" data-i="' + i + '"' + (i === cur ? ' class="on" aria-selected="true"' : '') + '><span>' + esc(it.n) + '</span><small>' + it.g + '</small></li>'; }).join('') : '<li class="none">Tidak ada yang cocok.</li>';
  }
  function pilih(i) { var it = hasil[i]; if (!it) return; tutup(); if (it.fn) it.fn(); else location.href = it.h; }
  function buka() { lastFocus = document.activeElement; dlg.hidden = false; ci.value = ''; cur = 0; gambar(); requestAnimationFrame(function () { dlg.classList.add('show'); ci.focus(); }); }
  function tutup() { dlg.classList.remove('show'); setTimeout(function () { dlg.hidden = true; }, reduce ? 0 : 180); if (lastFocus && lastFocus.focus) try { lastFocus.focus(); } catch (e) {} }
  ci.addEventListener('input', function () { cur = 0; gambar(); });
  ci.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); cur = (cur + 1) % Math.max(1, hasil.length); gambar(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); cur = (cur - 1 + hasil.length) % Math.max(1, hasil.length); gambar(); }
    else if (e.key === 'Enter') { e.preventDefault(); pilih(cur); }
    else if (e.key === 'Escape') { tutup(); }
  });
  cl.addEventListener('click', function (e) { var li = e.target.closest('li[data-i]'); if (li) pilih(+li.getAttribute('data-i')); });
  dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) tutup(); });
  var tb = $('#admCmdk'); if (tb) tb.addEventListener('click', buka);
  document.addEventListener('keydown', function (e) {
    var tag = (e.target.tagName || '').toLowerCase(), edit = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); dlg.hidden ? buka() : tutup(); }
    else if (e.key === '/' && !edit && dlg.hidden) { e.preventDefault(); buka(); }
    else if (e.key === 'Escape' && !dlg.hidden) tutup();
  });

  /* ---------- Alat tabel ---------- */
  var judulHal = (document.title || 'data').split('·')[0].trim();
  function teks(td) { return (td.innerText || td.textContent || '').replace(/\s+/g, ' ').trim(); }
  function csv(tbl, baris) {
    var h = $$('thead th', tbl).map(teks), out = [h];
    baris.forEach(function (tr) { out.push($$('td', tr).map(teks)); });
    var s = out.map(function (r) { return r.map(function (c) { return '"' + c.replace(/"/g, '""') + '"'; }).join(';'); }).join('\r\n');
    var b = new Blob(['\ufeff' + s], { type: 'text/csv;charset=utf-8' }), a = document.createElement('a');
    a.href = URL.createObjectURL(b); a.download = judulHal.toLowerCase().replace(/[^a-z0-9]+/g, '-') + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 2000);
    toast('Berkas CSV diunduh (' + baris.length + ' baris).');
  }
  function cetak(tbl, baris) {
    var w = window.open('', '_blank'); if (!w) { toast('Pop-up diblokir. Izinkan pop-up untuk mencetak.', 'error'); return; }
    var head = $$('thead th', tbl).map(function (th) { return '<th>' + esc(teks(th)) + '</th>'; }).join('');
    var body = baris.map(function (tr) { return '<tr>' + $$('td', tr).map(function (td) { return '<td>' + esc(teks(td)) + '</td>'; }).join('') + '</tr>'; }).join('');
    w.document.write('<!doctype html><meta charset="utf-8"><title>' + esc(judulHal) + '</title><style>body{font:13px system-ui,sans-serif;margin:24px;color:#111}h1{font-size:18px;margin:0 0 4px}p{margin:0 0 14px;color:#555}table{border-collapse:collapse;width:100%}th,td{border:1px solid #bbb;padding:6px 8px;text-align:left;vertical-align:top}th{background:#eee}</style><h1>' + esc(judulHal) + '</h1><p>Satpol PP, Damkar, dan Aslinmas Majalengka · dicetak ' + new Date().toLocaleString('id-ID') + '</p><table><thead><tr>' + head + '</tr></thead><tbody>' + body + '</tbody></table>');
    w.document.close(); w.focus(); setTimeout(function () { w.print(); }, 250);
  }
  $$('table.tbl').forEach(function (tbl) {
    var tbody = tbl.tBodies[0]; if (!tbody || tbl.hasAttribute('data-notools')) return;
    var rows = $$('tr', tbody); if (rows.length < 2) return;
    var wrap = tbl.closest('.tbl-bungkus') || tbl;
    var bar = document.createElement('div'); bar.className = 'tt';
    bar.innerHTML = '<label class="tt-q"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" placeholder="Saring baris di tabel ini" aria-label="Saring baris tabel"></label><span class="tt-n" aria-live="polite"></span><span class="tt-sp"></span><button type="button" class="tt-b" data-a="csv">Ekspor CSV</button><button type="button" class="tt-b" data-a="print">Cetak</button>';
    wrap.parentNode.insertBefore(bar, wrap);
    var inp = $('input', bar), n = $('.tt-n', bar);
    function tampak() { return rows.filter(function (r) { return !r.hidden; }); }
    function hitung() { n.textContent = tampak().length + ' dari ' + rows.length + ' baris'; }
    inp.addEventListener('input', function () { var q = inp.value.trim().toLowerCase(); rows.forEach(function (r) { r.hidden = q && r.textContent.toLowerCase().indexOf(q) < 0; }); hitung(); });
    bar.addEventListener('click', function (e) { var b = e.target.closest('[data-a]'); if (!b) return; (b.getAttribute('data-a') === 'csv' ? csv : cetak)(tbl, tampak()); });
    hitung();
    // urut kolom
    $$('thead th', tbl).forEach(function (th, ci2) {
      if (!teks(th) || th.querySelector('input,button')) return;
      th.classList.add('srt'); th.tabIndex = 0; th.setAttribute('role', 'button'); th.title = 'Klik untuk mengurutkan';
      var arah = 1;
      var go = function () {
        var num = rows.every(function (r) { var c = r.cells[ci2]; var v = c ? teks(c).replace(/[.,\s]/g, '') : ''; return v === '' || /^-?\d+$/.test(v); });
        rows.sort(function (a, b) {
          var x = teks(a.cells[ci2] || {}), y = teks(b.cells[ci2] || {});
          if (num) return (parseInt(x.replace(/\D/g, '') || 0, 10) - parseInt(y.replace(/\D/g, '') || 0, 10)) * arah;
          return x.localeCompare(y, 'id', { numeric: true }) * arah;
        }).forEach(function (r) { tbody.appendChild(r); });
        $$('thead th', tbl).forEach(function (o) { o.removeAttribute('aria-sort'); });
        th.setAttribute('aria-sort', arah > 0 ? 'ascending' : 'descending'); arah = -arah;
      };
      th.addEventListener('click', go); th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
    });
  });

  /* ---------- Peringatan perubahan belum disimpan ---------- */
  var kotor = false;
  $$('main form').forEach(function (f) {
    if ((f.method || '').toLowerCase() !== 'post' || f.hasAttribute('data-nodirty')) return;
    var f1 = $$('input,textarea,select', f).filter(function (x) { return !/^(hidden|search|submit|button|checkbox)$/.test(x.type) || x.type === 'checkbox'; });
    if (!f1.length) return;
    f.addEventListener('input', function (e) { var t = e.target; if (t.tagName === 'TEXTAREA' || (t.tagName === 'INPUT' && /^(text|email|url|tel|number|password|date|time)$/.test(t.type) && !t.readOnly)) kotor = true; });
    f.addEventListener('submit', function () { kotor = false; });
  });
  window.addEventListener('beforeunload', function (e) { if (kotor) { e.preventDefault(); e.returnValue = ''; } });
})();
