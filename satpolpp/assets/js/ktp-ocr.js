/* SI-PRAJA · pembaca teks KTP di browser (foto tidak dikirim ke server). */
(() => {
  'use strict';

  const clean = (s) => (s || '').replace(/\s+/g, ' ').trim();
  const upper = (s) => clean(s).toLocaleUpperCase('id-ID');
  const linesOf = (raw) => raw.split(/\r?\n/).map((s) => clean(s)).filter(Boolean);

  function valueAfter(lines, labels) {
    for (let i = 0; i < lines.length; i++) {
      const line = lines[i];
      for (const label of labels) {
        const re = new RegExp('(?:^|\\b)' + label + '\\s*[:.]?\\s*(.*)$', 'i');
        const m = line.match(re);
        if (m) {
          let value = clean(m[1]).replace(/^[:.\-]+/, '').trim();
          if (!value && lines[i + 1]) value = lines[i + 1];
          return value;
        }
      }
    }
    return '';
  }

  function parseDate(text) {
    const m = text.match(/\b(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})\b/);
    if (!m) return '';
    const d = Number(m[1]), mo = Number(m[2]), y = Number(m[3]);
    const date = new Date(y, mo - 1, d);
    if (date.getFullYear() !== y || date.getMonth() !== mo - 1 || date.getDate() !== d) return '';
    return `${y}-${String(mo).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
  }

  function parseKtp(raw) {
    const lines = linesOf(raw);
    const nikLine = lines.find((x) => /\bNIK\b/i.test(x)) || raw;
    const nikCandidate = (nikLine.match(/\b[0-9OIl\s.-]{16,28}\b/) || [])[0] || '';
    let nik = nikCandidate.toUpperCase().replace(/[OQ]/g, '0').replace(/[IL]/g, '1').replace(/\D/g, '');
    if (nik.length !== 16) {
      const all = raw.toUpperCase().replace(/[OQ]/g, '0').replace(/[IL]/g, '1');
      const matches = all.match(/\d{16}/g) || [];
      nik = matches.find((x) => x.slice(0, 2) >= '11' && x.slice(0, 2) <= '96') || '';
    }

    let born = valueAfter(lines, ['TEMPAT\\s*[/ ]\\s*TGL\\s*LAHIR', 'TEMPAT\\s+TGL\\s+LAHIR', 'TEMPAT\\s+LAHIR']);
    if (!born) born = lines.find((x) => /\d{1,2}[\/-]\d{1,2}[\/-]\d{4}/.test(x)) || '';
    const date = parseDate(born);
    const place = clean(born.replace(/\d{1,2}[\/-]\d{1,2}[\/-]\d{4}/, '').replace(/[,:;|]/g, ' '));

    let address = valueAfter(lines, ['ALAMAT']);
    const parts = [];
    if (address) parts.push(address);
    for (const label of ['RT\\s*[/ ]\\s*RW', 'KEL\\s*[/ ]\\s*DESA', 'DESA', 'KELURAHAN', 'KECAMATAN']) {
      const v = valueAfter(lines, [label]);
      if (v && !parts.some((p) => upper(p) === upper(v))) parts.push(v);
    }
    address = parts.join(', ').replace(/\s+,/g, ',').slice(0, 255);

    const name = valueAfter(lines, ['NAMA']);
    const genderLine = valueAfter(lines, ['JENIS\\s*KELAMIN']);
    let gender = '';
    if (/PEREMPUAN/i.test(genderLine)) gender = 'Perempuan';
    else if (/LAKI[ -]?LAKI/i.test(genderLine)) gender = 'Laki-laki';

    return { nik, nama: name.replace(/\b(JENIS KELAMIN|TEMPAT\/TGL LAHIR|ALAMAT)\b.*$/i, '').trim(), tempat_lahir: place, tgl_lahir: date, jk: gender, alamat: address };
  }

  function setValue(form, name, value) {
    if (!value) return;
    const el = form.querySelector(`[name="${name}"]`);
    if (!el) return;
    el.value = value;
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }

  async function readImage(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    const form = input.closest('form');
    const status = form.querySelector('[data-ktp-status]');
    const summary = form.querySelector('[data-ktp-summary]');
    if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
      if (status) status.textContent = 'Pilih foto KTP JPG, PNG, atau WEBP.';
      input.value = '';
      return;
    }
    if (file.size > 8 * 1024 * 1024) {
      if (status) status.textContent = 'Ukuran foto maksimal 8 MB.';
      input.value = '';
      return;
    }
    if (!window.Tesseract) {
      if (status) status.textContent = 'Mesin OCR belum termuat. Periksa koneksi internet, lalu muat ulang halaman.';
      return;
    }

    input.disabled = true;
    if (status) status.textContent = 'Membaca teks KTP… foto diproses di browser dan tidak diunggah.';
    try {
      const worker = await window.Tesseract.createWorker('ind+eng', 1, {
        logger: (m) => {
          if (status && m.status === 'recognizing text' && typeof m.progress === 'number') {
            status.textContent = `Membaca teks KTP… ${Math.round(m.progress * 100)}%`;
          }
        }
      });
      try {
        const result = await worker.recognize(file);
        const data = parseKtp(result.data.text || '');
        setValue(form, 'nik', data.nik);
        setValue(form, 'ktp_ocr_nik', data.nik);
        setValue(form, 'ktp_nama', data.nama);
        setValue(form, 'ktp_tempat_lahir', data.tempat_lahir);
        setValue(form, 'ktp_tgl_lahir', data.tgl_lahir);
        setValue(form, 'ktp_jk', data.jk);
        setValue(form, 'ktp_alamat', data.alamat);
        const found = [data.nik && 'NIK', data.nama && 'Nama', data.tempat_lahir && 'Tempat lahir', data.tgl_lahir && 'Tanggal lahir', data.alamat && 'Alamat'].filter(Boolean);
        if (summary) summary.textContent = found.length ? `Terbaca: ${found.join(', ')}. Periksa dan koreksi setiap kolom sebelum menyimpan.` : 'Teks KTP belum terbaca. Coba foto yang lebih terang, fokus, dan tidak terpotong; Anda juga dapat mengisi kolom secara manual.';
        if (status) status.textContent = found.length ? 'Pembacaan selesai.' : 'Belum ada data yang berhasil dibaca.';
      } finally {
        await worker.terminate();
      }
    } catch (err) {
      if (status) status.textContent = 'Gagal membaca foto KTP. Coba gambar lain atau isi kolom secara manual.';
    } finally {
      input.disabled = false;
    }
  }

  document.querySelectorAll('[data-ktp-file]').forEach((input) => {
    input.addEventListener('change', () => readImage(input));
  });
})();
