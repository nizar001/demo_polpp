(function () {
  'use strict';
  var coin = document.getElementById('coin'), scene = document.getElementById('coinScene');
  if (!coin || !scene) return;
  var front = coin.querySelector('.coin-front'), src = front.getAttribute('src');
  var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var N = 30, T = 22; // jumlah lapisan dan tebal koin (px)

  /* Lapisan sisi koin: salinan gambar yang digelapkan, ditumpuk pada sumbu Z */
  function lapis(cls, z, rot) {
    var i = new Image(); i.src = src; i.alt = ''; i.setAttribute('aria-hidden', 'true'); i.className = cls; i.draggable = false;
    i.style.transform = 'translateZ(' + z + 'px)' + (rot ? ' rotateY(180deg)' : '');
    return i;
  }
  for (var k = 1; k < N; k++) coin.insertBefore(lapis('coin-edge', -T / 2 + (T * k) / N, false), front);
  coin.insertBefore(lapis('coin-back', -T / 2, true), coin.firstChild);
  front.style.transform = 'translateZ(' + (T / 2) + 'px)';
  front.classList.add('coin-front');

  var G = window.gsap;
  if (calm || !G) return;
  var rx = 0, ry = 0, spin = { a: 0 };
  // putar pelan bolak-balik, melayang naik-turun
  G.to(spin, { a: 1, duration: 7, ease: 'sine.inOut', repeat: -1, yoyo: true, onUpdate: apply });
  G.to(scene, { y: -12, duration: 3.2, ease: 'sine.inOut', repeat: -1, yoyo: true });
  function apply() { G.set(coin, { rotationY: (spin.a - 0.5) * 56 + ry, rotationX: rx }); }
  addEventListener('pointermove', function (e) {
    var r = scene.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    var nx = Math.max(-1, Math.min(1, (e.clientX - cx) / innerWidth * 2)), ny = Math.max(-1, Math.min(1, (e.clientY - cy) / innerHeight * 2));
    G.to(window.__coinTilt = window.__coinTilt || { x: 0, y: 0 }, { x: -ny * 14, y: nx * 22, duration: 0.7, ease: 'power3.out', onUpdate: function () { rx = window.__coinTilt.x; ry = window.__coinTilt.y; apply(); } });
  }, { passive: true });
  scene.addEventListener('click', function () { // klik: putar penuh sekali
    var o = { v: 0 }; G.to(o, { v: 360, duration: 1.1, ease: 'power3.inOut', onUpdate: function () { G.set(coin, { rotationY: o.v + (spin.a - 0.5) * 56 + ry }); } });
  });
})();
