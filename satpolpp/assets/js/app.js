/* SI-PRAJA · perilaku umum panel admin */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var root = document.documentElement;

  /* Tema terang/gelap */
  var tb = $('#theme-btn');
  if (tb) tb.addEventListener('click', function () {
    var t = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', t);
    try { localStorage.setItem('theme', t); } catch (e) {}
  });

  /* Sidebar mobile */
  var sb = $('#sidebar'), ov = $('#overlay');
  function openSide(o) { if (!sb) return; sb.classList.toggle('open', o); ov.classList.toggle('show', o); }
  var mb = $('#menu-btn'); if (mb) mb.addEventListener('click', function () { openSide(true); });
  if (ov) ov.addEventListener('click', function () { openSide(false); });

  /* Toast */
  $$('.toast').forEach(function (t) {
    var b = $('button', t); if (b) b.addEventListener('click', function () { t.remove(); });
    setTimeout(function () { t.style.transition = '.4s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 400); }, 6500);
  });
  window.toast = function (msg, type) {
    var w = $('.toasts');
    if (!w) { w = document.createElement('div'); w.className = 'toasts'; document.body.appendChild(w); }
    var d = document.createElement('div'); d.className = 't-' + (type || 'success') + ' toast t-' + (type || 'success');
    d.innerHTML = '<span></span><button type="button">&times;</button>'; $('span', d).textContent = msg;
    $('button', d).onclick = function () { d.remove(); }; w.appendChild(d); setTimeout(function () { d.remove(); }, 5000);
  };

  /* Pintasan: tekan "/" untuk mencari */
  document.addEventListener('keydown', function (e) {
    var a = document.activeElement;
    if (e.key === '/' && a && !/INPUT|TEXTAREA|SELECT/.test(a.tagName) && !a.isContentEditable) {
      var g = $('#gsearch'); if (g) { e.preventDefault(); g.focus(); }
    }
  });

  /* Dialog konfirmasi */
  var cm = $('#confirm-modal');
  function confirmBox(text, title, yes) {
    return new Promise(function (res) {
      if (!cm || !cm.showModal) return res(window.confirm(text));
      $('#confirm-text').textContent = text;
      $('#confirm-title').textContent = title || 'Konfirmasi';
      $('#confirm-yes').textContent = yes || 'Ya, lanjutkan';
      cm.returnValue = '';
      cm.addEventListener('close', function () { res(cm.returnValue === 'yes'); }, { once: true });
      cm.showModal();
    });
  }
  window.confirmBox = confirmBox;
  document.addEventListener('submit', function (e) {
    var f = e.target, sub = e.submitter;
    var m = (sub && sub.dataset.confirm) || f.dataset.confirm;
    if (!m || f.dataset.ok === '1') { f.dataset.ok = ''; return; }
    e.preventDefault();
    confirmBox(m, f.dataset.ctitle, (sub && sub.dataset.cyes) || f.dataset.cyes).then(function (ok) {
      if (ok) { f.dataset.ok = '1'; f.requestSubmit ? f.requestSubmit(sub || undefined) : f.submit(); }
    });
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-confirm]');
    if (!a) return;
    e.preventDefault();
    confirmBox(a.dataset.confirm, a.dataset.ctitle, a.dataset.cyes).then(function (ok) { if (ok) location.href = a.href; });
  });

  /* Buka dialog: <button data-open="id"> */
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) { var d = document.getElementById(o.dataset.open); if (d && d.showModal) { e.preventDefault(); d.showModal(); } }
    var p = e.target.closest('[data-print]'); if (p) { e.preventDefault(); window.print(); }
    var c = e.target.closest('[data-copy]');
    if (c) {
      e.preventDefault();
      var txt = c.dataset.copy;
      (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).catch(function () {
        var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
      }).then(function () { window.toast('Tautan disalin ke papan klip.'); }, function () { window.toast('Tautan disalin.'); });
    }
  });
  $$('[data-auto]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });

  /* Kotak unggah berkas */
  $$('label.drop').forEach(function (d) {
    var inp = $('input[type=file]', d), fn = $('.fn', d);
    if (!inp) return;
    inp.addEventListener('change', function () { if (fn) fn.textContent = inp.files.length ? inp.files[0].name : ''; });
    ['dragenter', 'dragover'].forEach(function (ev) { d.addEventListener(ev, function (e) { e.preventDefault(); d.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { d.addEventListener(ev, function (e) { e.preventDefault(); d.classList.remove('over'); }); });
    d.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { inp.files = e.dataTransfer.files; inp.dispatchEvent(new Event('change')); } });
  });

  /* WhatsApp */
  function waNum(n) {
    n = (n || '').replace(/\D+/g, '');
    if (!n) return '';
    if (n.indexOf('0') === 0) return '62' + n.slice(1);
    if (n.charAt(0) === '8') return '62' + n;
    return n;
  }
  window.waNum = waNum;
  var wm = $('#wa-modal');
  window.waShare = function (o) {
    if (!wm) return;
    $('#wa-num').value = o.num || '';
    $('#wa-msg').value = o.msg || '';
    var h = $('#wa-hint'), host = location.hostname;
    var local = /^(localhost|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/.test(host) || host.indexOf('.') === -1;
    h.textContent = o.hint || (local ? 'Catatan: website ini masih diakses dari jaringan lokal, jadi tautan di pesan baru bisa dibuka penerima jika mereka satu jaringan. Alternatif: cetak surat ke PDF lalu kirim berkasnya lewat WhatsApp.' : '');
    wm.showModal();
    wm._cb = o.before || null;
  };
  var go = $('#wa-go');
  if (go) go.addEventListener('click', function () {
    var n = waNum($('#wa-num').value);
    if (!n) { $('#wa-num').focus(); window.toast('Isi nomor WhatsApp tujuan dulu.', 'error'); return; }
    var open = function (extra) {
      var msg = $('#wa-msg').value + (extra ? '\n' + extra : '');
      window.open('https://wa.me/' + n + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
      wm.close();
    };
    if (wm._cb) { Promise.resolve(wm._cb(n)).then(function (r) { if (r !== false) open(); }); } else open();
  });
  document.addEventListener('click', function (e) {
    var w = e.target.closest('[data-wa]');
    if (!w) return;
    e.preventDefault();
    waShare({ num: w.dataset.num || '', msg: w.dataset.msg || '' });
  });
})();
