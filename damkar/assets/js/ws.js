/* Utilitas ruang kerja: pas-lebar kertas pratinjau, format tanggal Indonesia */
(function () {
  var BLN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  window.wsTglIndo = function (iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso || ''); if (!m) return '';
    return parseInt(m[3], 10) + ' ' + BLN[parseInt(m[2], 10) - 1] + ' ' + m[1];
  };
  /** Menyesuaikan lebar kertas A4 (210 mm) dengan kolom pratinjau. mode: 'fit' atau angka zoom */
  window.wsFit = function (stage, paper, mode) {
    paper.style.zoom = 1;
    var natural = paper.offsetWidth || 794, avail = stage.clientWidth - 40;
    var z = mode === 'fit' ? Math.min(1, Math.max(0.35, avail / natural)) : (parseFloat(mode) || 1);
    paper.style.zoom = z; return z;
  };
  window.wsEsc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
})();
