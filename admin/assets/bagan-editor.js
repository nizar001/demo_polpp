/* Editor bagan struktur organisasi gabungan: CRUD kelas, atur letak, hubungkan garis, simpan. */
(function () {
  'use strict';
  var B = window.Bagan; if (!B) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var boot = JSON.parse($('#bgeBoot').textContent);
  var data = boot.data, DEF = boot.def;
  var view = $('#bgeView'), size = $('#bgeSize'), stage = $('#bgeStage');
  var GRID = 10;
  var st = { sel: [], edge: null, z: 1, connect: false, from: null, tab: 'prop' };
  var R = null;                       // hasil build: {svg,map}
  var hist = [], fut = [], last = JSON.stringify(data), saved = last;

  /* ---------- utilitas ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function node(id) { for (var i = 0; i < data.node.length; i++) if (data.node[i].id === id) return data.node[i]; return null; }
  function edge(id) { for (var i = 0; i < data.garis.length; i++) if (data.garis[i].id === id) return data.garis[i]; return null; }
  function uid(p) { var id; do { id = p + Math.random().toString(36).slice(2, 8); } while (node(id) || edge(id)); return id; }
  function snapv(v, free) { return free ? Math.round(v) : Math.round(v / GRID) * GRID; }
  function opts(obj, sel) { return Object.keys(obj).map(function (k) { return '<option value="' + k + '"' + (k === sel ? ' selected' : '') + '>' + esc(obj[k]) + '</option>'; }).join(''); }
  function label(n) { return (n.jabatan || B.TIPE[n.tipe] || 'Kelas').replace(/\s+/g, ' ').slice(0, 60); }
  function atasanOf(id) { var g = data.garis.filter(function (e) { return e.ke === id && e.jenis === 'lapor'; })[0]; return g ? g.dari : ''; }
  function nodeOpts(sel, except) {
    return '<option value="">— tanpa atasan —</option>' + data.node.filter(function (n) { return n.id !== except && ['area', 'legenda', 'catatan'].indexOf(n.tipe) < 0; })
      .map(function (n) { return '<option value="' + esc(n.id) + '"' + (n.id === sel ? ' selected' : '') + '>' + esc(label(n)) + '</option>'; }).join('');
  }
  var toastT;
  function toast(msg, bad) { var t = $('#bgeToast'); t.textContent = msg; t.className = 'bge-toast on' + (bad ? ' bad' : ''); clearTimeout(toastT); toastT = setTimeout(function () { t.className = 'bge-toast'; }, 3200); }

  /* ---------- riwayat ---------- */
  function setState() {
    var dirty = last !== saved, s = $('#bgeState');
    s.dataset.s = dirty ? 'dirty' : 'ok'; s.textContent = dirty ? 'Belum disimpan' : 'Tersimpan';
    $('[data-act="undo"]').disabled = !hist.length; $('[data-act="redo"]').disabled = !fut.length;
  }
  function commit() {
    var s = JSON.stringify(data); if (s === last) return;
    hist.push(last); if (hist.length > 120) hist.shift(); fut = []; last = s; setState();
  }
  function restore(s) {
    data = JSON.parse(s); last = s;
    st.sel = st.sel.filter(node); st.edge = edge(st.edge) ? st.edge : null;
    full(); setState();
  }
  function undo() { if (hist.length) { fut.push(last); restore(hist.pop()); } }
  function redo() { if (fut.length) { hist.push(last); restore(fut.pop()); } }

  /* ---------- gambar ---------- */
  function full() {
    R = B.build(stage, data, { edit: true, sel: st.sel, edge: st.edge });
    if (st.connect && st.from && R.map[st.from]) R.map[st.from].classList.add('is-from');
    selDecor(); zoom(st.z); panel(); if (st.tab === 'list') list(); count();
  }
  function lines() { B.edges(R.svg, data, { edit: true, edge: st.edge }); }
  function repaint(n) { var d = R.map[n.id]; if (!d) return; B.paint(d, n); selDecor(); }
  function selDecor() {
    $$('.bg-n', stage).forEach(function (d) {
      var on = st.sel.indexOf(d.dataset.id) > -1; d.classList.toggle('is-sel', on);
      var h = d.querySelector('.bge-rs'); if (h) h.remove();
      if (on && st.sel.length === 1) { var r = document.createElement('span'); r.className = 'bge-rs'; r.title = 'Seret untuk mengubah ukuran'; d.appendChild(r); }
    });
  }
  function count() { $('#bgeCount').textContent = data.node.length; }
  function zoom(z) {
    st.z = Math.max(0.25, Math.min(2.5, z));
    stage.style.transform = 'scale(' + st.z + ')';
    size.style.width = Math.ceil(data.W * st.z) + 'px'; size.style.height = Math.ceil(data.H * st.z) + 'px';
    $('#bgeZoom').textContent = Math.round(st.z * 100) + '%';
  }
  function zoomFit() { zoom(Math.min((view.clientWidth - 40) / data.W, (view.clientHeight - 40) / data.H, 1.2)); }
  function toStage(ev) { var r = stage.getBoundingClientRect(); return { x: (ev.clientX - r.left) / st.z, y: (ev.clientY - r.top) / st.z }; }
  function reveal(n) {
    var cx = (n.x + n.w / 2) * st.z - view.clientWidth / 2, cy = (n.y + n.h / 2) * st.z - view.clientHeight / 2;
    view.scrollTo({ left: Math.max(0, cx), top: Math.max(0, cy), behavior: 'smooth' });
  }

  /* ---------- pilihan ---------- */
  function select(ids, keepTab) {
    st.sel = ids; st.edge = null; lines(); selDecor();
    if (!keepTab && ids.length) tab('prop'); else panel();
  }
  function selectEdge(id) { st.sel = []; st.edge = id; lines(); selDecor(); tab('prop'); }

  /* ---------- CRUD kelas ---------- */
  var SIZE = { puncak: [600, 60], pimpinan: [440, 62], mitra: [440, 62], utama: [230, 46], wakil: [400, 42], bidang: [150, 84], eselon: [140, 52], unit: [150, 46], komite: [150, 42], komite2: [150, 42], luar: [150, 42], area: [600, 300], legenda: [360, 118], catatan: [360, 96] };
  function addNode(tipe, f) {
    f = f || {};
    var s = SIZE[tipe] || [150, 46], parent = f.atasan ? node(f.atasan) : null, x, y;
    if (parent) {
      var kids = data.garis.filter(function (e) { return e.dari === parent.id; }).map(function (e) { return node(e.ke); }).filter(Boolean);
      y = parent.y + parent.h + 40;
      x = kids.length ? Math.max.apply(null, kids.map(function (k) { return k.x + k.w; })) + 15 : parent.x + parent.w / 2 - s[0] / 2;
      if (kids.length) y = kids[kids.length - 1].y;
    } else {
      x = (view.scrollLeft + view.clientWidth / 2) / st.z - s[0] / 2;
      y = (view.scrollTop + view.clientHeight / 2) / st.z - s[1] / 2;
    }
    var n = { id: uid('k'), tipe: tipe, jabatan: f.jabatan != null ? f.jabatan : (tipe === 'legenda' ? 'Keterangan garis' : tipe === 'catatan' ? 'CATATAN' : ''), nama: f.nama || '', ket: '', x: snapv(Math.max(0, x)), y: snapv(Math.max(0, y)), w: s[0], h: s[1], kunci: tipe === 'area' };
    if (tipe === 'area') data.node.unshift(n); else data.node.push(n);
    if (parent) data.garis.push({ id: uid('g'), dari: parent.id, ke: n.id, jenis: 'lapor', gaya: 'siku', belok: null });
    grow(); commit(); st.sel = [n.id]; st.edge = null; full(); tab('prop'); reveal(n);
    var j = $('#pJab'); if (j) j.focus();
    return n;
  }
  function delNodes(ids) {
    if (!ids.length) return;
    if (ids.length > 1 && !confirm('Hapus ' + ids.length + ' kelas beserta garisnya?')) return;
    data.node = data.node.filter(function (n) { return ids.indexOf(n.id) < 0; });
    data.garis = data.garis.filter(function (e) { return ids.indexOf(e.dari) < 0 && ids.indexOf(e.ke) < 0; });
    st.sel = []; commit(); full(); toast(ids.length + ' kelas dihapus. Tekan Ctrl+Z untuk membatalkan.');
  }
  function dupNodes(ids) {
    if (!ids.length) return;
    var map = {}, out = [];
    ids.forEach(function (id) { var n = node(id); if (!n) return; var c = JSON.parse(JSON.stringify(n)); c.id = uid('k'); c.x += 20; c.y += 20; c.kunci = false; map[id] = c.id; data.node.push(c); out.push(c.id); });
    data.garis.slice().forEach(function (e) { if (map[e.dari] && map[e.ke]) data.garis.push({ id: uid('g'), dari: map[e.dari], ke: map[e.ke], jenis: e.jenis, gaya: e.gaya, belok: null }); });
    grow(); commit(); st.sel = out; full();
  }
  function setAtasan(id, pid) {
    data.garis = data.garis.filter(function (e) { return !(e.ke === id && e.jenis === 'lapor'); });
    if (pid) data.garis.push({ id: uid('g'), dari: pid, ke: id, jenis: 'lapor', gaya: 'siku', belok: null });
  }
  function grow() {
    var mx = 0, my = 0;
    data.node.forEach(function (n) { mx = Math.max(mx, n.x + n.w); my = Math.max(my, n.y + n.h); });
    if (mx + 30 > data.W) data.W = Math.ceil((mx + 40) / 10) * 10;
    if (my + 30 > data.H) data.H = Math.ceil((my + 40) / 10) * 10;
  }

  /* ---------- perataan (pilihan ganda) ---------- */
  function align(k) {
    var ns = st.sel.map(node).filter(Boolean); if (ns.length < 2) return;
    var minX = Math.min.apply(null, ns.map(function (n) { return n.x; })), maxR = Math.max.apply(null, ns.map(function (n) { return n.x + n.w; }));
    var minY = Math.min.apply(null, ns.map(function (n) { return n.y; })), maxB = Math.max.apply(null, ns.map(function (n) { return n.y + n.h; }));
    if (k === 'l') ns.forEach(function (n) { n.x = minX; });
    if (k === 'r') ns.forEach(function (n) { n.x = maxR - n.w; });
    if (k === 'ch') ns.forEach(function (n) { n.x = Math.round((minX + maxR) / 2 - n.w / 2); });
    if (k === 't') ns.forEach(function (n) { n.y = minY; });
    if (k === 'b') ns.forEach(function (n) { n.y = maxB - n.h; });
    if (k === 'cv') ns.forEach(function (n) { n.y = Math.round((minY + maxB) / 2 - n.h / 2); });
    if (k === 'dh' && ns.length > 2) { ns.sort(function (a, b) { return a.x - b.x; }); var tw = ns.reduce(function (s, n) { return s + n.w; }, 0), gap = (maxR - minX - tw) / (ns.length - 1), x = minX; ns.forEach(function (n) { n.x = Math.round(x); x += n.w + gap; }); }
    if (k === 'dv' && ns.length > 2) { ns.sort(function (a, b) { return a.y - b.y; }); var th = ns.reduce(function (s, n) { return s + n.h; }, 0), gv = (maxB - minY - th) / (ns.length - 1), y = minY; ns.forEach(function (n) { n.y = Math.round(y); y += n.h + gv; }); }
    if (k === 'sw') { var w0 = ns[0].w; ns.forEach(function (n) { n.w = w0; }); }
    if (k === 'sh') { var h0 = ns[0].h; ns.forEach(function (n) { n.h = h0; }); }
    commit(); full();
  }

  /* ---------- panel properti ---------- */
  function field(id, lbl, html) { return '<label class="bge-f" for="' + id + '"><span>' + lbl + '</span>' + html + '</label>'; }
  function panel() {
    var p = $('#bgeProp'), h = '';
    if (st.edge && edge(st.edge)) {
      var e = edge(st.edge), a = node(e.dari), b = node(e.ke);
      h += '<div class="bge-ph"><b>Garis</b><small>' + esc(label(a)) + ' → ' + esc(label(b)) + '</small></div>';
      h += field('eJenis', 'Jenis garis', '<select id="eJenis" class="bge-sel" data-e="jenis">' + opts(B.JENIS, e.jenis) + '</select>');
      h += field('eGaya', 'Bentuk', '<select id="eGaya" class="bge-sel" data-e="gaya">' + opts(B.GAYA, e.gaya) + '</select>');
      h += field('eDari', 'Dari', '<select id="eDari" class="bge-sel" data-e="dari">' + nodeOpts(e.dari).replace('<option value="">— tanpa atasan —</option>', '') + '</select>');
      h += field('eKe', 'Ke', '<select id="eKe" class="bge-sel" data-e="ke">' + nodeOpts(e.ke).replace('<option value="">— tanpa atasan —</option>', '') + '</select>');
      h += field('eBelok', 'Titik belok <small>(kosong = otomatis, atau seret bulatan di kanvas)</small>', '<input id="eBelok" type="number" data-e="belok" value="' + (e.belok == null ? '' : e.belok) + '" placeholder="otomatis">');
      h += '<div class="bge-acts"><button type="button" class="bge-btn sm ghost" data-act="eswap">Balik arah</button><button type="button" class="bge-btn sm danger" data-act="edel">Hapus garis</button></div>';
    } else if (st.sel.length === 1 && node(st.sel[0])) {
      var n = node(st.sel[0]), txt = ['area', 'legenda', 'catatan'].indexOf(n.tipe) < 0;
      h += '<div class="bge-ph"><span class="bge-sw t-' + n.tipe + '"></span><b>' + esc(B.TIPE[n.tipe]) + '</b><small>ID ' + esc(n.id) + '</small></div>';
      h += field('pJab', n.tipe === 'catatan' ? 'Judul catatan' : n.tipe === 'area' ? 'Label area <small>(boleh kosong)</small>' : 'Jabatan', '<textarea id="pJab" rows="2" maxlength="200" data-f="jabatan">' + esc(n.jabatan) + '</textarea>');
      if (txt) h += field('pNama', 'Nama pejabat', '<input id="pNama" maxlength="160" data-f="nama" value="' + esc(n.nama) + '" placeholder="Kosongkan bila belum ada">');
      if (txt && ['pimpinan', 'utama', 'bidang', 'unit'].indexOf(n.tipe) > -1) h += field('pOrang', 'Anggota untuk kartu biodata <small>(dari Data personel)</small>', '<select id="pOrang" class="bge-sel" data-f="orang"><option value="">Cocokkan otomatis dari nama</option>' + (boot.orang || []).map(function (o) { return '<option value="' + esc(o.v) + '"' + (o.v === (n.orang || '') ? ' selected' : '') + '>' + esc(o.t) + '</option>'; }).join('') + '</select>');
      if (n.tipe !== 'area' && n.tipe !== 'legenda') h += field('pKet', n.tipe === 'catatan' ? 'Isi catatan' : 'Keterangan <small>(NIP, pangkat; opsional)</small>', '<textarea id="pKet" rows="' + (n.tipe === 'catatan' ? 5 : 2) + '" maxlength="1200" data-f="ket">' + esc(n.ket) + '</textarea>');
      h += field('pTipe', 'Gaya kotak', '<select id="pTipe" class="bge-sel" data-f="tipe">' + opts(B.TIPE, n.tipe) + '</select>');
      if (txt) h += field('pAtas', 'Atasan langsung <small>(garis pelaporan)</small>', '<select id="pAtas" class="bge-sel" data-x="atasan">' + nodeOpts(atasanOf(n.id), n.id) + '</select>');
      h += '<div class="bge-geo">' + ['x', 'y', 'w', 'h'].map(function (k) { return '<label><span>' + { x: 'X', y: 'Y', w: 'Lebar', h: 'Tinggi' }[k] + '</span><input type="number" data-f="' + k + '" value="' + n[k] + '" step="' + GRID + '"></label>'; }).join('') + '</div>';
      h += '<label class="bge-ck"><input type="checkbox" data-f="kunci"' + (n.kunci ? ' checked' : '') + '> Kunci posisi <small>(tidak ikut terseret)</small></label>';
      var rel = data.garis.filter(function (e) { return e.dari === n.id || e.ke === n.id; });
      if (rel.length) h += '<div class="bge-rel"><b>Garis terhubung</b>' + rel.map(function (e) { var o = node(e.dari === n.id ? e.ke : e.dari); return '<button type="button" data-goedge="' + esc(e.id) + '"><i class="bge-ln j-' + e.jenis + '"></i>' + (e.dari === n.id ? 'ke ' : 'dari ') + esc(label(o)) + '</button>'; }).join('') + '</div>';
      h += '<div class="bge-acts"><button type="button" class="bge-btn sm ghost" data-act="link">Hubungkan dari sini</button><button type="button" class="bge-btn sm ghost" data-act="dup">Duplikat</button><button type="button" class="bge-btn sm danger" data-act="del">Hapus</button></div>';
    } else if (st.sel.length > 1) {
      h += '<div class="bge-ph"><b>' + st.sel.length + ' kelas dipilih</b><small>Seret salah satu untuk memindah semuanya.</small></div>';
      h += '<p class="bge-sub">Ratakan</p><div class="bge-al">' + [['l', 'Kiri'], ['ch', 'Tengah'], ['r', 'Kanan'], ['t', 'Atas'], ['cv', 'Tengah vertikal'], ['b', 'Bawah'], ['dh', 'Jarak horizontal sama'], ['dv', 'Jarak vertikal sama'], ['sw', 'Samakan lebar'], ['sh', 'Samakan tinggi']].map(function (a) { return '<button type="button" data-align="' + a[0] + '">' + a[1] + '</button>'; }).join('') + '</div>';
      h += field('mTipe', 'Ganti gaya semua', '<select id="mTipe" class="bge-sel" data-m="tipe"><option value="">— pilih —</option>' + opts(B.TIPE, '') + '</select>');
      h += '<div class="bge-acts"><button type="button" class="bge-btn sm ghost" data-act="dup">Duplikat</button><button type="button" class="bge-btn sm danger" data-act="del">Hapus semua</button></div>';
    } else {
      h += '<div class="bge-empty"><b>Belum ada yang dipilih</b><p>Klik kotak di kanvas untuk mengubah jabatan, nama, gaya, dan ukurannya. Klik garis untuk mengubah jenisnya.</p>' +
        '<dl class="bge-keys"><dt>Seret</dt><dd>pindah kotak, atau geser kanvas</dd><dt>Shift + klik</dt><dd>pilih beberapa</dd><dt>Panah</dt><dd>geser 1 px, Shift 10 px</dd><dt>Ctrl + D</dt><dd>duplikat</dd><dt>Delete</dt><dd>hapus</dd><dt>C</dt><dd>mode hubungkan</dd><dt>Ctrl + S</dt><dd>simpan</dd><dt>Ctrl + roda</dt><dd>perbesar / perkecil</dd></dl></div>';
    }
    p.innerHTML = h;
  }
  function onPanelInput(ev) {
    var t = ev.target, n = st.sel.length === 1 ? node(st.sel[0]) : null, e = st.edge ? edge(st.edge) : null, k;
    if ((k = t.dataset.f) && n) {
      if (k === 'kunci') n.kunci = t.checked;
      else if (['x', 'y', 'w', 'h'].indexOf(k) > -1) { var v = parseInt(t.value, 10); if (isNaN(v)) return; n[k] = k === 'w' || k === 'h' ? Math.max(k === 'w' ? 30 : 20, v) : v; grow(); zoom(st.z); }
      else n[k] = t.value;
      if (k === 'tipe') { if (ev.type === 'change') { commit(); full(); } return; }
      repaint(n); lines(); if (ev.type === 'change') commit();
      return;
    }
    if (t.dataset.x === 'atasan' && n && ev.type === 'change') { setAtasan(n.id, t.value); commit(); full(); return; }
    if ((k = t.dataset.e) && e) {
      if (k === 'belok') e.belok = t.value === '' ? null : parseInt(t.value, 10);
      else if ((k === 'dari' || k === 'ke') && t.value === (k === 'dari' ? e.ke : e.dari)) { toast('Asal dan tujuan garis tidak boleh sama.', true); return; }
      else e[k] = t.value;
      lines(); if (ev.type === 'change') { commit(); if (k !== 'belok') panel(); }
      return;
    }
    if ((k = t.dataset.m) && ev.type === 'change' && t.value) { st.sel.forEach(function (id) { var x = node(id); if (x) x[k] = t.value; }); commit(); full(); }
  }

  /* ---------- daftar kelas (CRUD tabel) ---------- */
  function list() {
    var q = ($('#bgeSearch').value || '').toLowerCase(), f = $('#bgeFilter').value, out = $('#bgeList');
    var rows = data.node.filter(function (n) { return (!f || n.tipe === f) && (!q || (n.jabatan + ' ' + n.nama + ' ' + n.ket).toLowerCase().indexOf(q) > -1); })
      .slice().sort(function (a, b) { return a.y - b.y || a.x - b.x; });
    if (!rows.length) { out.innerHTML = '<p class="bge-none">Tidak ada kelas yang cocok. Ubah kata kunci atau tambah kelas baru di atas.</p>'; return; }
    out.innerHTML = rows.map(function (n) {
      return '<div class="bge-item' + (st.sel.indexOf(n.id) > -1 ? ' on' : '') + '" data-id="' + esc(n.id) + '">' +
        '<span class="bge-sw t-' + n.tipe + '" title="' + esc(B.TIPE[n.tipe]) + '"></span>' +
        '<div class="bge-ie"><input data-l="jabatan" value="' + esc(n.jabatan) + '" placeholder="' + esc(B.TIPE[n.tipe]) + '" aria-label="Jabatan">' +
        (['area', 'legenda', 'catatan'].indexOf(n.tipe) < 0 ? '<input data-l="nama" value="' + esc(n.nama) + '" placeholder="Nama pejabat" aria-label="Nama">' : '') + '</div>' +
        '<div class="bge-ia"><button type="button" data-li="go" title="Tampilkan di kanvas" aria-label="Tampilkan di kanvas">◎</button><button type="button" data-li="del" title="Hapus" aria-label="Hapus">×</button></div></div>';
    }).join('');
  }
  function onList(ev) {
    var it = ev.target.closest('.bge-item'); if (!it) return;
    var n = node(it.dataset.id); if (!n) return;
    if (ev.type === 'click') {
      var b = ev.target.closest('[data-li]');
      if (b && b.dataset.li === 'del') { if (confirm('Hapus "' + label(n) + '"?')) delNodes([n.id]); return; }
      if (b && b.dataset.li === 'go') { select([n.id]); reveal(n); return; }
      if (!ev.target.matches('input')) { st.sel = [n.id]; st.edge = null; lines(); selDecor(); reveal(n); $$('.bge-item').forEach(function (x) { x.classList.toggle('on', x === it); }); }
      return;
    }
    var k = ev.target.dataset.l; if (!k) return;
    n[k] = ev.target.value; repaint(n); if (ev.type === 'change') commit();
  }
  function fillAddForm() {
    var f = $('#bgeAddForm'); f.tipe.innerHTML = opts(B.TIPE, 'unit'); f.atasan.innerHTML = nodeOpts(st.sel[0] || '');
  }

  /* ---------- pengaturan ---------- */
  function settings() {
    $('#bgeSet').innerHTML =
      field('sJudul', 'Judul bagan', '<input id="sJudul" data-s="judul" maxlength="200" value="' + esc(data.judul) + '">') +
      field('sSub', 'Subjudul', '<input id="sSub" data-s="sub" maxlength="300" value="' + esc(data.sub) + '">') +
      '<div class="bge-geo two"><label><span>Lebar kanvas</span><input type="number" data-s="W" value="' + data.W + '" step="10"></label><label><span>Tinggi kanvas</span><input type="number" data-s="H" value="' + data.H + '" step="10"></label></div>' +
      '<div class="bge-acts"><button type="button" class="bge-btn sm ghost" data-act="trim">Rapatkan kanvas ke isi</button></div>' +
      '<p class="bge-sub">Cadangan</p><div class="bge-acts"><button type="button" class="bge-btn sm ghost" data-act="export">Unduh cadangan JSON</button><button type="button" class="bge-btn sm ghost" data-act="import">Pulihkan dari JSON</button></div>' +
      '<p class="bge-sub">Susunan awal</p><p class="bge-note">Mengganti seluruh bagan dengan templat Satpol PP dan Damkar. Bisa dibatalkan dengan Urungkan selama belum disimpan.</p><div class="bge-acts"><button type="button" class="bge-btn sm danger" data-act="reset">Pakai templat awal</button></div>';
  }
  function onSet(ev) {
    var t = ev.target, k = t.dataset.s; if (!k) return;
    if (k === 'W' || k === 'H') { var v = parseInt(t.value, 10); if (isNaN(v)) return; data[k] = Math.max(k === 'W' ? 600 : 300, Math.min(k === 'W' ? 6000 : 4000, v)); full(); }
    else data[k] = t.value;
    if (ev.type === 'change') commit();
  }
  function trim() {
    var minX = Infinity, minY = Infinity, mx = 0, my = 0;
    data.node.forEach(function (n) { minX = Math.min(minX, n.x); minY = Math.min(minY, n.y); mx = Math.max(mx, n.x + n.w); my = Math.max(my, n.y + n.h); });
    if (!isFinite(minX)) return;
    var dx = 20 - minX, dy = 20 - minY;
    data.node.forEach(function (n) { n.x += dx; n.y += dy; });
    data.garis.forEach(function (e) { if (e.belok != null) e.belok += (e.gaya === 'siku' ? dy : dx); });
    data.W = Math.ceil((mx + dx + 20) / 10) * 10; data.H = Math.ceil((my + dy + 20) / 10) * 10;
    commit(); full(); settings(); toast('Kanvas dirapatkan ke isi bagan.');
  }

  /* ---------- tab ---------- */
  function tab(k) {
    st.tab = k;
    $$('.bge-tabs [data-tab]').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.tab === k ? 'true' : 'false'); });
    $$('.bge-pane').forEach(function (p) { p.hidden = p.dataset.pane !== k; });
    if (k === 'prop') panel(); if (k === 'list') { fillAddForm(); list(); } if (k === 'set') settings();
  }

  /* ---------- hubungkan ---------- */
  function connectMode(on, from) {
    st.connect = on; st.from = on ? (from || null) : null;
    var b = $('[data-act="connect"]'); b.setAttribute('aria-pressed', on ? 'true' : 'false');
    view.classList.toggle('is-connect', on);
    $('#bgeHint').textContent = on ? (st.from ? 'Klik kotak tujuan. Esc untuk batal.' : 'Klik kotak asal, lalu kotak tujuan. Esc untuk batal.') : 'Seret kotak untuk memindah. Shift+klik memilih beberapa. Alt saat menyeret mematikan kisi.';
    $$('.bg-n.is-from', stage).forEach(function (d) { d.classList.remove('is-from'); });
    if (st.from && R.map[st.from]) R.map[st.from].classList.add('is-from');
  }
  function connectClick(id) {
    if (!st.from) { connectMode(true, id); return; }
    if (st.from === id) { connectMode(true, null); return; }
    var dup = data.garis.some(function (e) { return e.dari === st.from && e.ke === id; });
    if (dup) { toast('Garis itu sudah ada.', true); connectMode(false); return; }
    var g = { id: uid('g'), dari: st.from, ke: id, jenis: $('#bgeLineType').value, gaya: 'siku', belok: null };
    data.garis.push(g); commit(); connectMode(false); st.edge = g.id; st.sel = []; full(); tab('prop');
  }

  /* ---------- kanvas: seret, ubah ukuran, belokan, geser ---------- */
  var drag = null;
  stage.addEventListener('pointerdown', function (ev) {
    if (ev.button !== 0) return;
    var t = ev.target, p = toStage(ev);
    var hd = t.closest('[data-handle]');
    if (hd) { drag = { mode: 'bend', e: edge(hd.dataset.handle), axis: hd.dataset.axis }; }
    else if (t.closest('.bge-rs')) { var n0 = node(st.sel[0]); drag = { mode: 'size', n: n0, w: n0.w, h: n0.h, p: p }; }
    else if (t.closest('.bg-hit')) { selectEdge(t.closest('.bg-hit').dataset.eid); return; }
    else {
      var d = t.closest('.bg-n'), n = d ? node(d.dataset.id) : null;
      if (n && n.kunci && !ev.shiftKey && st.sel.indexOf(n.id) < 0) n = null;   // area terkunci: seret = geser kanvas
      if (n) {
        if (st.connect) { connectClick(n.id); return; }
        if (ev.shiftKey) { var i = st.sel.indexOf(n.id); if (i > -1) st.sel.splice(i, 1); else st.sel.push(n.id); select(st.sel.slice()); return; }
        if (st.sel.indexOf(n.id) < 0) select([n.id]);
        drag = { mode: 'move', p: p, start: st.sel.map(function (id) { var m = node(id); return { n: m, x: m.x, y: m.y }; }).filter(function (s) { return !s.n.kunci; }) };
      } else {
        if (!ev.shiftKey && (st.sel.length || st.edge)) { st.sel = []; st.edge = null; lines(); selDecor(); panel(); }
        drag = { mode: 'pan', x: ev.clientX, y: ev.clientY, sl: view.scrollLeft, st: view.scrollTop };
        view.classList.add('is-pan');
      }
    }
    if (drag) { drag.moved = false; stage.setPointerCapture(ev.pointerId); ev.preventDefault(); }
  });
  stage.addEventListener('pointermove', function (ev) {
    if (!drag) return;
    var p = toStage(ev), free = ev.altKey;
    if (drag.mode === 'pan') { view.scrollLeft = drag.sl - (ev.clientX - drag.x); view.scrollTop = drag.st - (ev.clientY - drag.y); return; }
    drag.moved = true;
    if (drag.mode === 'move') {
      var dx = p.x - drag.p.x, dy = p.y - drag.p.y;
      drag.start.forEach(function (s) { s.n.x = snapv(s.x + dx, free); s.n.y = snapv(s.y + dy, free); var d = R.map[s.n.id]; d.style.left = s.n.x + 'px'; d.style.top = s.n.y + 'px'; });
      lines();
    } else if (drag.mode === 'size') {
      drag.n.w = Math.max(30, snapv(drag.w + p.x - drag.p.x, free)); drag.n.h = Math.max(20, snapv(drag.h + p.y - drag.p.y, free));
      var d2 = R.map[drag.n.id]; d2.style.width = drag.n.w + 'px'; d2.style.height = drag.n.h + 'px'; lines();
    } else if (drag.mode === 'bend' && drag.e) {
      drag.e.belok = snapv(drag.axis === 'y' ? p.y : p.x, free); lines();
    }
  });
  function endDrag() {
    if (!drag) return;
    view.classList.remove('is-pan');
    if (drag.moved && drag.mode !== 'pan') { grow(); zoom(st.z); commit(); panel(); }
    drag = null;
  }
  stage.addEventListener('pointerup', endDrag);
  stage.addEventListener('pointercancel', endDrag);
  stage.addEventListener('dblclick', function (ev) { var d = ev.target.closest('.bg-n'); if (d) { select([d.dataset.id]); var j = $('#pJab'); if (j) { j.focus(); j.select(); } } });
  view.addEventListener('pointerdown', function (ev) {   // klik di luar panggung = batal pilih + geser
    if (ev.target !== view && ev.target !== size) return;
    st.sel = []; st.edge = null; lines(); selDecor(); panel();
    drag = { mode: 'pan', x: ev.clientX, y: ev.clientY, sl: view.scrollLeft, st: view.scrollTop };
    view.setPointerCapture(ev.pointerId);
  });
  view.addEventListener('pointermove', function (ev) { if (drag && drag.mode === 'pan' && ev.target === view) { view.scrollLeft = drag.sl - (ev.clientX - drag.x); view.scrollTop = drag.st - (ev.clientY - drag.y); } });
  view.addEventListener('pointerup', function () { if (drag && drag.mode === 'pan') drag = null; });
  view.addEventListener('wheel', function (ev) {
    if (!ev.ctrlKey && !ev.metaKey) return;
    ev.preventDefault();
    var r = view.getBoundingClientRect(), mx = ev.clientX - r.left, my = ev.clientY - r.top;
    var sx = (view.scrollLeft + mx) / st.z, sy = (view.scrollTop + my) / st.z;
    zoom(st.z * (ev.deltaY < 0 ? 1.1 : 1 / 1.1));
    view.scrollLeft = sx * st.z - mx; view.scrollTop = sy * st.z - my;
  }, { passive: false });

  /* ---------- simpan, impor, ekspor ---------- */
  var saving = false;
  function save() {
    if (saving) return; saving = true;
    var btn = $('[data-act="save"]'); btn.disabled = true; btn.textContent = 'Menyimpan…';
    var fd = new FormData(); fd.append('_csrf', boot.csrf); fd.append('data', JSON.stringify(data));
    fetch(boot.simpan, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { return { ok: false, pesan: 'Sesi login berakhir atau server menolak. Masuk ulang di tab baru, lalu simpan lagi.' }; } }); })
      .then(function (j) {
        if (!j.ok) { toast(j.pesan || 'Bagan belum tersimpan.', true); return; }
        saved = last = JSON.stringify(data); setState(); toast(j.pesan + (j.waktu ? ' (' + j.waktu + ')' : ''));
      })
      .catch(function () { toast('Tidak dapat terhubung ke server. Periksa koneksi, lalu simpan lagi.', true); })
      .then(function () { saving = false; btn.disabled = false; btn.textContent = 'Simpan bagan'; });
  }
  function exportJson() {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' }));
    a.download = 'bagan-satpolpp-damkar-' + new Date().toISOString().slice(0, 10) + '.json';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }
  $('#bgeImport').addEventListener('change', function () {
    var f = this.files[0]; if (!f) return;
    var rd = new FileReader();
    rd.onload = function () {
      try { var d = JSON.parse(rd.result); if (!d || !Array.isArray(d.node) || !Array.isArray(d.garis)) throw 0; d.W = +d.W || 1600; d.H = +d.H || 900; data = d; st.sel = []; st.edge = null; commit(); full(); settings(); toast('Cadangan dimuat. Tekan Simpan bagan untuk menerapkan.'); }
      catch (e) { toast('Berkas bukan cadangan bagan yang valid.', true); }
    };
    rd.readAsText(f); this.value = '';
  });

  /* ---------- tombol ---------- */
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-act],[data-align],[data-goedge],[data-tab]'); if (!b) return;
    if (b.dataset.tab) { tab(b.dataset.tab); return; }
    if (b.dataset.align) { align(b.dataset.align); return; }
    if (b.dataset.goedge) { selectEdge(b.dataset.goedge); return; }
    var e;
    switch (b.dataset.act) {
      case 'save': save(); break;
      case 'undo': undo(); break;
      case 'redo': redo(); break;
      case 'add': addNode($('#bgeNewType').value); break;
      case 'connect': connectMode(!st.connect, st.sel.length === 1 ? st.sel[0] : null); break;
      case 'link': connectMode(true, st.sel[0]); break;
      case 'zin': zoom(st.z * 1.2); break;
      case 'zout': zoom(st.z / 1.2); break;
      case 'zfit': zoomFit(); break;
      case 'grid': var on = view.classList.toggle('grid'); b.setAttribute('aria-pressed', on ? 'true' : 'false'); break;
      case 'del': delNodes(st.sel.slice()); break;
      case 'dup': dupNodes(st.sel.slice()); break;
      case 'edel': data.garis = data.garis.filter(function (x) { return x.id !== st.edge; }); st.edge = null; commit(); full(); break;
      case 'eswap': e = edge(st.edge); if (e) { var t = e.dari; e.dari = e.ke; e.ke = t; e.belok = null; commit(); full(); } break;
      case 'trim': trim(); break;
      case 'export': exportJson(); break;
      case 'import': $('#bgeImport').click(); break;
      case 'reset': if (confirm('Ganti seluruh bagan dengan templat awal?')) { data = JSON.parse(JSON.stringify(DEF)); st.sel = []; st.edge = null; commit(); full(); settings(); zoomFit(); toast('Templat awal dimuat. Tekan Simpan bagan untuk menerapkan.'); } break;
    }
  });
  var prop = $('#bgeProp');
  prop.addEventListener('input', onPanelInput); prop.addEventListener('change', onPanelInput);
  var lst = $('#bgeList');
  lst.addEventListener('click', onList); lst.addEventListener('input', onList); lst.addEventListener('change', onList);
  $('#bgeSearch').addEventListener('input', list); $('#bgeFilter').addEventListener('change', list);
  var setp = $('#bgeSet'); setp.addEventListener('input', onSet); setp.addEventListener('change', onSet);
  $('#bgeAddForm').addEventListener('submit', function (ev) {
    ev.preventDefault(); var f = ev.target;
    addNode(f.tipe.value, { jabatan: f.jabatan.value.trim(), nama: f.nama.value.trim(), atasan: f.atasan.value });
    f.jabatan.value = ''; f.nama.value = ''; tab('list'); toast('Kelas ditambahkan ke bagan.');
  });

  /* ---------- papan ketik ---------- */
  document.addEventListener('keydown', function (ev) {
    var mod = ev.ctrlKey || ev.metaKey, k = ev.key.toLowerCase();
    if (mod && k === 's') { ev.preventDefault(); save(); return; }
    var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName);
    if (typing) return;
    if (mod && k === 'z' && !ev.shiftKey) { ev.preventDefault(); undo(); return; }
    if (mod && (k === 'y' || (k === 'z' && ev.shiftKey))) { ev.preventDefault(); redo(); return; }
    if (mod && k === 'd') { ev.preventDefault(); dupNodes(st.sel.slice()); return; }
    if (mod && k === 'a') { ev.preventDefault(); select(data.node.filter(function (n) { return !n.kunci; }).map(function (n) { return n.id; })); return; }
    if (k === 'escape') { if (st.connect) connectMode(false); else { st.sel = []; st.edge = null; lines(); selDecor(); panel(); } return; }
    if (k === 'c' && !mod) { connectMode(!st.connect, st.sel.length === 1 ? st.sel[0] : null); return; }
    if (k === '0' && !mod) { zoomFit(); return; }
    if (k === 'delete' || k === 'backspace') {
      if (st.edge) { data.garis = data.garis.filter(function (x) { return x.id !== st.edge; }); st.edge = null; commit(); full(); }
      else delNodes(st.sel.slice());
      ev.preventDefault(); return;
    }
    var mv = { arrowleft: [-1, 0], arrowright: [1, 0], arrowup: [0, -1], arrowdown: [0, 1] }[k];
    if (mv && st.sel.length) {
      ev.preventDefault(); var s = ev.shiftKey ? GRID : 1;
      st.sel.forEach(function (id) { var n = node(id); if (n && !n.kunci) { n.x += mv[0] * s; n.y += mv[1] * s; var d = R.map[id]; d.style.left = n.x + 'px'; d.style.top = n.y + 'px'; } });
      lines(); clearTimeout(nudgeT); nudgeT = setTimeout(function () { commit(); panel(); }, 350);
    }
  });
  var nudgeT;
  window.addEventListener('beforeunload', function (ev) { if (last !== saved) { ev.preventDefault(); ev.returnValue = ''; } });

  /* ---------- mulai ---------- */
  $('#bgeNewType').innerHTML = opts(B.TIPE, 'unit');
  $('#bgeLineType').innerHTML = opts(B.JENIS, 'lapor');
  $('#bgeFilter').innerHTML = '<option value="">Semua jenis</option>' + opts(B.TIPE, '');
  full(); setState(); requestAnimationFrame(zoomFit);
})();
