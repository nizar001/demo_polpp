(function () {
  'use strict';
  var G = window.gsap, ST = window.ScrollTrigger, M = window.Motion, L = window.Lenis;
  var root = document.documentElement;
  var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!G || !ST || calm) return; // tanpa gerak: halaman tetap utuh
  G.registerPlugin(ST);
  var coarse = matchMedia('(pointer: coarse)').matches;
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

  /* 1. Lenis: gulir halus, disambung ke ticker GSAP agar ScrollTrigger tetap sinkron */
  if (L && !coarse) {
    var lenis = new L({
      duration: 1.1, smoothWheel: true, anchors: true,
      easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
      prevent: function (n) { return !!(n.closest && n.closest('dialog,[role="dialog"],[data-lenis-prevent],.a11y-panel')); }
    });
    window.lenis = lenis; // chrome.js memakai ini untuk mode kurangi gerak
    lenis.on('scroll', ST.update);
    G.ticker.add(function (t) { lenis.raf(t * 1000); });
    G.ticker.lagSmoothing(0);
    root.classList.add('lenis');
  }

  /* 2. Parallax: nilai --py digeser mengikuti gulir (scrub). Total pergeseran dalam px. */
  function par(el, from, to, trigger, start, end) {
    if (!el || el.hasAttribute('data-par')) return;
    el.setAttribute('data-par', '');
    G.fromTo(el, { '--py': from + 'px' }, {
      '--py': to + 'px', ease: 'none',
      scrollTrigger: { trigger: trigger || el, start: start || 'top bottom', end: end || 'bottom top', scrub: 0.6, invalidateOnRefresh: true }
    });
  }
  var hero = document.querySelector('.hero3');
  if (hero) { // beranda: latar paling lambat, teks naik lebih cepat, bola video di antaranya
    par(hero.querySelector('.hb'), 0, 220, hero, 'top top', 'bottom top');
    par(hero.querySelector('.hero-foto'), 0, -90, hero, 'top top', 'bottom top');
    par(hero.querySelector('.orb'), 0, -40, hero, 'top top', 'bottom top');
  }
  $$('.phero').forEach(function (h) { par(h.querySelector('h1'), 0, 50, h, 'top top', 'bottom top'); });
  $$('.sh2').forEach(function (h) { par(h, 24, -24); });
  $$('.u2-h img').forEach(function (i) { par(i, 22, -22, i.closest('.u2') || i); });
  $$('[data-parallax]').forEach(function (el) { var v = parseFloat(el.getAttribute('data-parallax')) || 60; par(el, v / 2, -v / 2); });

  /* 3. Motion: bilah progres gulir, kartu miring mengikuti kursor, tekan tombol, muncul berurutan */
  if (M) {
    var bar = document.createElement('div');
    bar.className = 'mt-progress'; bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    try { M.scroll(M.animate(bar, { transform: ['scaleX(0)', 'scaleX(1)'] }, { ease: 'linear' })); } catch (e) {}

    if (!coarse) $$('[data-motion-card]').forEach(function (c) {
      c.addEventListener('pointermove', function (e) {
        var r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - 0.5, py = (e.clientY - r.top) / r.height - 0.5;
        M.animate(c, { '--rx': (-py * 5) + 'deg', '--ry': (px * 6) + 'deg' }, { duration: 0.25, ease: 'easeOut' });
      });
      c.addEventListener('pointerenter', function () { M.animate(c, { '--ty': '-6px' }, { type: 'spring', stiffness: 220, damping: 18 }); });
      c.addEventListener('pointerleave', function () {
        M.animate(c, { '--rx': '0deg', '--ry': '0deg', '--ty': '0px' }, { type: 'spring', stiffness: 160, damping: 15 });
      });
    });

    $$('.mulai, .hero-secondary, .btn, .go').forEach(function (b) { b.classList.add('mt-press'); });
    try {
      M.press('.mt-press', function (el) {
        M.animate(el, { '--ps': 0.96 }, { duration: 0.12 });
        return function () { M.animate(el, { '--ps': 1 }, { type: 'spring', stiffness: 420, damping: 17 }); };
      });
    } catch (e) {}

    $$('[data-stagger]').forEach(function (grid) {
      var kids = [].slice.call(grid.children).filter(function (k) { return !k.hasAttribute('data-r'); });
      if (!kids.length) return;
      kids.forEach(function (k) { k.style.opacity = '0'; });
      M.inView(grid, function () {
        M.animate(kids, { opacity: [0, 1], translate: ['0 28px', '0 0'] }, { delay: M.stagger(0.09), duration: 0.8, ease: [0.22, 1, 0.36, 1] });
      }, { margin: '0px 0px -12% 0px' });
    });
  }

  addEventListener('load', function () { ST.refresh(); });
})();
