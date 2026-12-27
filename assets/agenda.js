(function () {
  'use strict';

  var root = document.getElementById('portalAgenda');
  var grid = document.getElementById('agGrid');
  var monthLabel = document.getElementById('agMonthLabel');
  var list = document.getElementById('agList');
  var title = document.getElementById('agTitle');
  var dataEl = document.getElementById('agData');
  var holEl = document.getElementById('agHolData');
  var holList = document.getElementById('agHolList');
  var holAllEl = document.getElementById('agHolAll');
  var holAll = {};
  try { holAll = JSON.parse((holAllEl && holAllEl.textContent) || '{}'); } catch (e) { holAll = {}; }
  var cache = {};
  if (!root || !grid || !monthLabel || !list || !title) return;

  var endpoint = root.dataset.endpoint || '';
  var homeUrl = root.dataset.homeUrl || 'index.php';
  var month = root.dataset.currentMonth || '';
  var data = [];
  var requestId = 0;
  var monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
  var units = { sp: true, dk: true, lm: true, gb: true };

  var hol = [];
  var holLabel = { libur: 'Libur nasional', cuti: 'Cuti bersama', ingat: 'Hari peringatan' };
  try { data = JSON.parse((dataEl && dataEl.textContent) || '[]'); } catch (e) { data = []; }
  try { hol = JSON.parse((holEl && holEl.textContent) || '[]'); } catch (e) { hol = []; }

  function holForDate(value) {
    return hol.filter(function (item) { return item.t === value; });
  }
  function holClass(items) {
    var kinds = items.map(function (i) { return i.k; });
    if (kinds.indexOf('libur') > -1) return 'hol-libur';
    if (kinds.indexOf('cuti') > -1) return 'hol-cuti';
    return kinds.length ? 'hol-ingat' : '';
  }
  function renderHolList() {
    if (!holList) return;
    if (!hol.length) { holList.innerHTML = '<li class="ag-none">Tidak ada hari libur atau peringatan bulan ini.</li>'; return; }
    holList.innerHTML = hol.map(function (item) {
      var p = item.t.split('-').map(Number);
      return '<li class="k-' + escapeHtml(item.k) + '"><time>' + p[2] + ' ' + monthNames[p[1] - 1].slice(0, 3) + '</time><span>' + escapeHtml(item.n) + '</span></li>';
    }).join('');
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
    });
  }

  function monthDate(value) {
    return /^\d{4}-(0[1-9]|1[0-2])$/.test(value || '') ? value : '';
  }

  function shiftMonth(value, delta) {
    var parts = value.split('-');
    var date = new Date(Number(parts[0]), Number(parts[1]) - 1 + delta, 1);
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0');
  }

  function monthUrl(value) {
    var url = new URL(homeUrl, window.location.href);
    url.searchParams.set('bln', value);
    url.hash = 'agenda';
    return url.href;
  }

  function formatDate(value) {
    var parts = value.split('-').map(Number);
    return parts[2] + ' ' + monthNames[parts[1] - 1] + ' ' + parts[0];
  }

  function agendaForDate(value) {
    return data.filter(function (item) { return item.t === value; });
  }

  function renderList(items, selectedDate) {
    var holHtml = selectedDate ? holForDate(selectedDate).map(function (h) {
      return '<li class="ag-holrow k-' + escapeHtml(h.k) + '"><time>' + (holLabel[h.k] || '') + '</time><b>' + escapeHtml(h.n) + '</b></li>';
    }).join('') : '';
    if (!items.length) {
      list.innerHTML = holHtml + '<li class="ag-none">' + (selectedDate ? 'Tidak ada agenda pada tanggal ini.' : 'Belum ada agenda pada bulan ini.') + '</li>';
      return;
    }
    list.innerHTML = holHtml + items.map(function (item) {
      var unit = units[item.u] ? item.u : 'gb';
      var time = selectedDate ? (item.j || 'Sepanjang hari') : (item.tl + (item.j ? ', ' + item.j : ''));
      return '<li class="u-' + unit + '"><time>' + escapeHtml(time) + '</time><b>' + escapeHtml(item.n) + '</b>' +
        (item.l ? '<small>' + pinIcon + escapeHtml(item.l) + '</small>' : '') +
        (item.k ? '<p>' + escapeHtml(item.k) + '</p>' : '') + '</li>';
    }).join('');
  }

  var pinIcon = '<svg class="ic" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';

  function selectDate(button) {
    if (!button) return;
    grid.querySelectorAll('.ag-d[aria-pressed="true"]').forEach(function (old) {
      old.classList.remove('sel');
      old.setAttribute('aria-pressed', 'false');
    });
    button.classList.add('sel');
    button.setAttribute('aria-pressed', 'true');
    var date = button.dataset.date || '';
    title.textContent = formatDate(date);
    renderList(agendaForDate(date), true);
  }

  function renderCalendar(payload) {
    data = Array.isArray(payload.agendas) ? payload.agendas : [];
    hol = holAll[payload.month] || (Array.isArray(payload.libur) ? payload.libur : []);
    cache[payload.month] = payload;
    var byDate = {};
    data.forEach(function (item) {
      if (!byDate[item.t]) byDate[item.t] = [];
      byDate[item.t].push(item);
    });

    var html = weekdays.map(function (day) { return '<span class="ag-wd" aria-hidden="true">' + day + '</span>'; }).join('');
    for (var blank = 0; blank < payload.offset; blank++) html += '<span class="ag-blank" aria-hidden="true"></span>';

    for (var day = 1; day <= payload.days; day++) {
      var date = payload.month + '-' + String(day).padStart(2, '0');
      var items = byDate[date] || [];
      var weekday = new Date(Number(payload.month.slice(0, 4)), Number(payload.month.slice(5, 7)) - 1, day).getDay();
      var classes = ['ag-d'];
      if (items.length) classes.push('has');
      if (date === payload.today) classes.push('today');
      if (weekday === 0) classes.push('sun');
      var holItems = holForDate(date);
      if (holItems.length) classes.push(holClass(holItems));
      var holNames = holItems.map(function (h) { return h.n; }).join('; ');
      var dots = items.slice(0, 3).map(function (item) {
        return '<i class="u-' + (units[item.u] ? item.u : 'gb') + '"></i>';
      }).join('');
      var label = formatDate(date) + (holNames ? ', ' + holNames : '') + (items.length ? ', ' + items.length + ' agenda' : ', tidak ada agenda');
      html += '<button type="button" class="' + classes.join(' ') + '" data-date="' + date + '" aria-pressed="false"' + (holNames ? ' title="' + escapeHtml(holNames) + '"' : '') + ' aria-label="' + escapeHtml(label) + '"><span>' + day + '</span>' + (dots ? '<em>' + dots + '</em>' : '') + '</button>';
    }

    grid.innerHTML = html;
    grid.setAttribute('aria-label', 'Kalender ' + payload.label);
    monthLabel.textContent = payload.label;
    title.textContent = 'Agenda ' + payload.label;
    root.dataset.currentMonth = payload.month;
    month = payload.month;
    root.querySelectorAll('.ag-nav').forEach(function (a) {
      var step = parseInt(a.dataset.step, 10);
      if (step) a.href = monthUrl(shiftMonth(month, step));
    });
    renderList(data.slice(0, 6), false);
    renderHolList();
  }

  /* Kalender dihitung di browser bila server tidak menjawab: grid tetap pindah tanpa muat ulang halaman. */
  function localPayload(value) {
    var y = Number(value.slice(0, 4)), m = Number(value.slice(5, 7)), now = new Date();
    return {
      success: true, month: value, label: monthNames[m - 1] + ' ' + y,
      days: new Date(y, m, 0).getDate(), offset: (new Date(y, m - 1, 1).getDay() + 6) % 7,
      today: now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0'),
      agendas: []
    };
  }

  function loadMonth(value, options) {
    options = options || {};
    value = monthDate(value);
    if (!value || !endpoint) return Promise.resolve(false);

    var thisRequest = ++requestId;
    /* Tampilkan bulan baru seketika (libur sudah tertanam di halaman); agenda menyusul dari server. */
    var lokal = localPayload(value);
    if (cache[value]) lokal.agendas = cache[value].agendas;
    renderCalendar(lokal);
    if (options.updateHistory) window.history.pushState({ agendaMonth: value }, '', monthUrl(value));
    options.updateHistory = false;
    root.classList.add('is-loading');
    grid.setAttribute('aria-busy', 'true');

    var url = new URL(endpoint, window.location.href);
    url.searchParams.set('bln', value);
    return fetch(url.href, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (response) {
        if (!response.ok) throw new Error('Kalender tidak dapat dimuat.');
        return response.text();
      })
      .then(function (text) {
        /* Buang teks liar (mis. peringatan PHP) sebelum JSON agar kalender tetap pindah. */
        var start = text.indexOf('{');
        return JSON.parse(start > 0 ? text.slice(start) : text);
      })
      .then(function (payload) {
        if (thisRequest !== requestId) return false;
        if (!payload || payload.success !== true || payload.month !== value) throw new Error('Respons kalender tidak valid.');
        renderCalendar(payload);
        return true;
      })
      .catch(function () {
                if (thisRequest !== requestId) return false;
        renderCalendar(lokal);
        list.innerHTML = '<li class="ag-none">Agenda bulan ini belum dapat dimuat dari server. Hari libur tetap tampil. Coba pindah bulan lagi sebentar lagi.</li>';
        return true;
      })
      .then(function (ok) {
        if (thisRequest === requestId) {
          root.classList.remove('is-loading');
          grid.setAttribute('aria-busy', 'false');
        }
        return ok;
      });
  }

  root.addEventListener('click', function (event) {
    var dayButton = event.target.closest('.ag-d');
    if (dayButton && grid.contains(dayButton)) {
      event.preventDefault();
      selectDate(dayButton);
      return;
    }

    var navLink = event.target.closest('.ag-nav');
    if (!navLink || !root.contains(navLink) || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var targetUrl;
    try { targetUrl = new URL(navLink.href, window.location.href); } catch (e) { return; }
    var requestedMonth = monthDate(targetUrl.searchParams.get('bln'));
    if (!requestedMonth) return;
    event.preventDefault();
    loadMonth(requestedMonth, { updateHistory: true });
  });

  window.addEventListener('popstate', function () {
    var currentUrl = new URL(window.location.href);
    var requestedMonth = monthDate(currentUrl.searchParams.get('bln')) || new Date().getFullYear() + '-' + String(new Date().getMonth() + 1).padStart(2, '0');
    if (requestedMonth !== month) loadMonth(requestedMonth, { updateHistory: false });
  });
})();
