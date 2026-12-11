/* Terima surat: pratinjau lembar registrasi dan dokumen final dari pengirim. */
(function () {
  var $ = function (s) { return document.querySelector(s); }, esc = window.wsEsc;
  var form = $('#fTerima'); if (!form) return;
  var objectUrl = null;
  function v(id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; }
  function opt(id) { var el = document.getElementById(id); return el && el.selectedIndex >= 0 ? el.options[el.selectedIndex].text : ''; }
  function put(id, txt, ph) { var el = document.getElementById(id); if (!el) return; el.innerHTML = txt ? esc(txt) : '<span class="ph">' + esc(ph || '—') + '</span>'; }
  function previewSelectedFile() {
    var input = document.getElementById('file'), info = $('#pvFileInfo'), preview = $('#pvFilePreview');
    if (!input || !input.files || !input.files[0] || !info || !preview) return;
    var file = input.files[0], name = file.name || 'Dokumen surat', ext = (name.split('.').pop() || '').toUpperCase();
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = URL.createObjectURL(file);
    info.innerHTML = '<b>' + esc(name) + '</b><span>' + esc(ext || 'FILE') + ' · ' + (file.size / 1048576).toFixed(2) + ' MB · siap disimpan</span>';
    if (file.type === 'application/pdf' || /\.pdf$/i.test(name)) {
      preview.innerHTML = '<iframe title="Pratinjau surat PDF" src="' + objectUrl + '"></iframe>';
    } else if (/\.(jpg|jpeg|png|webp)$/i.test(name)) {
      preview.innerHTML = '<img src="' + objectUrl + '" alt="Pratinjau dokumen surat">';
    } else {
      preview.innerHTML = '<div class="file-fallback"><b>FILE ' + esc(ext || 'DOKUMEN') + '</b><span>Format dokumen ini diterima. Pratinjau langsung tidak tersedia di browser; file asli akan tersimpan tanpa diubah.</span><a class="btn btn-navy btn-sm" href="' + objectUrl + '" target="_blank" rel="noopener">Buka dokumen</a></div>';
    }
  }
  function upd() {
    var klas = opt('klasifikasi_id').replace(/^[^-]*-\s*/, '');
    put('pv_terima', window.wsTglIndo(v('tgl_terima')), '—');
    put('pv_nosurat', v('no_surat'), '…');
    put('pv_tglsurat', window.wsTglIndo(v('tgl_surat')), '—');
    put('pv_asal', v('pengirim'), 'Asal surat');
    put('pv_perihal', v('perihal'), 'Perihal');
    put('pv_jenis', v('jenis') + (v('sifat') ? ' / ' + opt('sifat') : ''));
    put('pv_lampiran', v('lampiran') || '-');
    put('pv_klas', klas && klas !== '-' ? klas : '-');
    put('pv_tujuan', v('tujuan'), '—');
    put('pv_status', opt('status'));
    var r = document.getElementById('pv_ringkasan'); if (r) r.innerHTML = v('ringkasan') ? esc(v('ringkasan')).replace(/\n/g, '<br>') : '—';
    put('pv_disp', v('disposisi_kepada'), '—'); put('pv_instr', v('instruksi'), '—');
  }
  var stage = $('#pvStage'), paper = $('#pvPaper'), zoom = $('#pvZoom');
  function fit() { if (stage && paper) window.wsFit(stage, paper, zoom ? zoom.value : 'fit'); }
  form.addEventListener('input', upd); form.addEventListener('change', upd);
  var fileInput = $('#file'); if (fileInput) fileInput.addEventListener('change', previewSelectedFile);
  if (zoom) zoom.addEventListener('change', fit);
  window.addEventListener('resize', fit);
  window.addEventListener('beforeunload', function () { if (objectUrl) URL.revokeObjectURL(objectUrl); });
  upd(); fit();
})();
