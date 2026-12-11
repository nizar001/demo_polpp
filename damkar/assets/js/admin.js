/* Damkar Majalengka - script admin */
(function () {
  document.addEventListener('click', function (e) { document.querySelectorAll('details.more[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.querySelectorAll('details.more[open]').forEach(function (d) { d.removeAttribute('open'); }); });
  var b = document.getElementById('burger'), s = document.getElementById('side');
  if (b && s) b.addEventListener('click', function () { s.classList.toggle('open'); });
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); e.stopPropagation(); }
    var p = e.target.closest('[data-print]');
    if (p) { e.preventDefault(); window.print(); }
  }, true);
  window.toast = function (msg, err) {
    var t = document.getElementById('toast'); if (!t) return;
    t.textContent = msg; t.className = 'toast show' + (err ? ' err' : '');
    clearTimeout(window._tt); window._tt = setTimeout(function () { t.className = 'toast'; }, 3600);
  };
  // submit otomatis untuk filter
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });
})();

/* ---- helper WhatsApp ---- */
window.normalisasiWA = function (no) {
  var n = String(no || '').replace(/\D+/g, '');
  if (!n) return '';
  if (n.indexOf('62') === 0) return n;
  if (n.charAt(0) === '0') return '62' + n.slice(1);
  if (n.charAt(0) === '8') return '62' + n;
  return n;
};
window.bukaWA = function (no, teks) {
  var n = window.normalisasiWA(no);
  if (n.length < 9) { window.toast && window.toast('Nomor WhatsApp tidak valid.', true); return false; }
  window.open('https://wa.me/' + n + '?text=' + encodeURIComponent(teks || ''), '_blank', 'noopener');
  return true;
};
