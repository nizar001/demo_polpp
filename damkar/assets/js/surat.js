/* =====================================================================
   Editor surat metode Word-Excel (mail merge) - Damkar Majalengka
   - Template bergaya Word (contenteditable) dengan kolom {{nama_kolom}}
   - Data penerima dari Excel/CSV (satu baris = satu surat) atau isian manual
   - Simpan ke database, cetak langsung, unduh Word, bagikan WhatsApp
   ===================================================================== */
(function () {
  'use strict';
  var C = window.SURAT;
  var $ = function (s) { return document.querySelector(s); };
  var ed = $('#editor'), pv = $('#preview');
  var S = { records: [], cur: 0, mode: 'edit', scope: 'one', saved: {}, urut0: 1, tplEdited: false, defPerihal: '' };
  var L = { pos: 'kiri', size: 76, file: '' };
  var FIXED = ['nomor', 'tanggal', 'kota', 'sifat', 'lampiran', 'perihal', 'penandatangan', 'jabatan_ttd', 'pangkat_ttd', 'nip_ttd'];
  var MANUAL = ['nama', 'jabatan', 'instansi', 'alamat', 'no_wa', 'hari_tanggal', 'waktu', 'tempat', 'acara'];
  var BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var ROM = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
  var ALIAS = { wa: 'no_wa', whatsapp: 'no_wa', hp: 'no_wa', no_hp: 'no_wa', nomor_wa: 'no_wa', nomor_hp: 'no_wa', telepon: 'no_wa', telp: 'no_wa', no_telepon: 'no_wa', nama_penerima: 'nama', tanggal_kegiatan: 'hari_tanggal', hari_dan_tanggal: 'hari_tanggal', lokasi: 'tempat', kegiatan: 'acara', perusahaan: 'instansi', organisasi: 'instansi' };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function val(id) { var e = document.getElementById(id); return e ? e.value : ''; }
  function setVal(id, v) { var e = document.getElementById(id); if (e) e.value = v == null ? '' : v; }
  function pad(n, l) { n = String(n); while (n.length < l) n = '0' + n; return n; }
  function tglIndo(iso) { var p = (iso || '').split('-'); return p.length === 3 ? parseInt(p[2], 10) + ' ' + BULAN[parseInt(p[1], 10) - 1] + ' ' + p[0] : ''; }
  function normKey(k) { var n = String(k).toLowerCase().trim().replace(/[\s\/\-\.]+/g, '_').replace(/[^a-z0-9_]/g, '').replace(/^_+|_+$/g, ''); return ALIAS[n] || n; }

  /* ---------------- kop surat & logo ---------------- */
  function logoSrc(abs) { return L.file ? (abs ? C.uploadAbs : C.uploadBase) + L.file : (abs ? C.logoAbs : C.logoUrl); }
  function buildKop(abs) {
    var s = L.size, w = s + 8, row, tdI, tdS;
    var img = '<img src="' + esc(logoSrc(abs)) + '" alt="Logo" width="' + s + '" height="' + s + '" style="width:' + s + 'px;height:' + s + 'px;object-fit:contain">';
    var tdT = '<td style="text-align:center;padding:0 0 8px;font-family:\'Times New Roman\',serif;line-height:1.25">';
    if (L.pos === 'tanpa') row = tdT + C.kopTeks + '</td>';
    else if (L.pos === 'tengah') row = tdT + '<div style="padding-bottom:4px">' + img + '</div>' + C.kopTeks + '</td>';
    else {
      tdI = '<td style="width:' + w + 'px;padding:0 0 8px;vertical-align:middle;text-align:' + (L.pos === 'kanan' ? 'right' : 'left') + '">' + img + '</td>';
      tdS = '<td style="width:' + w + 'px"></td>';
      row = L.pos === 'kiri' ? tdI + tdT + C.kopTeks + '</td>' + tdS : tdS + tdT + C.kopTeks + '</td>' + tdI;
    }
    return '<table class="kop" style="width:100%;border-collapse:collapse;border-bottom:3px double #000;margin-bottom:14px"><tbody><tr>' + row + '</tr></tbody></table>';
  }
  function syncLogoUI() {
    document.querySelectorAll('#logoPos button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-pos') === L.pos); });
    $('#logoSize').value = L.size; $('#logoSizeOut').textContent = L.size; $('#logoSize').disabled = L.pos === 'tanpa';
    $('#logoThumb').src = logoSrc(false); $('#kop').innerHTML = buildKop(false);
    var ki = document.querySelector('#kop img'); if (ki) ki.title = 'Klik untuk mengubah logo';
  }
  function applyKop() { syncLogoUI(); refresh(); }

  /* ---------------- nomor surat ---------------- */
  function fmtNomor(urut) {
    var t = val('tgl') || C.today, p = t.split('-');
    var kode = C.klas[val('klas')] || '000';
    return C.fmt.replace('{urut}', pad(urut, 3)).replace('{kode}', kode).replace('{unit}', C.unit).replace('{romawi}', ROM[parseInt(p[1], 10)]).replace('{bulan}', p[1]).replace('{tahun}', p[0]);
  }
  function nomorFor(i) { return S.saved[i] ? S.saved[i].nomor : fmtNomor(S.urut0 + i); }
  function fetchUrut() {
    if (C.existing) { setVal('nomorPrev', C.existing.no_surat); return; }
    fetch(C.ajax + '?a=nomor&tgl=' + encodeURIComponent(val('tgl')) + '&klas=' + encodeURIComponent(val('klas')), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (j) { if (j.ok) { S.urut0 = j.urut; setVal('nomorPrev', j.nomor); refresh(); } }).catch(function () { setVal('nomorPrev', fmtNomor(S.urut0)); });
  }

  /* ---------------- data & merge ---------------- */
  function fixed() {
    return { tanggal: tglIndo(val('tgl')), kota: C.kota, sifat: C.sifat[val('sifat')] || '', lampiran: val('lampiran') || '-', perihal: val('perihal'),
      penandatangan: val('ttdNama'), jabatan_ttd: val('ttdJab'), pangkat_ttd: val('ttdPangkat'), nip_ttd: val('ttdNip') };
  }
  function manual() { var o = {}; MANUAL.forEach(function (k) { o[k] = val('m_' + k); }); return o; }
  function count() { return S.records.length || 1; }
  function record(i) { return S.records.length ? S.records[i] : manual(); }
  function dataFor(i, keepNomor) {
    var d = fixed(), r = record(i);
    Object.keys(r).forEach(function (k) { if (String(r[k]).trim() !== '') d[k] = r[k]; });
    d.nomor = keepNomor && !S.saved[i] ? '[[NOMOR]]' : nomorFor(i);
    if (d.perihal && d.perihal.indexOf('{{') >= 0) d.perihal = render(d.perihal, d, false);
    return d;
  }
  function source() {
    var tmp = document.createElement('div'); tmp.innerHTML = ed.innerHTML;
    tmp.querySelectorAll('.tok').forEach(function (n) { n.replaceWith(document.createTextNode(n.textContent)); });
    return tmp.innerHTML.replace(/\{\{((?:<[^>]*>|\s|&nbsp;)*)([a-zA-Z0-9_]+)((?:<[^>]*>|\s|&nbsp;)*)\}\}/g, '{{$2}}');
  }
  function fmtVal(v) { return esc(v).replace(/\r?\n/g, '<br>'); }
  function render(src, data, mark) {
    return src.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (m, k) {
      var v = data[k];
      if (k === 'nomor' && v === '[[NOMOR]]') return v;
      if (v == null || String(v).trim() === '') return mark ? '<span class="tok miss">{{' + k + '}}</span>' : '';
      return fmtVal(v);
    });
  }
  function missing(i) {
    var d = dataFor(i), out = [], seen = {}, src = source();
    src.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (m, k) { if (!seen[k] && (d[k] == null || String(d[k]).trim() === '')) { seen[k] = 1; out.push(k); } return m; });
    return out;
  }
  function wrapTokens(html) { return html.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, '<span class="tok" contenteditable="false">{{$1}}</span>'); }
  function bodyHTML(i, keepNomor) { return render(source(), dataFor(i, keepNomor), false); }
  function waOf(i) { var r = record(i); return r.no_wa || ''; }
  function tujuanOf(i) { var r = record(i); return (r.nama || '').trim() ? (r.nama + (r.instansi ? ', ' + r.instansi : '')) : (r.instansi || 'Penerima'); }

  /* ---------------- tampilan ---------------- */
  function setMode(m) {
    S.mode = m; $('#mEdit').classList.toggle('on', m === 'edit'); $('#mPrev').classList.toggle('on', m === 'prev');
    ed.style.display = m === 'edit' ? '' : 'none'; pv.style.display = m === 'prev' ? '' : 'none';
    $('#tb').style.visibility = m === 'edit' ? 'visible' : 'hidden'; refresh();
  }
  function refresh() {
    if (S.mode === 'prev') pv.innerHTML = render(source(), dataFor(S.cur), true);
    var n = S.records.length;
    $('#recNav').style.display = n ? 'flex' : 'none'; $('#scopeSeg').style.display = n > 1 ? 'inline-flex' : 'none';
    if (n) { var r = S.records[S.cur]; $('#recLabel').textContent = 'Surat ' + (S.cur + 1) + ' dari ' + n + (r.nama ? ' - ' + r.nama : ''); }
    $('#bSave').lastChild.textContent = ' ' + (S.scope === 'all' && n > 1 ? 'Simpan semua (' + n + ')' : 'Simpan');
    var sv = S.saved[S.cur];
    $('#status').textContent = sv ? 'Tersimpan: ' + sv.nomor + (sv.sig === sigOf(S.cur) ? '' : ' (ada perubahan belum disimpan)') : 'Belum disimpan';
    document.querySelectorAll('#recList div').forEach(function (d, k) { d.classList.toggle('cur', k === S.cur); });
    updateStats();
  }
  function updateStats() {
    var src = S.mode === 'prev' ? pv : ed, t = (src.innerText || '').replace(/\u00a0/g, ' ').trim();
    var words = t ? t.split(/\s+/).length : 0, z = parseFloat($('#zoom').value) || 1, paper = $('#paper');
    var mm = 96 / 25.4, h = paper.getBoundingClientRect().height / z / mm, pages = Math.max(1, Math.ceil((h - 36) / 261));
    $('#stPage').textContent = pages + ' halaman'; $('#stWords').textContent = words + ' kata'; $('#stChars').textContent = t.length + ' karakter';
  }
  function renderChips() {
    var keys = FIXED.slice(), extra = S.records.length ? Object.keys(S.records[0]) : MANUAL;
    extra.forEach(function (k) { if (keys.indexOf(k) < 0) keys.push(k); });
    $('#chips').innerHTML = keys.map(function (k) { return '<button type="button" data-k="' + esc(k) + '"' + (FIXED.indexOf(k) < 0 ? ' class="x"' : '') + '>{{' + esc(k) + '}}</button>'; }).join('');
  }
  function renderRecList() {
    var box = $('#recBox'), n = S.records.length;
    box.style.display = n ? 'block' : 'none'; $('#manualBox').open = !n;
    if (!n) return;
    $('#recCount').textContent = n + ' penerima dimuat';
    $('#recList').innerHTML = S.records.map(function (r, k) { return '<div data-i="' + k + '" style="padding:6px 10px;border-bottom:1px solid var(--line);cursor:pointer"><b>' + (k + 1) + '.</b> ' + esc(r.nama || r.instansi || '(tanpa nama)') + '<span class="muted small"> ' + esc(r.no_wa || '') + '</span></div>'; }).join('');
  }

  /* ---------------- template ---------------- */
  function loadTemplate(id) {
    var t = C.tpl[id];
    if (!id) { ed.innerHTML = '<p><br></p>'; S.tplEdited = false; return; }
    ed.innerHTML = wrapTokens(t.isi); S.tplEdited = false;
    if (!val('perihal') || val('perihal') === S.defPerihal) { setVal('perihal', t.perihal || ''); S.defPerihal = t.perihal || ''; }
    refresh();
  }

  /* ---------------- impor Excel / CSV ---------------- */
  function parseCSV(text) {
    var rows = [], row = [], cur = '', q = false, i, c;
    text = text.replace(/^﻿/, '');
    var delim = (text.split('\n')[0].match(/;/g) || []).length > (text.split('\n')[0].match(/,/g) || []).length ? ';' : ',';
    for (i = 0; i < text.length; i++) {
      c = text[i];
      if (q) { if (c === '"') { if (text[i + 1] === '"') { cur += '"'; i++; } else q = false; } else cur += c; }
      else if (c === '"') q = true; else if (c === delim) { row.push(cur); cur = ''; }
      else if (c === '\n') { row.push(cur); rows.push(row); row = []; cur = ''; } else if (c !== '\r') cur += c;
    }
    if (cur !== '' || row.length) { row.push(cur); rows.push(row); }
    return rows;
  }
  function toRecords(table) {
    if (!table.length) return [];
    var heads = table[0].map(normKey), out = [];
    for (var r = 1; r < table.length; r++) {
      var o = {}, any = false;
      heads.forEach(function (h, c) { if (!h) return; var v = table[r][c] == null ? '' : String(table[r][c]).trim(); if (v !== '') any = true; if (!(h in o) || v !== '') o[h] = v; });
      if (any) out.push(o);
    }
    return out;
  }

  /* ---- pembaca .xlsx bawaan (tanpa pustaka; cadangan jika SheetJS tidak termuat) ---- */
  function inflateRaw(u8) {
    var ds = new DecompressionStream('deflate-raw'), w = ds.writable.getWriter(); w.write(u8); w.close();
    return new Response(ds.readable).arrayBuffer().then(function (b) { return new Uint8Array(b); });
  }
  function unzip(buf) {
    var dv = new DataView(buf), u8 = new Uint8Array(buf), i = u8.length - 22, files = {}, td = new TextDecoder('utf-8');
    while (i >= 0 && dv.getUint32(i, true) !== 0x06054b50) i--;
    if (i < 0) throw new Error('Bukan file .xlsx yang valid');
    var n = dv.getUint16(i + 10, true), p = dv.getUint32(i + 16, true), jobs = [];
    for (var k = 0; k < n; k++) {
      var method = dv.getUint16(p + 10, true), csize = dv.getUint32(p + 20, true), nl = dv.getUint16(p + 28, true), el = dv.getUint16(p + 30, true), cl = dv.getUint16(p + 32, true), off = dv.getUint32(p + 42, true);
      var name = td.decode(u8.subarray(p + 46, p + 46 + nl)); p += 46 + nl + el + cl;
      if (!/^xl\/(sharedStrings\.xml|worksheets\/sheet\d+\.xml)$/.test(name)) continue;
      var ls = off + 30 + dv.getUint16(off + 26, true) + dv.getUint16(off + 28, true), data = u8.subarray(ls, ls + csize);
      (function (nm, m, d) { jobs.push((m === 0 ? Promise.resolve(d) : inflateRaw(d)).then(function (x) { files[nm] = td.decode(x); })); })(name, method, data);
    }
    return Promise.all(jobs).then(function () { return files; });
  }
  function colIdx(ref) { var m = /^([A-Z]+)/.exec(ref)[1], n = 0; for (var i = 0; i < m.length; i++) n = n * 26 + m.charCodeAt(i) - 64; return n - 1; }
  function readXlsxNative(buf) {
    if (!window.DecompressionStream) return Promise.reject(new Error('Browser ini tidak mendukung impor .xlsx. Simpan file sebagai .csv.'));
    return unzip(buf).then(function (f) {
      var parser = new DOMParser(), shared = [];
      if (f['xl/sharedStrings.xml']) {
        var sx = parser.parseFromString(f['xl/sharedStrings.xml'], 'application/xml');
        Array.prototype.forEach.call(sx.getElementsByTagName('si'), function (si) { shared.push(Array.prototype.map.call(si.getElementsByTagName('t'), function (t) { return t.textContent; }).join('')); });
      }
      var names = Object.keys(f).filter(function (k) { return /worksheets\//.test(k); }).sort();
      if (!names.length) throw new Error('Lembar kerja tidak ditemukan');
      var doc = parser.parseFromString(f[names[0]], 'application/xml'), table = [];
      Array.prototype.forEach.call(doc.getElementsByTagName('row'), function (row) {
        var r = []; Array.prototype.forEach.call(row.getElementsByTagName('c'), function (c) {
          var t = c.getAttribute('t'), v = c.getElementsByTagName('v')[0], val = '';
          if (t === 'inlineStr') val = Array.prototype.map.call(c.getElementsByTagName('t'), function (x) { return x.textContent; }).join('');
          else if (v) val = t === 's' ? (shared[+v.textContent] || '') : v.textContent;
          r[colIdx(c.getAttribute('r'))] = val;
        });
        for (var q = 0; q < r.length; q++) if (r[q] === undefined) r[q] = '';
        table.push(r);
      });
      return table;
    });
  }

  function loadFile(f) {
    if (!f) return;
    var isCsv = /\.csv$/i.test(f.name), rd = new FileReader();
    rd.onerror = function () { toast('File tidak dapat dibaca.', true); };
    rd.onload = function (e) {
      var done = function (table) {
        var recs = toRecords(table);
        if (!recs.length) { toast('Tidak ada baris data. Pastikan baris pertama berisi nama kolom.', true); return; }
        if (recs.length > 300) { toast('Maksimal 300 baris per impor. Hanya 300 baris pertama dimuat.', true); recs = recs.slice(0, 300); }
        S.records = recs; S.cur = 0; S.saved = {}; S.scope = recs.length > 1 ? S.scope : 'one';
        renderRecList(); renderChips(); refresh();
        toast(recs.length + ' penerima berhasil dimuat. Kolom: ' + Object.keys(recs[0]).join(', '));
      }, fail = function (err) { toast('Gagal membaca file: ' + err.message, true); };
      try {
        if (isCsv) return done(parseCSV(new TextDecoder('utf-8').decode(e.target.result)));
        if (window.XLSX) { var wb = XLSX.read(e.target.result, { type: 'array' }); return done(XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, defval: '', raw: false })); }
        if (/\.xls$/i.test(f.name)) return fail(new Error('Format .xls lama memerlukan koneksi internet. Simpan sebagai .xlsx atau .csv.'));
        readXlsxNative(e.target.result).then(done, fail);
      } catch (err) { fail(err); }
    };
    rd.readAsArrayBuffer(f);
  }

  /* ---------------- simpan ---------------- */
  function sigOf(i) { return JSON.stringify([bodyHTML(i, true), tujuanOf(i), waOf(i), dataFor(i).perihal, val('sifat'), val('lampiran'), val('klas'), val('ttdNama'), L.pos, L.size, L.file]); }
  function indexes() { return S.scope === 'all' && S.records.length > 1 ? S.records.map(function (_, i) { return i; }) : [S.cur]; }
  function checkMissing(idx) {
    var msgs = [];
    idx.forEach(function (i) { var m = missing(i); if (m.length) msgs.push((S.records.length ? 'Surat ' + (i + 1) + ': ' : '') + m.join(', ')); });
    if (!msgs.length) return true;
    return window.confirm('Ada kolom yang masih kosong (akan tercetak kosong):\n\n' + msgs.slice(0, 6).join('\n') + (msgs.length > 6 ? '\n...' : '') + '\n\nLanjutkan?');
  }
  function save(idx) {
    for (var k = 0; k < idx.length; k++) if (!dataFor(idx[k]).perihal) { toast('Perihal wajib diisi.', true); $('#perihal').focus(); return Promise.reject(); }
    var items = idx.map(function (i) { return { id: S.saved[i] ? S.saved[i].id : 0, isi: bodyHTML(i, true), tujuan: tujuanOf(i), no_wa: waOf(i), perihal: dataFor(i).perihal }; });
    var meta = { tgl: val('tgl'), klas: val('klas'), sifat: val('sifat'), lampiran: val('lampiran'), ttd: val('ttdNama'), perihal: val('perihal'), logo: { pos: L.pos, size: L.size, file: L.file } };
    $('#bSave').disabled = true;
    return fetch(C.ajax + '?a=save', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf, 'Accept': 'application/json' }, body: JSON.stringify({ meta: meta, items: items }) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        $('#bSave').disabled = false;
        if (!j.ok) { toast(j.msg || 'Gagal menyimpan.', true); return Promise.reject(); }
        j.items.forEach(function (it, n) { var i = idx[n]; S.saved[i] = { id: it.id, token: it.token, nomor: it.nomor, url: it.url }; });
        idx.forEach(function (i) { S.saved[i].sig = sigOf(i); });
        refresh(); toast(idx.length > 1 ? idx.length + ' surat tersimpan.' : 'Surat tersimpan dengan nomor ' + j.items[0].nomor);
      }, function (e) { $('#bSave').disabled = false; toast('Koneksi ke server gagal.', true); return Promise.reject(e); });
  }
  function ensureSaved(idx) {
    var need = idx.filter(function (i) { return !S.saved[i] || S.saved[i].sig !== sigOf(i); });
    return need.length ? save(need) : Promise.resolve();
  }

  /* ---------------- cetak & Word ---------------- */
  function kopAbs() { return buildKop(true); }
  function docs(idx, wordBreak) {
    var sep = wordBreak ? '<br clear="all" style="page-break-before:always;mso-break-type:page-break">' : '';
    return idx.map(function (i, n) {
      var inner = '<div class="surat" style="font-family:\'Times New Roman\',Times,serif;font-size:12pt;line-height:1.5;color:#000">' + kopAbs() + bodyHTML(i, false) + '</div>';
      return wordBreak ? (n ? sep : '') + inner : '<div class="pg">' + inner + '</div>';
    }).join('');
  }
  function printHTML(html) {
    var f = document.createElement('iframe'); f.setAttribute('aria-hidden', 'true'); f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    document.body.appendChild(f);
    var d = f.contentWindow.document; d.open();
    d.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Surat</title><style>@page{size:A4;margin:18mm 20mm}body{margin:0;font-family:"Times New Roman",Times,serif;font-size:12pt;line-height:1.5;color:#000}p{margin:0 0 10px}table{border-collapse:collapse}.pg{page-break-after:always}.pg:last-child{page-break-after:auto}.tok{background:none}</style></head><body>' + html + '</body></html>');
    d.close();
    setTimeout(function () { f.contentWindow.focus(); f.contentWindow.print(); }, 450);
    setTimeout(function () { f.remove(); }, 90000);
  }
  function doPrint() {
    var idx = indexes(); if (!checkMissing(idx)) return;
    ensureSaved(idx).then(function () { printHTML(docs(idx, false)); }, function () {});
  }
  function doWord() {
    var idx = indexes(); if (!checkMissing(idx)) return;
    ensureSaved(idx).then(function () {
      var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><title>Surat</title><!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]--><style>@page Section1{size:21.0cm 29.7cm;margin:1.8cm 2.2cm 1.8cm 2.2cm}div.Section1{page:Section1}body{font-family:"Times New Roman",serif;font-size:12pt}p{margin:0 0 8pt;line-height:150%}table{border-collapse:collapse}</style></head><body><div class="Section1">' + docs(idx, true) + '</div></body></html>';
      var nm = (idx.length > 1 ? 'Surat_Gabungan_' + idx.length : 'Surat_' + (S.saved[idx[0]] ? S.saved[idx[0]].nomor.replace(/[^A-Za-z0-9]+/g, '-') : 'baru'));
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿', html], { type: 'application/msword' })); a.download = nm + '.doc';
      document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
      toast('File Word diunduh.');
    }, function () {});
  }

  /* ---------------- WhatsApp ---------------- */
  function waText(i) {
    var d = dataFor(i), sv = S.saved[i];
    return 'Yth. ' + (record(i).nama || tujuanOf(i)) + ',\n\nBersama ini kami kirimkan surat resmi dari ' + C.instansi + ':\nNomor: ' + sv.nomor + '\nPerihal: ' + d.perihal + '\n\nSurat dapat dibuka, dicetak, atau diunduh melalui tautan berikut:\n' + sv.url + '\n\nTerima kasih.\n' + C.singkat;
  }
  function markShared(i, no) {
    fetch(C.ajax + '?a=shared', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf }, body: JSON.stringify({ id: S.saved[i].id, no_wa: no }) });
  }
  function doWa() {
    var idx = indexes(); if (!checkMissing(idx)) return;
    ensureSaved(idx).then(function () {
      var h = '';
      idx.forEach(function (i) {
        h += '<div class="card" style="padding:14px;margin-bottom:10px" data-i="' + i + '"><b>' + esc(S.saved[i].nomor) + '</b><div class="muted small" style="margin-bottom:8px">Kepada: ' + esc(tujuanOf(i)) + '</div>' +
          '<div class="fg"><label>Nomor WhatsApp tujuan</label><input class="in wa-no" inputmode="tel" placeholder="08xxxxxxxxxx" value="' + esc(waOf(i)) + '"></div>' +
          (idx.length === 1 ? '<div class="fg"><label>Pesan</label><textarea class="in wa-msg" style="min-height:170px">' + esc(waText(i)) + '</textarea></div>' : '<input type="hidden" class="wa-msg" value="' + esc(waText(i)) + '">') +
          '<button type="button" class="btn btn-wa wa-go">Kirim ke WhatsApp</button> <span class="small muted wa-ok"></span></div>';
      });
      $('#waBody').innerHTML = h; $('#waModal').classList.add('open');
      var first = $('#waBody .wa-no'); if (first) first.focus();
    }, function () {});
  }

  /* ---------------- toolbar editor ---------------- */
  var savedRange = null;
  document.addEventListener('selectionchange', function () {
    var s = window.getSelection(); if (s.rangeCount && ed.contains(s.anchorNode)) savedRange = s.getRangeAt(0).cloneRange();
  });
  function restoreSel() { ed.focus(); if (savedRange) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(savedRange); } }
  function insertHTML(h) { restoreSel(); document.execCommand('insertHTML', false, h); S.tplEdited = true; refresh(); }
  function setFontSize(pt) {
    restoreSel(); if (!pt) return;
    document.execCommand('fontSize', false, '7');
    ed.querySelectorAll('font[size="7"]').forEach(function (f) { var s = document.createElement('span'); s.style.fontSize = pt + 'pt'; while (f.firstChild) s.appendChild(f.firstChild); f.replaceWith(s); });
  }

  /* ---------------- inisialisasi ---------------- */
  function applyTtd(v) {
    var t = C.ttdList[parseInt(v, 10)], manualMode = v === 'x';
    if (t) { setVal('ttdNama', t.nama); setVal('ttdJab', t.jabatan); setVal('ttdPangkat', t.pangkat); setVal('ttdNip', t.nip); }
    ['ttdNama', 'ttdJab', 'ttdPangkat', 'ttdNip'].forEach(function (id) { if (manualMode) $('#' + id).value = ''; });
  }
  function init() {
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    applyTtd('0'); renderChips(); syncLogoUI();
    var ex = C.existing;
    if (ex) {
      setVal('tgl', ex.tgl_surat); setVal('sifat', ex.sifat); setVal('klas', ex.klasifikasi_id || ''); setVal('lampiran', ex.lampiran === '-' ? '' : ex.lampiran); setVal('perihal', ex.perihal);
      setVal('m_nama', ex.tujuan); setVal('m_no_wa', ex.no_wa);
      var idx = -1; C.ttdList.forEach(function (t, k) { if (t.nama === ex.penandatangan) idx = k; });
      if (idx >= 0) { setVal('ttd', idx); applyTtd(String(idx)); } else if (ex.penandatangan) { setVal('ttd', 'x'); setVal('ttdNama', ex.penandatangan); }
      L.pos = ex.logo_posisi || 'kiri'; L.size = parseInt(ex.logo_ukuran, 10) || 76; L.file = ex.logo_file || ''; syncLogoUI();
      ed.innerHTML = ex.isi; setVal('nomorPrev', ex.no_surat); $('#tpl').disabled = true;
      S.saved[0] = { id: ex.id, token: ex.token, nomor: ex.no_surat, url: C.publicBase + '?t=' + ex.token };
      S.saved[0].sig = sigOf(0); refresh();
    } else {
      var first = Object.keys(C.tpl)[0];
      if (first) { setVal('tpl', first); loadTemplate(first); } else ed.innerHTML = '<p><br></p>';
      fetchUrut();
    }
    refresh();
  }

  /* ---------------- event ---------------- */
  $('#mEdit').onclick = function () { setMode('edit'); }; $('#mPrev').onclick = function () { setMode('prev'); };
  $('#sOne').onclick = function () { S.scope = 'one'; $('#sOne').classList.add('on'); $('#sAll').classList.remove('on'); refresh(); };
  $('#sAll').onclick = function () { S.scope = 'all'; $('#sAll').classList.add('on'); $('#sOne').classList.remove('on'); refresh(); };
  $('#zoom').onchange = function () { $('#docWrap').style.zoom = this.value; updateStats(); };
  $('#rPrev').onclick = function () { S.cur = (S.cur - 1 + S.records.length) % S.records.length; refresh(); };
  $('#rNext').onclick = function () { S.cur = (S.cur + 1) % S.records.length; refresh(); };
  $('#recList').addEventListener('click', function (e) { var d = e.target.closest('[data-i]'); if (d) { S.cur = +d.getAttribute('data-i'); refresh(); } });
  $('#recClear').onclick = function () { S.records = []; S.cur = 0; S.saved = {}; S.scope = 'one'; renderRecList(); renderChips(); refresh(); };
  $('#tpl').onchange = function () { if (S.tplEdited && !window.confirm('Mengganti template akan menghapus perubahan pada isi surat. Lanjutkan?')) { this.value = ''; return; } loadTemplate(this.value); };
  $('#ttd').onchange = function () { applyTtd(this.value); refresh(); };
  ['tgl', 'klas'].forEach(function (id) { $('#' + id).addEventListener('change', function () { S.saved = C.existing ? S.saved : {}; fetchUrut(); refresh(); }); });
  document.querySelector('.sx-side').addEventListener('input', refresh);
  ed.addEventListener('input', function () { S.tplEdited = true; refresh(); });
  $('#chips').addEventListener('click', function (e) { var b = e.target.closest('button[data-k]'); if (b) insertHTML('<span class="tok" contenteditable="false">{{' + b.getAttribute('data-k') + '}}</span>&nbsp;'); });
  $('#tb').addEventListener('mousedown', function (e) { if (e.target.closest('.tb') && e.target.tagName !== 'INPUT') e.preventDefault(); });
  document.querySelectorAll('#tb [data-cmd]').forEach(function (b) { b.onclick = function () { restoreSel(); document.execCommand(b.getAttribute('data-cmd'), false, null); S.tplEdited = true; refresh(); }; });
  $('#blk').onchange = function () { restoreSel(); document.execCommand('formatBlock', false, this.value); };
  $('#fs').onchange = function () { setFontSize(this.value); this.value = ''; refresh(); };
  $('#tbTable').onclick = function () {
    var r = parseInt(window.prompt('Jumlah baris', '3'), 10), c = parseInt(window.prompt('Jumlah kolom', '3'), 10);
    if (!(r > 0 && c > 0 && r <= 30 && c <= 10)) return;
    var h = '<table style="width:100%;border-collapse:collapse" border="1" cellpadding="4"><tbody>';
    for (var i = 0; i < r; i++) { h += '<tr>'; for (var j = 0; j < c; j++) h += '<td>&nbsp;</td>'; h += '</tr>'; }
    insertHTML(h + '</tbody></table><p><br></p>');
  };
  $('#tbBreak').onclick = function () { insertHTML('<div style="page-break-after:always"></div><p><br></p>'); };
  $('#bSave').onclick = function () { var idx = indexes(); if (checkMissing(idx)) save(idx).then(function () {}, function () {}); };
  $('#bPrint').onclick = doPrint; $('#bWord').onclick = doWord; $('#bWa').onclick = doWa;
  $('#bTpl').onclick = function () {
    var nama = window.prompt('Nama template baru:'); if (!nama) return;
    fetch(C.ajax + '?a=save_template', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf }, body: JSON.stringify({ nama: nama, isi: source(), perihal: val('perihal') }) })
      .then(function (r) { return r.json(); }).then(function (j) { toast(j.ok ? 'Template "' + j.nama + '" tersimpan. Muat ulang halaman untuk memakainya.' : j.msg, !j.ok); });
  };
  $('#waX').onclick = function () { $('#waModal').classList.remove('open'); };
  $('#waModal').addEventListener('click', function (e) {
    if (e.target.id === 'waModal') { e.target.classList.remove('open'); return; }
    var go = e.target.closest('.wa-go'); if (!go) return;
    var card = go.closest('[data-i]'), i = +card.getAttribute('data-i'), no = card.querySelector('.wa-no').value;
    if (window.bukaWA(no, card.querySelector('.wa-msg').value)) { markShared(i, no); card.querySelector('.wa-ok').textContent = 'WhatsApp dibuka'; }
  });
  document.querySelector('#logoPos').addEventListener('click', function (e) { var b = e.target.closest('button[data-pos]'); if (b) { L.pos = b.getAttribute('data-pos'); applyKop(); } });
  $('#logoSize').addEventListener('input', function () { L.size = parseInt(this.value, 10) || 76; $('#logoSizeOut').textContent = L.size; syncLogoUI(); refresh(); });
  $('#logoAdd').onclick = function () { $('#logoFile').click(); };
  $('#logoReset').onclick = function () { L.file = ''; applyKop(); toast('Memakai logo bawaan instansi.'); };
  $('#logoFile').onchange = function () {
    var f = this.files[0]; this.value = ''; if (!f) return;
    if (f.size > 2 * 1048576) { toast('Ukuran logo maksimal 2 MB.', true); return; }
    var fd = new FormData(); fd.append('logo_file', f);
    fetch(C.ajax + '?a=logo', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': C.csrf, 'Accept': 'application/json' }, body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (!j.ok) { toast(j.msg || 'Gagal mengunggah logo.', true); return; } L.file = j.file; if (L.pos === 'tanpa') L.pos = 'kiri'; applyKop(); toast('Logo diunggah dan dipasang di kop surat.'); },
        function () { toast('Koneksi ke server gagal.', true); });
  };
  /* ---- fitur ala Word: huruf, warna, jarak baris, pintasan, klik logo ---- */
  function cmdCSS(cmd, v) { restoreSel(); document.execCommand('styleWithCSS', false, true); document.execCommand(cmd, false, v); document.execCommand('styleWithCSS', false, false); S.tplEdited = true; refresh(); }
  $('#ff').onchange = function () { if (this.value) cmdCSS('fontName', this.value); this.value = ''; };
  $('#fcol').addEventListener('input', function () { $('#fcolBar').style.borderBottomColor = this.value; cmdCSS('foreColor', this.value); });
  $('#hcol').addEventListener('input', function () { $('#hcolBar').style.background = this.value; cmdCSS('hiliteColor', this.value); });
  $('#lh').onchange = function () {
    var v = this.value; this.value = ''; if (!v) return; restoreSel();
    var s = window.getSelection(); if (!s.rangeCount) return; var r = s.getRangeAt(0), n = 0;
    ed.querySelectorAll('p,li,h3,div').forEach(function (b) { if (r.intersectsNode(b) && !b.querySelector('p,li,h3,div,table')) { b.style.lineHeight = v; n++; } });
    if (!n) toast('Letakkan kursor di dalam paragraf lebih dulu.', true); else { S.tplEdited = true; refresh(); }
  };
  document.addEventListener('keydown', function (e) {
    if (!(e.ctrlKey || e.metaKey) || e.shiftKey || e.altKey) return;
    var k = e.key.toLowerCase();
    if (k === 's') { e.preventDefault(); $('#bSave').click(); } else if (k === 'p') { e.preventDefault(); doPrint(); }
  });
  $('#kop').addEventListener('click', function (e) {
    if (!e.target.closest('img')) return;
    var c = $('#logoCard'); c.scrollIntoView({ behavior: 'smooth', block: 'center' }); c.classList.remove('flash'); void c.offsetWidth; c.classList.add('flash');
  });
  window.addEventListener('resize', updateStats);
  var drop = $('#drop'), xl = $('#xl');
  drop.onclick = function () { xl.click(); }; drop.onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); xl.click(); } };
  xl.onchange = function () { loadFile(xl.files[0]); xl.value = ''; };
  ['dragover', 'dragenter'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { loadFile(e.dataTransfer.files[0]); });
  window.addEventListener('beforeunload', function (e) { var u = false; Object.keys(S.saved).forEach(function (k) { if (S.saved[k].sig !== sigOf(+k)) u = true; }); if (u) { e.preventDefault(); e.returnValue = ''; } });
  init();
})();
