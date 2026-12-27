/* Gerak admin: shared element, morph, stagger, layout animation, spring. */
(function () {
  'use strict';
  var root = document.documentElement;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  /* ---- Spring: simulasi pegas (kekakuan, redaman) menjadi kurva linear() ---- */
  function pegas(k, c) {
    var x = 0, v = 0, t = 0, dt = 1 / 240, titik = [0], i = 0;
    while (t < 2 && (Math.abs(1 - x) > 0.001 || Math.abs(v) > 0.01)) {
      v += (k * (1 - x) - c * v) * dt; x += v * dt; t += dt;
      if (++i % 5 === 0) titik.push(+x.toFixed(4));
    }
    titik.push(1);
    return { easing: 'linear(' + titik.join(',') + ')', duration: Math.round(t * 1000) };
  }
  var S = pegas(230, 22);
  var bisa = window.CSS && CSS.supports('animation-timing-function', 'linear(0,1)');
  if (!bisa) S = { easing: 'cubic-bezier(.34,1.3,.64,1)', duration: 600 };
  root.style.setProperty('--sp', S.easing);

  /* ---- Shared element: kartu yang diklik menjadi kepala halaman berikutnya ---- */
  var KARTU = '.task-card,.unit-admin-card,.manage-link,.db-card,.health-banner';
  try { if (sessionStorage.getItem('gk-kartu')) { sessionStorage.removeItem('gk-kartu'); root.classList.add('vt-masuk'); } } catch (e) {}
  var asal = null;
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.origin !== location.origin || a.getAttribute('href').charAt(0) === '#') return;
    var k = a.closest(KARTU);
    if (!k) return;
    root.classList.remove('vt-masuk');
    if (asal) asal.style.viewTransitionName = '';
    asal = k; k.style.viewTransitionName = 'kartu';
    try { sessionStorage.setItem('gk-kartu', '1'); } catch (x) {}
  });

  /* ---- Morph: tombol kirim berubah menjadi lingkaran memuat ---- */
  function pulih() {
    [].forEach.call(document.querySelectorAll('button.morph'), function (b) { b.classList.remove('morph'); b.style.width = b.dataset.w || ''; });
  }
  addEventListener('submit', function (e) {
    var f = e.target, b = e.submitter;
    if (!b || b.tagName !== 'BUTTON' || f.method !== 'post' || f.target === '_blank') return;
    setTimeout(function () {
      if (e.defaultPrevented) return; /* dibatalkan, misalnya lewat konfirmasi hapus */
      var r = b.getBoundingClientRect();
      b.dataset.w = b.style.width; b.style.width = r.width + 'px'; b.offsetWidth;
      b.classList.add('morph'); b.style.width = Math.max(r.height, 36) + 'px';
      setTimeout(pulih, 8000); /* jaga-jaga untuk unduhan berkas */
    }, 0);
  });
  addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    pulih(); if (asal) asal.style.viewTransitionName = '';
  });

  document.addEventListener('DOMContentLoaded', function () {
    var utama = document.querySelector('.admin-main');
    if (!utama || !utama.animate) return;
    var ISI = '.task-card,.manage-link,.unit-admin-card,.health-item,.adm-list>*,.ag-mini li,table tbody tr';

    /* ---- Stagger: isi daftar muncul bergantian ---- */
    var urut = 0, jeda;
    function muncul(el) {
      el.animate([{ opacity: 0, translate: '0 18px', scale: '.97' }, { opacity: 1, translate: '0 0', scale: '1' }],
        { duration: S.duration, delay: Math.min(urut++, 10) * 55, easing: S.easing, fill: 'backwards' });
      clearTimeout(jeda); jeda = setTimeout(function () { urut = 0; }, 60);
    }
    var lihat = new IntersectionObserver(function (es) {
      es.forEach(function (x) { if (x.isIntersecting) { lihat.unobserve(x.target); muncul(x.target); x.target.gkTunggu = false; } });
    });
    [].forEach.call(utama.querySelectorAll(ISI), function (el) {
      if (el.getBoundingClientRect().top < innerHeight) muncul(el); else lihat.observe(el);
    });

    /* ---- Layout animation (FLIP): item bergeser ke posisi baru, tidak meloncat ---- */
    var BLOK = ISI + ',.db-card,.section-heading,.task-grid,.shared-management';
    var lama = new Map();
    function posisi(el) {
      if (!el.getClientRects().length) return null;
      var x = 0, y = 0, n = el;
      while (n) { x += n.offsetLeft || 0; y += n.offsetTop || 0; n = n.offsetParent; }
      return { x: x, y: y };
    }
    function ukur(gerakkan) {
      var baru = new Map(), geser = new Map();
      [].forEach.call(utama.querySelectorAll(BLOK), function (el) {
        var p = posisi(el); baru.set(el, p);
        if (!gerakkan || !p) return;
        var q = lama.get(el);
        if (!q) { muncul(el); return; }
        /* kurangi geseran induk agar tidak bergerak dua kali */
        var i = el.parentElement, dx = q.x - p.x, dy = q.y - p.y;
        while (i && i !== utama) { var g = geser.get(i); if (g) { dx -= g.x; dy -= g.y; break; } i = i.parentElement; }
        geser.set(el, { x: q.x - p.x, y: q.y - p.y });
        if (Math.abs(dx) > 1 || Math.abs(dy) > 1) el.animate([{ translate: dx + 'px ' + dy + 'px' }, { translate: '0 0' }], { duration: S.duration, easing: S.easing });
      });
      lama = baru;
    }
    ukur(false);
    new MutationObserver(function () { ukur(true); }).observe(utama, { subtree: true, childList: true, attributes: true, attributeFilter: ['hidden', 'class', 'style', 'open'] });
    new ResizeObserver(function () { ukur(false); }).observe(utama);
  });
})();
