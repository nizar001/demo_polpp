/* Unggah sambutan: pratinjau, tarik-lepas, cek ukuran/format, progres. */
(function () {
  'use strict';
  var form = document.getElementById('usForm'); if (!form) return;
  var btn = form.querySelector('.primary-submit'), status = form.querySelector('.us-status');
  var bar = form.querySelector('.us-bar'), fill = form.querySelector('.us-fill');
  var OK = { video: ['video/webm', 'video/mp4'], img: ['image/png'] };
  function mb(n) { return (n / 1048576).toFixed(1).replace('.', ',') + ' MB'; }

  var cards = [].slice.call(form.querySelectorAll('.us-card'));
  var orig = new Map();
  cards.forEach(function (c) {
    var prev = c.querySelector('.us-prev'), input = c.querySelector('input[type=file]'), drop = c.querySelector('.us-drop');
    orig.set(c, prev.innerHTML);
    if (prev.children.length) c.classList.add('has');
    input.addEventListener('change', function () { pick(c, input.files[0]); });
    ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) {
      e.preventDefault(); var f = e.dataTransfer.files[0]; if (!f) return;
      var dt = new DataTransfer(); dt.items.add(f); input.files = dt.files; pick(c, f);
    });
    c.querySelector('.us-undo').addEventListener('click', function () { input.value = ''; reset(c); refresh(); });
  });

  function reset(c) {
    var prev = c.querySelector('.us-prev'), info = c.querySelector('.us-info'), tag = c.querySelector('.us-tag');
    if (c._url) { URL.revokeObjectURL(c._url); c._url = null; }
    prev.innerHTML = orig.get(c); c.classList.toggle('has', !!prev.children.length);
    info.textContent = info.dataset.now || 'Belum ada berkas';
    tag.className = 'us-tag' + (prev.children.length ? '' : ' none'); tag.textContent = prev.children.length ? 'Terpasang' : 'Belum ada';
    c.querySelector('.us-undo').hidden = true; c.querySelector('.us-err').hidden = true;
  }
  function err(c, msg) { var e = c.querySelector('.us-err'); e.textContent = msg; e.hidden = false; c.querySelector('input[type=file]').value = ''; }

  function pick(c, f) {
    reset(c); if (!f) { refresh(); return; }
    var kind = c.dataset.kind, max = +c.dataset.max;
    var type = f.type || (/\.webm$/i.test(f.name) ? 'video/webm' : /\.mp4$/i.test(f.name) ? 'video/mp4' : /\.png$/i.test(f.name) ? 'image/png' : '');
    if (OK[kind].indexOf(type) < 0) { err(c, kind === 'video' ? 'Pilih video WebM atau MP4.' : 'Pilih gambar PNG.'); refresh(); return; }
    if (f.size > max * 1048576) { err(c, 'Berkas ' + mb(f.size) + ', melebihi batas ' + max + ' MB.'); refresh(); return; }
    var url = c._url = URL.createObjectURL(f), prev = c.querySelector('.us-prev'), el;
    if (kind === 'video') { el = document.createElement('video'); el.muted = true; el.loop = true; el.autoplay = true; el.playsInline = true; el.src = url; }
    else {
      el = new Image(); el.alt = 'Pratinjau foto akhir'; el.src = url;
      el.onload = function () { var r = el.naturalWidth / el.naturalHeight; if (Math.abs(r - 16 / 9) > 0.05) { var e = c.querySelector('.us-err'); e.textContent = 'Rasio ' + el.naturalWidth + '×' + el.naturalHeight + ' bukan 16:9. Tetap bisa diunggah, tapi bisa terpotong.'; e.hidden = false; } };
    }
    prev.textContent = ''; prev.appendChild(el); c.classList.add('has');
    c.querySelector('.us-info').textContent = f.name + ' · ' + mb(f.size);
    var tag = c.querySelector('.us-tag'); tag.className = 'us-tag new'; tag.textContent = 'Siap diunggah';
    c.querySelector('.us-undo').hidden = false;
    refresh();
  }

  function chosen() { return cards.filter(function (c) { var i = c.querySelector('input[type=file]'); return i.files && i.files.length; }); }
  function refresh() {
    var n = chosen().length; btn.disabled = !n;
    status.textContent = n ? n + ' berkas siap diunggah.' : 'Pilih berkas yang ingin diganti.';
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault(); if (!chosen().length) return;
    var fd = new FormData(form); fd.append('ajax', '1');
    var x = new XMLHttpRequest(); x.open('POST', form.action);
    btn.disabled = true; bar.hidden = false; fill.style.width = '0';
    x.upload.onprogress = function (ev) { if (!ev.lengthComputable) return; var p = Math.round(ev.loaded / ev.total * 100); fill.style.width = p + '%'; status.textContent = 'Mengunggah ' + p + '%…'; };
    x.onload = function () {
      var j; try { j = JSON.parse(x.responseText); } catch (er) { j = { ok: false, errors: ['Sesi login berakhir atau server menolak berkas. Masuk ulang, lalu coba lagi.'] }; }
      if (j.ok) { fill.style.width = '100%'; status.textContent = j.pesan || 'Berhasil dipasang.'; setTimeout(function () { location.reload(); }, 700); }
      else { bar.hidden = true; status.textContent = (j.errors || ['Gagal mengunggah.']).join(' '); btn.disabled = false; }
    };
    x.onerror = function () { bar.hidden = true; status.textContent = 'Koneksi terputus. Coba lagi.'; btn.disabled = false; };
    x.send(fd);
  });
  refresh();
})();
