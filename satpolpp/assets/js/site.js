(function () {
  'use strict';
  var hdr = document.getElementById('top');
  function onScroll() { if (hdr) hdr.classList.toggle('scrolled', window.scrollY > 8); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  var nt = document.getElementById('nav-toggle');
  document.querySelectorAll('.links a').forEach(function (a) { a.addEventListener('click', function () { if (nt) nt.checked = false; }); });

  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: .12 });
    items.forEach(function (i) { io.observe(i); });
  } else items.forEach(function (i) { i.classList.add('in'); });

  document.querySelectorAll('[data-count]').forEach(function (el) {
    var to = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null;
    function step(ts) {
      if (!t0) t0 = ts;
      var p = Math.min(1, (ts - t0) / 1100);
      el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID');
      if (p < 1) requestAnimationFrame(step);
    }
    if ('IntersectionObserver' in window) {
      var o = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { requestAnimationFrame(step); o.disconnect(); } });
      o.observe(el);
    } else el.textContent = to.toLocaleString('id-ID');
  });

  var cp = document.querySelector('[data-copy]');
  if (cp) cp.addEventListener('click', function () {
    var t = cp.getAttribute('data-copy');
    if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () { cp.textContent = 'Tersalin ✓'; });
  });
  var cap = document.getElementById('capform');
  if (cap) cap.addEventListener('submit', function () { var b = cap.querySelector('button[type=submit]'); if (b) { b.disabled = true; b.textContent = 'Mengirim…'; } });
})();
