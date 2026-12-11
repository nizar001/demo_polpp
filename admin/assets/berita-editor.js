(function () {
  'use strict';
  var cfg = window.PORTAL_NEWS_EDITOR || {};
  var form = document.getElementById('newsForm');
  if (!form) return;
  var editor = document.getElementById('newsEditor');
  var source = document.getElementById('sourceEditor');
  var htmlField = document.getElementById('newsHtml');
  var dirty = false;
  var sourceMode = false;
  var state = document.getElementById('saveState');
  var wordCount = document.getElementById('wordCount');
  var charCount = document.getElementById('charCount');
  var readTime = document.getElementById('readTime');
  var previewDialog = document.getElementById('previewDialog');
  var previewFrame = document.getElementById('previewFrame');

  function activeEditor() { return sourceMode ? source : editor; }
  function markDirty() {
    dirty = true;
    if (state) { state.classList.add('dirty'); state.lastChild.textContent = ' Ada perubahan'; }
    updateCounts();
  }
  function updateCounts() {
    var text = sourceMode ? source.value.replace(/<[^>]*>/g, ' ') : editor.innerText;
    var words = (text.trim().match(/\S+/g) || []).length;
    if (wordCount) wordCount.textContent = words;
    if (charCount) charCount.textContent = text.length;
    if (readTime) readTime.textContent = Math.max(1, Math.ceil(words / 180));
    var title = document.getElementById('newsTitle');
    var summary = document.getElementById('newsSummary');
    var tCount = document.getElementById('titleCount');
    var sCount = document.getElementById('summaryCount');
    if (title && tCount) tCount.textContent = title.value.length + ' / 200';
    if (summary && sCount) sCount.textContent = summary.value.length + ' / 400';
  }
  function exec(cmd, value) {
    editor.focus();
    try { document.execCommand(cmd, false, value || null); } catch (e) {}
    markDirty();
  }
  function insertHtml(html) {
    editor.focus();
    try { document.execCommand('insertHTML', false, html); }
    catch (e) { editor.insertAdjacentHTML('beforeend', html); }
    markDirty();
  }
  document.querySelectorAll('[data-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      document.querySelectorAll('[data-tab]').forEach(function (x) { x.classList.toggle('active', x === tab); });
      document.querySelectorAll('[data-panel]').forEach(function (panel) { panel.classList.toggle('active', panel.getAttribute('data-panel') === tab.getAttribute('data-tab')); });
    });
  });
  document.querySelectorAll('[data-cmd]').forEach(function (button) {
    button.addEventListener('click', function () { exec(button.getAttribute('data-cmd')); });
  });
  var fontName = document.getElementById('fontName');
  if (fontName) fontName.addEventListener('change', function () { exec('fontName', fontName.value); });
  var fontSize = document.getElementById('fontSize');
  if (fontSize) fontSize.addEventListener('change', function () { exec('fontSize', fontSize.value); });
  var block = document.getElementById('blockFormat');
  if (block) block.addEventListener('change', function () { exec('formatBlock', '<' + block.value + '>'); });
  var textColor = document.getElementById('textColor');
  if (textColor) textColor.addEventListener('input', function () { exec('foreColor', textColor.value); });
  var highlight = document.getElementById('highlightColor');
  if (highlight) highlight.addEventListener('input', function () { editor.focus(); try { document.execCommand('hiliteColor', false, highlight.value); } catch (e) { document.execCommand('backColor', false, highlight.value); } markDirty(); });
  var link = document.getElementById('insertLink');
  if (link) link.addEventListener('click', function () { var url = prompt('Masukkan alamat tautan (https://, mailto:, atau tel:):'); if (!url) return; if (!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) url = 'https://' + url; exec('createLink', url); });
  var unlink = document.getElementById('unlink');
  if (unlink) unlink.addEventListener('click', function () { exec('unlink'); });
  var insertTable = document.getElementById('insertTable');
  if (insertTable) insertTable.addEventListener('click', function () {
    var rows = Math.max(1, Math.min(12, parseInt(prompt('Jumlah baris tabel (1–12):', '3'), 10) || 0));
    var cols = Math.max(1, Math.min(8, parseInt(prompt('Jumlah kolom tabel (1–8):', '3'), 10) || 0));
    if (!rows || !cols) return;
    var html = '<table style="border-collapse:collapse;width:100%"><tbody>';
    for (var r = 0; r < rows; r++) { html += '<tr>'; for (var c = 0; c < cols; c++) html += (r === 0 ? '<th' : '<td') + ' style="border:1px solid #8795a8;padding:7px">' + (r === 0 ? 'Judul kolom' : 'Isi') + (r === 0 ? '</th>' : '</td>'); html += '</tr>'; }
    html += '</tbody></table><p><br></p>';
    insertHtml(html);
  });
  var insertQuote = document.getElementById('insertQuote');
  if (insertQuote) insertQuote.addEventListener('click', function () { insertHtml('<blockquote><p>Kutipan atau pernyataan resmi...</p></blockquote><p><br></p>'); });
  var insertDate = document.getElementById('insertDate');
  if (insertDate) insertDate.addEventListener('click', function () { insertHtml('<span>' + new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) + '</span>'); });
  var imageButton = document.getElementById('insertImage');
  var bodyImage = document.getElementById('bodyImage');
  if (imageButton && bodyImage) {
    imageButton.addEventListener('click', function () { bodyImage.click(); });
    bodyImage.addEventListener('change', async function () {
      if (!bodyImage.files || !bodyImage.files[0]) return;
      var file = bodyImage.files[0];
      if (file.size > 4 * 1024 * 1024) { alert('Ukuran gambar maksimal 4 MB.'); bodyImage.value = ''; return; }
      var data = new FormData(); data.append('unit', cfg.unit); data.append('_csrf', cfg.csrf); data.append('image', file);
      var oldText = imageButton.textContent; imageButton.disabled = true; imageButton.textContent = 'Mengunggah...';
      try {
        var response = await fetch(cfg.imageEndpoint, { method: 'POST', body: data, credentials: 'same-origin' });
        var result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || 'Gambar gagal diunggah.');
        insertHtml('<p><img src="' + result.url.replace(/&/g, '&amp;').replace(/"/g, '&quot;') + '" alt="' + String(result.name || 'Foto berita').replace(/[<>"&]/g, '') + '"></p><p><br></p>');
      } catch (error) { alert(error.message || 'Gambar gagal diunggah.'); }
      finally { imageButton.disabled = false; imageButton.textContent = oldText; bodyImage.value = ''; }
    });
  }
  var cover = document.getElementById('coverImage');
  if (cover) cover.addEventListener('change', function () {
    var file = cover.files && cover.files[0]; if (!file) return;
    if (file.size > 4 * 1024 * 1024) { alert('Ukuran gambar sampul maksimal 4 MB.'); cover.value = ''; return; }
    var reader = new FileReader(); reader.onload = function () { document.getElementById('coverPreview').innerHTML = '<img alt="Pratinjau gambar sampul">'; document.querySelector('#coverPreview img').src = reader.result; }; reader.readAsDataURL(file); markDirty();
  });
  var toggleSource = document.getElementById('toggleSource');
  if (toggleSource) toggleSource.addEventListener('click', function () {
    if (!sourceMode) { source.value = editor.innerHTML; editor.hidden = true; source.hidden = false; toggleSource.textContent = 'Visual'; sourceMode = true; source.focus(); }
    else { editor.innerHTML = source.value; source.hidden = true; editor.hidden = false; toggleSource.textContent = '</> HTML'; sourceMode = false; editor.focus(); }
    markDirty();
  });
  var clear = document.getElementById('clearFormatting');
  if (clear) clear.addEventListener('click', function () { exec('removeFormat'); });
  var count = document.getElementById('countWords');
  if (count) count.addEventListener('click', function () { updateCounts(); alert('Naskah: ' + wordCount.textContent + ' kata, ' + charCount.textContent + ' karakter, perkiraan ' + readTime.textContent + ' menit baca.'); });
  var find = document.getElementById('findReplace');
  if (find) find.addEventListener('click', function () {
    var needle = prompt('Teks yang dicari:'); if (!needle) return;
    var replacement = prompt('Ganti dengan (kosongkan untuk hanya mencari):', '');
    if (replacement === null) return;
    if (sourceMode) { source.value = source.value.split(needle).join(replacement); }
    else { var text = editor.innerHTML; var safe = needle.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); editor.innerHTML = text.replace(new RegExp(safe, 'g'), replacement.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')); }
    markDirty();
  });
  function preview() {
    var content = sourceMode ? source.value : editor.innerHTML;
    var title = document.getElementById('newsTitle').value || 'Pratinjau berita';
    var coverUrl = cfg.coverUrl || '';
    var coverFile = document.getElementById('coverImage').files && document.getElementById('coverImage').files[0];
    var imageHtml = coverFile ? '<div class="cover">Gambar sampul baru dipilih pada editor. Simpan berita untuk melihat alamat gambar publik.</div>' : (coverUrl ? '<img class="hero" src="' + coverUrl + '" alt="">' : '');
    var doc = '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' + title.replace(/[&<>"']/g, '') + '</title><style>body{margin:0;background:#f3f5f8;color:#1d2939;font:16px/1.8 Arial,sans-serif}.wrap{max-width:860px;margin:0 auto;background:white;padding:48px clamp(20px,6vw,70px);min-height:100vh}h1{font-size:34px;line-height:1.2;margin:10px 0 24px}.tag{color:#34618d;font-weight:bold;font-size:12px;text-transform:uppercase}.hero{width:100%;max-height:420px;object-fit:cover;border-radius:12px;margin-bottom:26px}.article table{border-collapse:collapse;width:100%}.article td,.article th{border:1px solid #9ba7b7;padding:8px}.article img{max-width:100%;height:auto}.article blockquote{border-left:4px solid #567ba8;padding:10px 18px;background:#f2f5f9;margin:20px 0}</style><body><main class="wrap"><div class="tag">' + (cfg.unit === 'satpolpp' ? 'Satpol PP' : 'Damkar') + ' · Pratinjau</div><h1>' + title.replace(/[&<>]/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;'}[c];}) + '</h1>' + imageHtml + '<div class="article">' + content + '</div></main></body></html>';
    previewFrame.srcdoc = doc;
    if (previewDialog && previewDialog.showModal) previewDialog.showModal();
  }
  var pv = document.getElementById('previewNews'); if (pv) pv.addEventListener('click', preview);
  var pv2 = document.getElementById('previewSide'); if (pv2) pv2.addEventListener('click', preview);
  var close = document.getElementById('closePreview'); if (close) close.addEventListener('click', function () { previewDialog.close(); });
  var full = document.getElementById('toggleFullscreen');
  if (full) full.addEventListener('click', function () { var target = document.getElementById('editorWorkspace'); if (!document.fullscreenElement && target.requestFullscreen) target.requestFullscreen(); else if (document.exitFullscreen) document.exitFullscreen(); });
  var publish = document.getElementById('publishCheck');
  if (publish) publish.addEventListener('change', function () { document.getElementById('publishLabel').textContent = publish.checked ? 'Terbitkan berita' : 'Simpan sebagai draf'; document.getElementById('publishHelp').textContent = publish.checked ? 'Berita tampil di website publik.' : 'Berita hanya terlihat oleh admin.'; document.getElementById('publishDot').classList.toggle('on', publish.checked); markDirty(); });
  var unitSwitch = document.getElementById('unitSwitch');
  if (unitSwitch) unitSwitch.addEventListener('change', function () { if (dirty && !confirm('Perubahan belum disimpan. Pindah unit dan buang perubahan?')) { unitSwitch.value = cfg.unit; return; } window.location.href = window.location.pathname + '?aksi=baru&unit=' + encodeURIComponent(unitSwitch.value); });
  var title = document.getElementById('newsTitle'); if (title) title.addEventListener('input', markDirty);
  var summary = document.getElementById('newsSummary'); if (summary) summary.addEventListener('input', markDirty);
  var date = document.getElementById('newsDate'); if (date) date.addEventListener('change', markDirty);
  editor.addEventListener('input', markDirty); source.addEventListener('input', markDirty);
  form.addEventListener('submit', function () { htmlField.value = sourceMode ? source.value : editor.innerHTML; dirty = false; if (state) { state.classList.remove('dirty'); state.lastChild.textContent = ' Menyimpan...'; } });
  window.addEventListener('beforeunload', function (event) { if (!dirty) return; event.preventDefault(); event.returnValue = ''; });
  var del = document.getElementById('deleteNews'); if (del) del.addEventListener('click', function () { if (confirm('Hapus berita ini secara permanen?')) document.getElementById('deleteForm').submit(); });
  updateCounts();
})();
