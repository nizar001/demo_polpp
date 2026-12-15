/* Bagan struktur organisasi gabungan — penggambar bersama (halaman publik dan editor admin). */
(function (w) {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var TIPE = {
    puncak: 'Puncak (pita lebar)', pimpinan: 'Pimpinan utama', mitra: 'Mitra / pengawas', utama: 'Jabatan inti',
    wakil: 'Kelompok bidang', bidang: 'Kepala bidang', eselon: 'Pejabat penghubung', unit: 'Unit / seksi',
    komite: 'Fungsional (kuning)', komite2: 'Pos / UPT (jingga)', luar: 'Mitra luar (hijau)',
    area: 'Area latar', legenda: 'Legenda garis', catatan: 'Catatan'
  };
  var JENIS = { lapor: 'Garis pelaporan / tanggung jawab', awas: 'Garis pengawasan', info: 'Garis komunikasi dan informasi', koord: 'Garis koordinasi' };
  var DASH = { lapor: '', awas: '8 3 1.5 3', info: '4 3', koord: '6 4' };
  var GAYA = { siku: 'Siku vertikal', sisi: 'Siku horizontal', samping: 'Tulang samping', lurus: 'Lurus' };

  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
  function sv(tag, attrs) { var e = document.createElementNS(NS, tag); for (var k in attrs) e.setAttribute(k, attrs[k]); return e; }
  function box(n) { return { x: n.x, y: n.y, w: n.w, h: n.h, cx: n.x + n.w / 2, cy: n.y + n.h / 2, r: n.x + n.w, b: n.y + n.h }; }
  function index(d) { var m = {}; d.node.forEach(function (n) { m[n.id] = n; }); return m; }
  function hasBelok(e) { return e.belok !== null && e.belok !== undefined && e.belok !== ''; }

  /* Rute garis siku. Mengembalikan titik-titik dan pegangan belokan (untuk editor). */
  function route(e, A, B) {
    var a = box(A), b = box(B), g = e.gaya || 'siku', m, x1, x2, sx;
    if (g === 'siku') {
      if (b.y >= a.b) {
        m = hasBelok(e) ? +e.belok : a.b + Math.min(22, (b.y - a.b) / 2);
        return { p: [[a.cx, a.b], [a.cx, m], [b.cx, m], [b.cx, b.y]], h: { x: (a.cx + b.cx) / 2, y: m, axis: 'y' } };
      }
      if (a.y >= b.b) {
        m = hasBelok(e) ? +e.belok : a.y - Math.min(22, (a.y - b.b) / 2);
        return { p: [[a.cx, a.y], [a.cx, m], [b.cx, m], [b.cx, b.b]], h: { x: (a.cx + b.cx) / 2, y: m, axis: 'y' } };
      }
      g = 'sisi';
    }
    if (g === 'sisi') {
      if (b.cx >= a.cx) { x1 = a.r; x2 = b.x; } else { x1 = a.x; x2 = b.r; }
      m = hasBelok(e) ? +e.belok : (x1 + x2) / 2;
      return { p: [[x1, a.cy], [m, a.cy], [m, b.cy], [x2, b.cy]], h: { x: m, y: (a.cy + b.cy) / 2, axis: 'x' } };
    }
    if (g === 'samping') {
      sx = hasBelok(e) ? +e.belok : (b.cx >= a.cx ? a.x + 8 : a.r - 8);
      var tx = b.x >= sx ? b.x : b.r;
      return { p: [[sx, a.b], [sx, b.cy], [tx, b.cy]], h: { x: sx, y: (a.b + b.cy) / 2, axis: 'x' } };
    }
    // lurus: titik tepi terdekat
    var p1, p2;
    if (b.y >= a.b) { p1 = [a.cx, a.b]; p2 = [b.cx, b.y]; }
    else if (a.y >= b.b) { p1 = [a.cx, a.y]; p2 = [b.cx, b.b]; }
    else if (b.cx >= a.cx) { p1 = [a.r, a.cy]; p2 = [b.x, b.cy]; }
    else { p1 = [a.x, a.cy]; p2 = [b.r, b.cy]; }
    return { p: [p1, p2], h: null };
  }
  function pathD(p) { return p.map(function (q, i) { return (i ? 'L' : 'M') + Math.round(q[0] * 2) / 2 + ' ' + Math.round(q[1] * 2) / 2; }).join(' '); }

  /* Isi satu kotak (tanpa foto). Semua teks lewat textContent. */
  function paint(div, n) {
    div.className = 'bg-n t-' + n.tipe + (n.kunci ? ' is-lock' : '');
    div.style.left = n.x + 'px'; div.style.top = n.y + 'px';
    div.style.width = n.w + 'px'; div.style.height = n.h + 'px';
    div.dataset.id = n.id;
    div.textContent = '';
    if (n.tipe === 'legenda') {
      if (n.jabatan) div.appendChild(el('b', 'bg-lt', n.jabatan));
      Object.keys(JENIS).forEach(function (k) {
        var row = el('span', 'bg-lr'), s = sv('svg', { viewBox: '0 0 60 8', width: 60, height: 8, 'aria-hidden': 'true' });
        s.appendChild(sv('line', { x1: 0, y1: 4, x2: 60, y2: 4, class: 'bg-e j-' + k, 'stroke-dasharray': DASH[k] }));
        row.appendChild(s); row.appendChild(el('span', '', JENIS[k])); div.appendChild(row);
      });
      return div;
    }
    if (n.tipe === 'catatan') {
      if (n.jabatan) div.appendChild(el('b', 'bg-ct', n.jabatan));
      if (n.ket) div.appendChild(el('p', 'bg-cb', n.ket));
      return div;
    }
    if (n.tipe === 'area') { if (n.jabatan) div.appendChild(el('span', 'bg-al', n.jabatan)); return div; }
    var t = el('span', 'bg-tx');
    t.appendChild(el('span', 'bg-j', n.jabatan || (div.dataset.edit ? 'Jabatan baru' : '')));
    if (n.nama) t.appendChild(el('span', 'bg-nm', n.nama));
    if (n.ket) t.appendChild(el('span', 'bg-k', n.ket));
    div.appendChild(t);
    if (n.bio && !div.dataset.edit) {
      div.classList.add('has-bio'); div.tabIndex = 0; div.setAttribute('role', 'button');
      div.setAttribute('aria-label', 'Lihat biodata ' + n.bio.nama + ', ' + (n.jabatan || n.bio.jabatan));
      div.addEventListener('click', function () { bukaBio(n.bio); });
      div.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); bukaBio(n.bio); } });
    }
    return div;
  }

  /* Kartu biodata: satu dialog dipakai bersama. Semua teks lewat textContent. */
  var dlg;
  function bukaBio(b) {
    if (!dlg) {
      dlg = document.createElement('dialog'); dlg.className = 'bio-dlg'; dlg.setAttribute('aria-label', 'Kartu biodata');
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      document.body.appendChild(dlg);
    }
    dlg.textContent = '';
    var x = el('button', 'bio-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Tutup'); x.addEventListener('click', function () { dlg.close(); });
    var head = el('div', 'bio-h'), ph;
    if (b.foto) { ph = el('img', 'bio-ph'); ph.src = b.foto; ph.alt = 'Foto ' + b.nama; ph.width = 96; ph.height = 96; }
    else { ph = el('div', 'bio-ph bio-ini', b.nama.replace(/\b(Drs?|Ir|H|Hj)\.?\s/g, '').split(/[\s.,]+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase()); ph.setAttribute('aria-hidden', 'true'); }
    var who = el('div', 'bio-who'); who.appendChild(el('small', '', b.unit)); who.appendChild(el('h3', '', b.nama)); who.appendChild(el('p', '', b.jabatan));
    head.appendChild(ph); head.appendChild(who);
    dlg.appendChild(x); dlg.appendChild(head);
    if (b.baris && b.baris.length) {
      var dl = el('dl', 'bio-dl');
      b.baris.forEach(function (r) { var w = el('div'); w.appendChild(el('dt', '', r[0])); w.appendChild(el('dd', '', r[1])); dl.appendChild(w); });
      dlg.appendChild(dl);
    }
    if (b.tentang) { dlg.appendChild(el('h4', 'bio-t', 'Tentang')); dlg.appendChild(el('p', 'bio-p', b.tentang)); }
    if (!(b.baris && b.baris.length) && !b.tentang) dlg.appendChild(el('p', 'bio-p', 'Biodata lengkap belum diisi oleh admin.'));
    dlg.showModal(); x.focus();
  }

  /* Gambar semua garis ke dalam svg. opts.edit menambah jalur sentuh dan pegangan belokan. */
  function edges(svg, d, opts) {
    opts = opts || {};
    var m = index(d);
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    svg.setAttribute('width', d.W); svg.setAttribute('height', d.H); svg.setAttribute('viewBox', '0 0 ' + d.W + ' ' + d.H);
    d.garis.forEach(function (e) {
      var A = m[e.dari], B = m[e.ke]; if (!A || !B) return;
      var r = route(e, A, B), dd = pathD(r.p), on = opts.edge === e.id;
      svg.appendChild(sv('path', { d: dd, class: 'bg-e j-' + e.jenis + (on ? ' is-on' : ''), 'stroke-dasharray': DASH[e.jenis] || '' }));
      if (opts.edit) {
        svg.appendChild(sv('path', { d: dd, class: 'bg-hit', 'data-eid': e.id }));
        if (on && r.h) svg.appendChild(sv('circle', { cx: r.h.x, cy: r.h.y, r: 6, class: 'bg-hd', 'data-handle': e.id, 'data-axis': r.h.axis }));
      }
    });
  }

  /* Kecilkan teks kotak yang isinya (jabatan + nama lengkap) melebihi tinggi kotak. */
  function fitText(root) {
    root.querySelectorAll('.bg-n').forEach(function (n) {
      var t = n.querySelector('.bg-tx'); if (!t || !n.clientHeight) return;
      var kids = [].slice.call(t.children).map(function (c) { return [c, parseFloat(getComputedStyle(c).fontSize)]; });
      var f = 1;
      while (n.scrollHeight > n.clientHeight + 1 && f > 0.6) {
        f -= 0.05;
        kids.forEach(function (k) { k[0].style.fontSize = (k[1] * f).toFixed(2) + 'px'; });
      }
    });
  }

  /* Bangun panggung: area di belakang, garis di tengah, kotak di depan. */
  function build(stage, d, opts) {
    opts = opts || {};
    stage.textContent = '';
    stage.style.width = d.W + 'px'; stage.style.height = d.H + 'px';
    var back = el('div', 'bg-layer bg-back'), svg = sv('svg', { class: 'bg-svg', 'aria-hidden': 'true' }), front = el('div', 'bg-layer bg-front');
    stage.appendChild(back); stage.appendChild(svg); stage.appendChild(front);
    var map = {};
    d.node.forEach(function (n) {
      var div = el('div');
      if (opts.edit) div.dataset.edit = '1';
      paint(div, n);
      if (opts.sel && opts.sel.indexOf(n.id) > -1) div.classList.add('is-sel');
      (n.tipe === 'area' ? back : front).appendChild(div);
      map[n.id] = div;
    });
    edges(svg, d, opts);
    if (!opts.edit) fitText(front);
    return { svg: svg, map: map };
  }

  /* Halaman publik: gambar, paskan ke lebar, kontrol zoom dan layar penuh. */
  function mount(fig) {
    var raw = fig.querySelector('.bg-json'); if (!raw) return;
    var d; try { d = JSON.parse(raw.textContent); } catch (err) { return; }
    var view = fig.querySelector('.bg-view'), size = fig.querySelector('.bg-size'), stage = fig.querySelector('.bg-stage'), zv = fig.querySelector('.bg-zv');
    build(stage, d, {});
    var z = 1, fit = true;
    function fitZ() { var wv = view.clientWidth - 2; return Math.max(0.45, Math.min(1.4, wv / d.W)); }
    function apply() {
      if (fit) z = fitZ();
      stage.style.transform = 'scale(' + z + ')';
      size.style.width = Math.ceil(d.W * z) + 'px'; size.style.height = Math.ceil(d.H * z) + 'px';
      if (zv) zv.textContent = Math.round(z * 100) + '%';
    }
    fig.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-z]'); if (!b) return;
      var k = b.getAttribute('data-z');
      if (k === 'in') { fit = false; z = Math.min(2.5, z * 1.2); }
      else if (k === 'out') { fit = false; z = Math.max(0.3, z / 1.2); }
      else if (k === 'fit') { fit = true; }
      else if (k === 'full') {
        if (document.fullscreenElement) document.exitFullscreen();
        else if (fig.requestFullscreen) fig.requestFullscreen();
        return;
      }
      apply();
    });
    document.addEventListener('fullscreenchange', function () { fit = true; setTimeout(apply, 60); });
    if (w.ResizeObserver) new ResizeObserver(function () { if (fit) apply(); }).observe(view);
    else w.addEventListener('resize', function () { if (fit) apply(); });
    apply();
    if (size.offsetWidth > view.clientWidth) view.scrollLeft = (size.offsetWidth - view.clientWidth) / 2;
  }

  w.Bagan = { TIPE: TIPE, JENIS: JENIS, GAYA: GAYA, DASH: DASH, route: route, paint: paint, edges: edges, build: build, mount: mount, index: index };
  function boot() { document.querySelectorAll('[data-bagan]').forEach(mount); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})(window);
