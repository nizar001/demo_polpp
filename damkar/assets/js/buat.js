/* =====================================================================
   Buat surat - Damkar Majalengka
   Formulir di kiri, pratinjau kertas A4 langsung di kanan.
   Isi surat diedit seperti Word; kolom {{nama}} dapat diisi dari Excel (satu baris = satu surat).
   Simpan (draf / tercatat), cetak langsung, unduh Word, bagikan WhatsApp.
   ===================================================================== */
(function () {
  'use strict';
  var C = window.SURAT;
  var $ = function (s) { return document.querySelector(s); };
  var ed = $('#editor'), letter = $('#letter');
  var S = { records: [], cur: 0, scope: 'one', saved: {}, urut0: 1, tplEdited: false, legacy: false, defPerihal: '' };
  var L = { pos: 'kiri', size: 76, file: '', x: 0, y: 0 };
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
  function optText(id) { var e = document.getElementById(id); return e && e.selectedIndex >= 0 ? e.options[e.selectedIndex].text : ''; }

  /* ---------------- kop surat & logo ---------------- */
  function logoSrc(abs) { return L.file ? (abs ? C.uploadAbs : C.uploadBase) + L.file : (abs ? C.logoAbs : C.logoUrl); }
  function buildKop(abs) {
    var s = L.size, w = s + 8, row, tdI, tdS;
    var geser = abs ? '' : ';position:relative;left:' + L.x + 'px;top:' + L.y + 'px;touch-action:none';
    var img = '<img src="' + esc(logoSrc(abs)) + '" alt="Logo" width="' + s + '" height="' + s + '" style="width:' + s + 'px;height:' + s + 'px;object-fit:contain' + geser + '">';
    if (abs && (L.x > 0 || L.y > 0)) img = '<div style="margin-left:' + Math.max(0, L.x) + 'px;margin-top:' + Math.max(0, L.y) + 'px">' + img + '</div>';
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
    $('#logoX').value = L.x; $('#logoXOut').textContent = L.x; $('#logoY').value = L.y; $('#logoYOut').textContent = L.y;
    $('#logoX').disabled = $('#logoY').disabled = L.pos === 'tanpa';
    var ki = document.querySelector('#kop img'); if (ki) { ki.title = 'Seret untuk memindahkan logo'; ki.draggable = false; }
  }
  function applyKop() { syncLogoUI(); refresh(); }
  function kopAbs() { return buildKop(true); }

  /* ---------------- nomor surat ---------------- */
  function fmtNomor(urut) {
    var t = val('tgl') || C.today, p = t.split('-');
    var kode = C.klas[val('klas')] || '000';
    return C.fmt.replace('{urut}', pad(urut, 3)).replace('{kode}', kode).replace('{unit}', C.unit).replace('{romawi}', ROM[parseInt(p[1], 10)]).replace('{bulan}', p[1]).replace('{tahun}', p[0]);
  }
  function manualNomor() { return (C.existing || S.saved[0] || S.records.length > 1) ? '' : val('f_nomor').trim(); }
  function nomorFor(i) { return S.saved[i] ? S.saved[i].nomor : (i === 0 && manualNomor() ? manualNomor() : fmtNomor(S.urut0 + i)); }
  function lockNomor(n) { var f = $('#f_nomor'); f.value = n; f.readOnly = true; f.title = 'Nomor surat sudah ditetapkan'; }
  function fetchUrut() {
    if (C.existing) { lockNomor(C.existing.no_surat); return; }
    fetch(C.ajax + '?a=nomor&tgl=' + encodeURIComponent(val('tgl')) + '&klas=' + encodeURIComponent(val('klas')), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (j) { if (j.ok) { S.urut0 = j.urut; refresh(); } }).catch(function () { refresh(); });
  }

  /* ---------------- data & merge ---------------- */
  function fixed() {
    return { tanggal: tglIndo(val('tgl')), kota: C.kota, sifat: C.sifat[val('sifat')] || '', lampiran: val('lampiran') || '-', perihal: val('perihal'),
      penandatangan: val('ttdNama'), jabatan_ttd: val('ttdJab'), pangkat_ttd: val('ttdPangkat'), nip_ttd: val('ttdNip') };
  }
  function manual() { var o = {}; MANUAL.forEach(function (k) { o[k] = val('m_' + k); }); return o; }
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
  function renderPlain(src, data) { return src.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (m, k) { return data[k] == null ? '' : String(data[k]); }); }
  function missing(i) {
    var d = dataFor(i), out = [], seen = {}, src = source();
    src.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (m, k) { if (!seen[k] && (d[k] == null || String(d[k]).trim() === '')) { seen[k] = 1; out.push(k); } return m; });
    return out;
  }
  function wrapTokens(html) { return html.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, '<span class="tok" contenteditable="false">{{$1}}</span>'); }
  function waOf(i) { var r = record(i); return r.no_wa || ''; }
  function tujuanLines(i) {
    var raw = val('tujuan').trim(), r = record(i), d = dataFor(i);
    if (raw) return renderPlain(raw, d).split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean);
    if (S.records.length && (r.nama || r.instansi)) return [r.nama, ((r.jabatan || '') + ' ' + (r.instansi || '')).trim()].filter(function (x) { return x && String(x).trim(); });
    return [];
  }
  function tujuanStr(i) { return tujuanLines(i).join(', ') || 'Penerima'; }

  /* ---------------- susunan surat ---------------- */
  function bodyHTML(i, keepNomor, mark) { return render(source(), dataFor(i, keepNomor), !!mark); }
  function letterHTML(i, keepNomor, pv) {
    var body = bodyHTML(i, keepNomor, pv);
    if (S.legacy) return body;
    var d = dataFor(i, keepNomor), lines = tujuanLines(i);
    var nomor = d.nomor === '[[NOMOR]]' ? d.nomor : esc(d.nomor);
    var tr = function (a, b, bold, span) { return '<tr><td style="width:78px;vertical-align:top">' + a + '</td><td style="width:12px;vertical-align:top">:</td><td' + (span ? ' colspan="2"' : '') + '>' + (bold ? '<b>' + b + '</b>' : b) + '</td></tr>'; };
    var perihal = d.perihal ? esc(d.perihal) : (pv ? '<span class="ph" style="color:#9a9486">Perihal surat</span>' : '');
    var head = '<table style="width:100%;border-collapse:collapse;margin-bottom:12px"><tbody>' + tr('Nomor', nomor, false, true) +
      (val('sifat') && val('sifat') !== 'biasa' ? tr('Sifat', esc(d.sifat), false, true) : '') + tr('Lampiran', esc(d.lampiran), false, true) + tr('Perihal', perihal, true, true) + '</tbody></table>';
    var tgl = '<p style="margin:0 0 12px">' + esc(C.kota) + ', ' + esc(d.tanggal) + '</p>';
    var tuj = lines.length ? '<b>' + lines.map(esc).join('<br>') + '</b>' : (pv ? '<b style="color:#9a9486;font-weight:600">Tujuan surat</b>' : '');
    var kepada = '<p style="margin:0 0 12px">Kepada Yth.<br>' + tuj + '<br>di ' + (d.alamat && String(d.alamat).trim() ? esc(d.alamat) : 'tempat') + '</p>';
    var empty = !body.replace(/<[^>]*>|&nbsp;|\s/g, '');
    var isi = empty && pv ? '<p style="color:#9a9486">Isi surat muncul di sini, per paragraf.</p>' : body;
    var sig = '';
    if (d.penandatangan || d.jabatan_ttd) {
      sig = '<table style="width:100%;border-collapse:collapse;margin-top:18px"><tbody><tr><td style="width:50%"></td><td style="text-align:center;vertical-align:top">' + esc(d.jabatan_ttd) + '<br><br><br><br>' +
        (d.penandatangan ? '<u>' + esc(d.penandatangan) + '</u>' : '') + (d.pangkat_ttd ? '<br>' + esc(d.pangkat_ttd) : '') + (d.nip_ttd ? '<br>NIP. ' + esc(d.nip_ttd) : '') + '</td></tr></tbody></table>';
    }
    return head + tgl + kepada + isi + sig;
  }

  /* ---------------- tampilan ---------------- */
  var statusLabel = { draft: 'Draft', final: 'Tercatat' };
  function refresh() {
    letter.innerHTML = letterHTML(S.cur, false, true);
    var klasNama = C.klasNama[val('klas')] || 'Umum';
    $('#pvNote').textContent = 'Agenda otomatis saat disimpan · ' + klasNama + ' · ' + (statusLabel[val('statusSel')] || 'Draft');
    var n = S.records.length;
    $('#recNav').style.display = n ? 'flex' : 'none'; $('#scopeSeg').style.display = n > 1 ? 'inline-flex' : 'none';
    if (n) { var r = S.records[S.cur]; $('#recLabel').textContent = 'Surat ' + (S.cur + 1) + ' dari ' + n + (r.nama ? ' - ' + r.nama : ''); }
    var multi = S.scope === 'all' && n > 1;
    $('#bTeruskan').textContent = multi ? 'Simpan semua (' + n + ') dan teruskan' : 'Simpan dan teruskan';
    var sv = S.saved[S.cur];
    $('#status').textContent = sv ? 'Tersimpan: ' + sv.nomor + ' (' + (statusLabel[sv.status] || '') + ')' + (sv.sig === sigOf(S.cur) ? '' : ' · ada perubahan belum disimpan') : 'Belum disimpan';
    document.querySelectorAll('#recList div').forEach(function (d, k) { d.classList.toggle('cur', k === S.cur); });
    $('#legacyNote').style.display = S.legacy ? 'block' : 'none';
    updateStats();
  }
  function updateStats() {
    var paper = $('#pvPaper'), z = window.wsFit($('#pvStage'), paper, $('#pvZoom').value);
    var t = (letter.innerText || '').replace(/\u00a0/g, ' ').trim(), words = t ? t.split(/\s+/).length : 0;
    var mm = 96 / 25.4, h = paper.getBoundingClientRect().height / z / mm, pages = Math.max(1, Math.ceil((h - 36) / 261));
    $('#stInfo').textContent = pages + ' halaman · ' + words + ' kata';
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

  /* ---------------- contoh naskah ---------------- */
  function loadTemplate(id) {
    var t = C.tpl[id]; if (!t) return;
    ed.innerHTML = wrapTokens(t.isi); S.tplEdited = false; S.legacy = false;
    if (!val('perihal') || val('perihal') === S.defPerihal) { setVal('perihal', t.perihal || ''); S.defPerihal = t.perihal || ''; }
    var jn = $('#jenis'); Array.prototype.forEach.call(jn.options, function (o) { if (o.value === t.kategori) jn.value = t.kategori; });
    if (!val('lampiran')) setVal('lampiran', '-');
    document.querySelectorAll('#naskah button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-id') === String(id)); });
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
  function sigOf(i) { return JSON.stringify([letterHTML(i, true, false), tujuanStr(i), waOf(i), dataFor(i).perihal, val('sifat'), val('jenis'), val('lampiran'), val('klas'), val('tgl'), val('ttdNama'), L.pos, L.size, L.file, L.x, L.y]); }
  function indexes() { return S.scope === 'all' && S.records.length > 1 ? S.records.map(function (_, i) { return i; }) : [S.cur]; }
  function checkMissing(idx) {
    if (S.legacy) return true;
    var msgs = [];
    idx.forEach(function (i) { var m = missing(i); if (m.length) msgs.push((S.records.length ? 'Surat ' + (i + 1) + ': ' : '') + m.join(', ')); });
    if (!msgs.length) return true;
    return window.confirm('Ada kolom yang masih kosong (akan tercetak kosong):\n\n' + msgs.slice(0, 6).join('\n') + (msgs.length > 6 ? '\n...' : '') + '\n\nLanjutkan?');
  }
  function busy(on) { ['bTeruskan', 'bDraf'].forEach(function (id) { $('#' + id).disabled = on; }); }
  function save(idx, status) {
    for (var k = 0; k < idx.length; k++) {
      if (!dataFor(idx[k]).perihal) { toast('Perihal wajib diisi.', true); $('#perihal').focus(); return Promise.reject(); }
      if (!S.legacy && !tujuanLines(idx[k]).length) { toast('Tujuan surat wajib diisi.', true); $('#tujuan').focus(); return Promise.reject(); }
    }
    var items = idx.map(function (i) { return { id: S.saved[i] ? S.saved[i].id : 0, isi: letterHTML(i, true, false), body: bodyHTML(i, true, false), tujuan: tujuanStr(i), tujuan_full: tujuanLines(i).join('\n'), no_wa: waOf(i), perihal: dataFor(i).perihal }; });
    var meta = { tgl: val('tgl'), klas: val('klas'), sifat: val('sifat'), jenis: val('jenis'), lampiran: val('lampiran'), ttd: val('ttdNama'), ttd_jab: val('ttdJab'), ttd_pangkat: val('ttdPangkat'), ttd_nip: val('ttdNip'),
      perihal: val('perihal'), status: status, nomor: manualNomor(), legacy: S.legacy ? 1 : 0, logo: { pos: L.pos, size: L.size, file: L.file, x: L.x, y: L.y } };
    busy(true);
    return fetch(C.ajax + '?a=save', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf, 'Accept': 'application/json' }, body: JSON.stringify({ meta: meta, items: items }) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        busy(false);
        if (!j.ok) { toast(j.msg || 'Gagal menyimpan.', true); return Promise.reject(); }
        j.items.forEach(function (it, n) { var i = idx[n]; S.saved[i] = { id: it.id, token: it.token, nomor: it.nomor, url: it.url, status: status }; });
        idx.forEach(function (i) { S.saved[i].sig = sigOf(i); });
        setVal('statusSel', status);
        if (idx.length === 1 && idx[0] === 0) lockNomor(S.saved[0].nomor);
        refresh(); toast(idx.length > 1 ? idx.length + ' surat tersimpan (' + statusLabel[status] + ').' : 'Surat tersimpan: ' + j.items[0].nomor + ' (' + statusLabel[status] + ')');
      }, function (e) { busy(false); toast('Koneksi ke server gagal.', true); return Promise.reject(e); });
  }
  /* cetak, Word, dan WhatsApp memerlukan surat berstatus Tercatat */
  function ensureFinal(idx) {
    var need = idx.filter(function (i) { return !S.saved[i] || S.saved[i].sig !== sigOf(i) || S.saved[i].status !== 'final'; });
    return need.length ? save(need, 'final') : Promise.resolve();
  }

  /* ---------------- cetak & Word ---------------- */
  function docs(idx, wordBreak) {
    var sep = wordBreak ? '<br clear="all" style="page-break-before:always;mso-break-type:page-break">' : '';
    return idx.map(function (i, n) {
      var inner = '<div class="surat" style="font-family:\'Times New Roman\',Times,serif;font-size:12pt;line-height:1.5;color:#000">' + kopAbs() + letterHTML(i, false, false) + '</div>';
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
    ensureFinal(idx).then(function () { printHTML(docs(idx, false)); }, function () {});
  }
  function doWord() {
    var idx = indexes(); if (!checkMissing(idx)) return;
    ensureFinal(idx).then(function () {
      var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><title>Surat</title><!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]--><style>@page Section1{size:21.0cm 29.7cm;margin:1.8cm 2.2cm 1.8cm 2.2cm}div.Section1{page:Section1}body{font-family:"Times New Roman",serif;font-size:12pt}p{margin:0 0 8pt;line-height:150%}table{border-collapse:collapse}</style></head><body><div class="Section1">' + docs(idx, true) + '</div></body></html>';
      var nm = (idx.length > 1 ? 'Surat_Gabungan_' + idx.length : 'Surat_' + (S.saved[idx[0]] ? S.saved[idx[0]].nomor.replace(/[^A-Za-z0-9]+/g, '-') : 'baru'));
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff', html], { type: 'application/msword' })); a.download = nm + '.doc';
      document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
      toast('File Word diunduh.');
    }, function () {});
  }

  /* ---------------- WhatsApp ---------------- */
  function waText(i) {
    var d = dataFor(i), sv = S.saved[i];
    return 'Yth. ' + (record(i).nama || tujuanStr(i)) + ',\n\nBersama ini kami kirimkan surat resmi dari ' + C.instansi + ':\nNomor: ' + sv.nomor + '\nPerihal: ' + d.perihal + '\n\nSurat dapat dibuka, dicetak, atau diunduh melalui tautan berikut:\n' + sv.url + '\n\nTerima kasih.\n' + C.singkat;
  }
  function markShared(i, no) {
    fetch(C.ajax + '?a=shared', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf }, body: JSON.stringify({ id: S.saved[i].id, no_wa: no }) });
  }
  function doWa() {
    var idx = indexes(); if (!checkMissing(idx)) return;
    ensureFinal(idx).then(function () {
      var h = '';
      idx.forEach(function (i) {
        h += '<div class="card" style="padding:14px;margin-bottom:10px" data-i="' + i + '"><b>' + esc(S.saved[i].nomor) + '</b><div class="muted small" style="margin-bottom:8px">Kepada: ' + esc(tujuanStr(i)) + '</div>' +
          '<div class="fg"><label>Nomor WhatsApp tujuan</label><input class="in wa-no" inputmode="tel" placeholder="08xxxxxxxxxx" value="' + esc(waOf(i)) + '"></div>' +
          (idx.length === 1 ? '<div class="fg"><label>Pesan</label><textarea class="in wa-msg" style="min-height:170px">' + esc(waText(i)) + '</textarea></div>' : '<input type="hidden" class="wa-msg" value="' + esc(waText(i)) + '">') +
          '<button type="button" class="btn btn-wa wa-go">Kirim ke WhatsApp</button> <span class="small muted wa-ok"></span></div>';
      });
      $('#waBody').innerHTML = h; $('#waModal').classList.add('open');
      var first = $('#waBody .wa-no'); if (first) first.focus();
    }, function () {});
  }

  /* ---------------- editor isi ---------------- */
  var savedRange = null;
  document.addEventListener('selectionchange', function () {
    var s = window.getSelection(); if (s.rangeCount && ed.contains(s.anchorNode)) savedRange = s.getRangeAt(0).cloneRange();
  });
  function restoreSel() { ed.focus(); if (savedRange) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(savedRange); } }
  function touched() { S.tplEdited = true; refresh(); }
  function insertHTML(h) { restoreSel(); document.execCommand('insertHTML', false, h); touched(); }
  function setFontSize(pt) {
    restoreSel(); if (!pt) return;
    document.execCommand('fontSize', false, '7');
    ed.querySelectorAll('font[size="7"]').forEach(function (f) { var s = document.createElement('span'); s.style.fontSize = pt + 'pt'; while (f.firstChild) s.appendChild(f.firstChild); f.replaceWith(s); });
  }
  function cmdCSS(cmd, v) { restoreSel(); document.execCommand('styleWithCSS', false, true); document.execCommand(cmd, false, v); document.execCommand('styleWithCSS', false, false); touched(); }

  /* ---------------- inisialisasi ---------------- */
  function applyTtd(v) {
    var t = C.ttdList[parseInt(v, 10)], manualMode = v === 'x';
    if (t) { setVal('ttdNama', t.nama); setVal('ttdJab', t.jabatan); setVal('ttdPangkat', t.pangkat); setVal('ttdNip', t.nip); }
    ['ttdNama', 'ttdJab', 'ttdPangkat', 'ttdNip'].forEach(function (id) { if (manualMode) $('#' + id).value = ''; });
    $('#ttdBox').open = manualMode;
  }
  function init() {
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    applyTtd('0'); renderChips(); syncLogoUI();
    var ex = C.existing, xd = C.exData;
    if (ex) {
      setVal('tgl', ex.tgl_surat); setVal('sifat', ex.sifat); setVal('klas', ex.klasifikasi_id || ''); setVal('lampiran', ex.lampiran === '-' ? '' : ex.lampiran); setVal('perihal', ex.perihal);
      if (ex.jenis) setVal('jenis', ex.jenis);
      setVal('m_no_wa', ex.no_wa); setVal('statusSel', ex.status === 'draft' ? 'draft' : 'final');
      var idx = -1; C.ttdList.forEach(function (t, k) { if (t.nama === ex.penandatangan) idx = k; });
      if (idx >= 0) { setVal('ttd', idx); applyTtd(String(idx)); } else if (ex.penandatangan) { setVal('ttd', 'x'); setVal('ttdNama', ex.penandatangan); $('#ttdBox').open = true; }
      L.pos = ex.logo_posisi || 'kiri'; L.size = parseInt(ex.logo_ukuran, 10) || 76; L.file = ex.logo_file || ''; L.x = parseInt(ex.logo_x, 10) || 0; L.y = parseInt(ex.logo_y, 10) || 0; syncLogoUI();
      if (xd) {
        setVal('tujuan', xd.tujuan || ex.tujuan); ed.innerHTML = wrapTokens(xd.body || '<p><br></p>');
        if (xd.ttd) { setVal('ttdNama', xd.ttd.nama); setVal('ttdJab', xd.ttd.jab); setVal('ttdPangkat', xd.ttd.pangkat); setVal('ttdNip', xd.ttd.nip); }
      } else { S.legacy = true; setVal('tujuan', ex.tujuan); ed.innerHTML = ex.isi; }
      lockNomor(ex.no_surat); document.querySelectorAll('#naskah button').forEach(function (b) { b.disabled = true; });
      S.saved[0] = { id: ex.id, token: ex.token, nomor: ex.no_surat, url: C.publicBase + '?t=' + ex.token, status: ex.status === 'draft' ? 'draft' : 'final' };
      refresh(); S.saved[0].sig = sigOf(0);
    } else {
      ed.innerHTML = '<p><br></p>'; fetchUrut();
    }
    refresh();
  }

  /* ---------------- event ---------------- */
  $('#sOne').onclick = function () { S.scope = 'one'; $('#sOne').classList.add('on'); $('#sAll').classList.remove('on'); refresh(); };
  $('#sAll').onclick = function () { S.scope = 'all'; $('#sAll').classList.add('on'); $('#sOne').classList.remove('on'); refresh(); };
  $('#pvZoom').onchange = updateStats; window.addEventListener('resize', updateStats);
  $('#rPrev').onclick = function () { S.cur = (S.cur - 1 + S.records.length) % S.records.length; refresh(); };
  $('#rNext').onclick = function () { S.cur = (S.cur + 1) % S.records.length; refresh(); };
  $('#recList').addEventListener('click', function (e) { var d = e.target.closest('[data-i]'); if (d) { S.cur = +d.getAttribute('data-i'); refresh(); } });
  $('#recClear').onclick = function () { S.records = []; S.cur = 0; S.saved = {}; S.scope = 'one'; renderRecList(); renderChips(); refresh(); };
  $('#naskah').addEventListener('click', function (e) {
    var b = e.target.closest('button[data-id]'); if (!b) return;
    if (S.tplEdited && !window.confirm('Mengganti contoh naskah akan menghapus perubahan pada isi surat. Lanjutkan?')) return;
    loadTemplate(b.getAttribute('data-id'));
  });
  $('#ttd').onchange = function () { applyTtd(this.value); refresh(); };
  ['tgl', 'klas'].forEach(function (id) { $('#' + id).addEventListener('change', function () { if (!C.existing) { fetchUrut(); } refresh(); }); });
  document.querySelector('.panel').addEventListener('input', function (e) { if (!e.target.closest('#editor')) refresh(); });
  $('#statusSel').addEventListener('change', refresh);
  ed.addEventListener('input', touched);
  $('#chips').addEventListener('click', function (e) { var b = e.target.closest('button[data-k]'); if (b) insertHTML('<span class="tok" contenteditable="false">{{' + b.getAttribute('data-k') + '}}</span>&nbsp;'); });
  $('#tb').addEventListener('mousedown', function (e) { if (e.target.closest('.tb') && e.target.tagName !== 'INPUT') e.preventDefault(); });
  document.querySelectorAll('#tb [data-cmd]').forEach(function (b) { b.onclick = function () { restoreSel(); document.execCommand(b.getAttribute('data-cmd'), false, null); touched(); }; });
  $('#fs').onchange = function () { setFontSize(this.value); this.value = ''; touched(); };
  $('#ff').onchange = function () { if (this.value) cmdCSS('fontName', this.value); this.value = ''; };
  $('#fcol').addEventListener('input', function () { $('#fcolBar').style.borderBottomColor = this.value; cmdCSS('foreColor', this.value); });
  $('#hcol').addEventListener('input', function () { $('#hcolBar').style.background = this.value; cmdCSS('hiliteColor', this.value); });
  $('#lh').onchange = function () {
    var v = this.value; this.value = ''; if (!v) return; restoreSel();
    var s = window.getSelection(); if (!s.rangeCount) return; var r = s.getRangeAt(0), n = 0;
    ed.querySelectorAll('p,li,h3,div').forEach(function (b) { if (r.intersectsNode(b) && !b.querySelector('p,li,h3,div,table')) { b.style.lineHeight = v; n++; } });
    if (!n) toast('Letakkan kursor di dalam paragraf lebih dulu.', true); else touched();
  };
  $('#tbTable').onclick = function () {
    var r = parseInt(window.prompt('Jumlah baris', '3'), 10), c = parseInt(window.prompt('Jumlah kolom', '3'), 10);
    if (!(r > 0 && c > 0 && r <= 30 && c <= 10)) return;
    var h = '<table style="width:100%;border-collapse:collapse" border="1" cellpadding="4"><tbody>';
    for (var i = 0; i < r; i++) { h += '<tr>'; for (var j = 0; j < c; j++) h += '<td>&nbsp;</td>'; h += '</tr>'; }
    insertHTML(h + '</tbody></table><p><br></p>');
  };
  $('#tbBreak').onclick = function () { insertHTML('<div style="page-break-after:always"></div><p><br></p>'); };
  $('#bDraf').onclick = function () { var idx = indexes(); save(idx, 'draft').then(function () {}, function () {}); };
  $('#bTeruskan').onclick = function () {
    var idx = indexes(); if (!checkMissing(idx)) return;
    save(idx, 'final').then(function () {
      toast('Membuka halaman surat…');
      window.location.href = idx.length === 1 ? C.detailUrl + '?id=' + S.saved[idx[0]].id : C.listUrl;
    }, function () {});
  };
  $('#bPrint').onclick = doPrint; $('#bWord').onclick = doWord; $('#bWa').onclick = doWa;
  $('#bTpl').onclick = function () {
    var nama = window.prompt('Nama contoh naskah baru:'); if (!nama) return;
    fetch(C.ajax + '?a=save_template', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf }, body: JSON.stringify({ nama: nama, isi: source(), perihal: val('perihal') }) })
      .then(function (r) { return r.json(); }).then(function (j) { if (j.ok) { var b = document.createElement('button'); b.type = 'button'; b.setAttribute('data-id', j.id); b.textContent = j.nama; C.tpl[j.id] = { nama: j.nama, kategori: 'Kustom', perihal: val('perihal'), isi: source() }; $('#naskah').appendChild(b); } toast(j.ok ? 'Contoh naskah "' + j.nama + '" tersimpan.' : j.msg, !j.ok); });
  };
  $('#waX').onclick = function () { $('#waModal').classList.remove('open'); };
  $('#waModal').addEventListener('click', function (e) {
    if (e.target.id === 'waModal') { e.target.classList.remove('open'); return; }
    var go = e.target.closest('.wa-go'); if (!go) return;
    var card = go.closest('[data-i]'), i = +card.getAttribute('data-i'), no = card.querySelector('.wa-no').value;
    if (window.bukaWA(no, card.querySelector('.wa-msg').value)) { markShared(i, no); card.querySelector('.wa-ok').textContent = 'WhatsApp dibuka'; }
  });
  $('#logoPos').addEventListener('click', function (e) { var b = e.target.closest('button[data-pos]'); if (b) { L.pos = b.getAttribute('data-pos'); applyKop(); } });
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
  document.addEventListener('keydown', function (e) {
    if (!(e.ctrlKey || e.metaKey) || e.shiftKey || e.altKey) return;
    var k = e.key.toLowerCase();
    if (k === 's') { e.preventDefault(); $('#bDraf').click(); } else if (k === 'p') { e.preventDefault(); doPrint(); }
  });
  /* seret logo langsung di kertas pratinjau */
  var drag = null, dragMoved = false;
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  $('#pvPaper').addEventListener('pointerdown', function (e) {
    var im = e.target.closest('#kop img'); if (!im || L.pos === 'tanpa') return;
    e.preventDefault(); dragMoved = false;
    drag = { sx: e.clientX, sy: e.clientY, x: L.x, y: L.y, z: parseFloat($('#pvPaper').style.zoom) || 1, el: im, id: e.pointerId };
    try { im.setPointerCapture(e.pointerId); } catch (x) {}
    im.style.cursor = 'grabbing';
  });
  $('#pvPaper').addEventListener('pointermove', function (e) {
    if (!drag) return;
    var dx = (e.clientX - drag.sx) / drag.z, dy = (e.clientY - drag.sy) / drag.z;
    if (Math.abs(dx) + Math.abs(dy) > 3) dragMoved = true;
    L.x = clamp(Math.round((drag.x + dx) / 2) * 2, -200, 200); L.y = clamp(Math.round((drag.y + dy) / 2) * 2, -60, 120);
    drag.el.style.left = L.x + 'px'; drag.el.style.top = L.y + 'px';
    $('#logoX').value = L.x; $('#logoXOut').textContent = L.x; $('#logoY').value = L.y; $('#logoYOut').textContent = L.y;
  });
  function endDrag() { if (!drag) return; drag.el.style.cursor = ''; drag = null; if (dragMoved) { syncLogoUI(); refresh(); } }
  $('#pvPaper').addEventListener('pointerup', endDrag); $('#pvPaper').addEventListener('pointercancel', endDrag);
  $('#logoX').addEventListener('input', function () { L.x = parseInt(this.value, 10) || 0; syncLogoUI(); refresh(); });
  $('#logoY').addEventListener('input', function () { L.y = parseInt(this.value, 10) || 0; syncLogoUI(); refresh(); });
  $('#logoHome').onclick = function () { L.x = 0; L.y = 0; applyKop(); toast('Posisi logo disetel ulang.'); };
  $('#pvPaper').addEventListener('click', function (e) {
    if (dragMoved) { dragMoved = false; return; }
    if (!e.target.closest('#kop img')) return;
    var c = $('#logoCard'); c.scrollIntoView({ behavior: 'smooth', block: 'center' }); c.classList.remove('flash'); void c.offsetWidth; c.classList.add('flash');
  });
  var drop = $('#drop'), xl = $('#xl');
  drop.onclick = function () { xl.click(); }; drop.onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); xl.click(); } };
  xl.onchange = function () { loadFile(xl.files[0]); xl.value = ''; };
  ['dragover', 'dragenter'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { loadFile(e.dataTransfer.files[0]); });
  window.addEventListener('beforeunload', function (e) { var u = false; Object.keys(S.saved).forEach(function (k) { if (S.saved[k].sig !== sigOf(+k)) u = true; }); if (u) { e.preventDefault(); e.returnValue = ''; } });
  init();
})();
