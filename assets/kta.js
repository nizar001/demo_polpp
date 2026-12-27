/* Kartu biodata (KTA): dibuat dari data JSON dengan DOM biasa. Semua teks lewat textContent. */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var IKON = {
    nama: 'M12 12a4.2 4.2 0 1 0 0-8.4 4.2 4.2 0 0 0 0 8.4zM4 21c.6-4 4-6.2 8-6.2s7.4 2.2 8 6.2',
    ttl: 'M4 6.5h16V20H4zM4 10.5h16M8 4v4M16 4v4M8 14h2M12 14h2M16 14h.01M8 17h2M12 17h2',
    nip: 'M3.5 5.5h17v13h-17zM7 10a2 2 0 1 0 0 .01M12.5 9.5h5M12.5 13h5M5.5 16c.6-1.6 3.4-1.6 4 0',
    alamat: 'M3.5 11.5 12 4l8.5 7.5M6 10v9.5h12V10M10 19.5v-5h4v5',
    status: 'M9 8.5a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM15 8.5a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM8 6l1.2-2h1.6L12 6',
    jabatan: 'M4 8h16v11H4zM9 8V5.5h6V8M4 13h16M11 13v2h2v-2'
  };
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
  function ikon(k) {
    var s = document.createElementNS(NS, 'svg'); s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('aria-hidden', 'true');
    var p = document.createElementNS(NS, 'path'); p.setAttribute('d', IKON[k] || IKON.nama); s.appendChild(p); return s;
  }
  function inisial(n) {
    return String(n || '').replace(/\b(Drs?|Ir|H|Hj)\.?\s/g, '').split(/[\s.,]+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase();
  }
  function render(b) {
    var w = el('div', 'kta-w'), c = el('div', 'kta t-' + (b.tema === 'damkar' ? 'damkar' : 'satpolpp')); w.appendChild(c);
    var bg = el('div', 'kta-bg'); if (b.latar) bg.style.backgroundImage = 'url("' + b.latar.replace(/"/g, '%22') + '")'; c.appendChild(bg);

    var head = el('div', 'kta-head');
    function logo(src, alt) { if (!src) return el('span'); var i = el('img', 'kta-lg'); i.src = src; i.alt = alt; i.decoding = 'async'; return i; }
    var ttl = el('div', 'kta-ttl');
    if (b.j1) ttl.appendChild(el('span', 'a', b.j1));
    if (b.j2) ttl.appendChild(el('span', 'b', b.j2));
    if (b.j3) ttl.appendChild(el('span', 'c', b.j3));
    head.appendChild(logo(b.logo_kiri, 'Lambang kabupaten')); head.appendChild(ttl); head.appendChild(logo(b.logo_kanan, 'Logo satuan'));
    c.appendChild(head);
    c.appendChild(el('div', 'kta-rib', 'KARTU BIODATA'));

    var fr = el('div', 'kta-foto');
    if (b.foto) { var im = el('img'); im.src = b.foto; im.alt = 'Foto ' + (b.nama || 'pejabat'); im.decoding = 'async'; fr.appendChild(im); }
    else { var ini = el('div', 'kta-ini', inisial(b.nama) || '?'); ini.setAttribute('aria-hidden', 'true'); fr.appendChild(ini); }
    c.appendChild(fr);

    var dl = el('dl', 'kta-rows');
    [{ k: 'nama', label: 'Nama', nilai: b.nama || 'Belum diisi' }].concat(b.baris || []).forEach(function (r) {
      var row = el('div', 'kta-r' + (String(r.nilai).length > 26 ? ' long' : '')), dt = el('dt'); dt.appendChild(ikon(r.k)); dt.appendChild(el('span', '', r.label));
      var dd = el('dd'); dd.appendChild(el('span', '', r.nilai)); row.appendChild(dt); row.appendChild(dd); dl.appendChild(row);
    });
    c.appendChild(dl);
    if (b.motto) { var f = el('div', 'kta-foot'); f.appendChild(el('p', '', b.motto)); c.appendChild(f); }
    return w;
  }
  var dlg;
  function open(b) {
    if (!dlg) {
      dlg = el('dialog', 'kta-dlg'); dlg.setAttribute('aria-label', 'Kartu biodata');
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      document.body.appendChild(dlg);
    }
    dlg.textContent = '';
    var x = el('button', 'kta-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Tutup kartu'); x.addEventListener('click', function () { dlg.close(); });
    dlg.appendChild(x); dlg.appendChild(render(b)); dlg.showModal(); x.focus();
  }
  window.KTA = { render: render, open: open };
})();
