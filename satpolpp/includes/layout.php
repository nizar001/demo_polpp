<?php
declare(strict_types=1);

function page_head(string $title, string $sub = '', string $actions = ''): void {
    $grp = '';
    $act = (string)($GLOBALS['__admin_active'] ?? '');
    foreach (admin_menu() as [$g, $items]) foreach ($items as $it) if ($it[1] === $act && $g !== 'Utama') $grp = $g;
    $crumb = '<div class="crumb"><span>SI-PRAJA</span>' . ($grp !== '' ? '<i>&rsaquo;</i><span>' . e($grp) . '</span>' : '') . '<i>&rsaquo;</i><b>' . e(mb_strimwidth($title, 0, 40, '…')) . '</b></div>';
    echo '<div class="page-head"><div>' . $crumb . '<h1>' . e($title) . '</h1>' . ($sub !== '' ? '<p class="sub">' . e($sub) . '</p>' : '')
        . '</div><div class="actions">' . $actions . '</div></div>';
}

function fonts_link(): string {
    return '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
}

function head_common(string $title, string $css): string {
    return '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title><meta name="theme-color" content="#0b1f66">'
        . '<link rel="icon" type="image/png" href="' . e(url('assets/img/favicon.png')) . '">'
        . '<link rel="apple-touch-icon" href="' . e(url('assets/img/icon-192.png')) . '">' . fonts_link()
        . '<link rel="stylesheet" href="' . e(url('assets/css/' . $css . '?v=' . APP_VERSION)) . '">'
        . '<script>try{var t=localStorage.getItem("theme");if(t)document.documentElement.setAttribute("data-theme",t)}catch(e){}</script>'
        . '</head>';
}

/* ===================== PANEL ADMIN ===================== */
function admin_menu(): array {
    if (!empty($_SESSION['portal_admin'])) {
        return [
            ['Pengelolaan Website', [
                ['Berita & Informasi', 'berita.php', 'book', ['operator']],
                ['Data Personel', 'personel.php', 'users', ['operator', 'pimpinan']],
                ['Profil Instansi', 'profil.php', 'building', ['operator']],
            ]],
            ['Pengaturan Website', [
                ['Pengaturan Website', 'pengaturan.php', 'settings', null],
            ]],
        ];
    }
    return [
        ['Utama', [['Dashboard', 'index.php', 'home', null]]],
        ['Persuratan', [
            ['Surat Masuk', 'surat_masuk.php', 'inbox', ['operator', 'pimpinan']],
            ['Surat Keluar', 'surat_keluar.php', 'send', ['operator', 'pimpinan']],
            ['Buat Surat', 'buat_surat.php', 'edit', ['operator']],
            ['Mail Merge Word–Excel', 'merge.php', 'table', ['operator']],
            ['Template Surat', 'template.php', 'layers', ['operator']],
            ['Disposisi', 'disposisi.php', 'share', null],
            ['Arsip Surat', 'arsip.php', 'archive', ['operator', 'pimpinan']],
        ]],
        ['Layanan Publik', [
            ['Berita', 'berita.php', 'book', ['operator']],
        ]],
        ['Data & Laporan', [
            ['Personel', 'personel.php', 'users', ['operator', 'pimpinan']],
            ['Laporan & Statistik', 'laporan.php', 'chart', ['operator', 'pimpinan']],
            ['Profil Instansi', 'profil.php', 'building', ['operator']],
        ]],
        ['Sistem', [
            ['Pengguna', 'pengguna.php', 'shield', ['admin']],
            ['Log Aktivitas', 'log.php', 'activity', ['admin']],
            ['Pengaturan', 'pengaturan.php', 'settings', null],
            ['Panduan', 'panduan.php', 'help', null],
        ]],
    ];
}

function admin_header(string $title, string $active = ''): void {
    $GLOBALS['__admin_active'] = $active;
    $u = current_user();
    $s = settings();
    echo head_common($title . ' · ' . APP_NAME, 'app.css');
    echo '<body class="app"><div class="overlay" id="overlay"></div><aside class="sidebar" id="sidebar">';
    echo '<a class="brand" href="' . e(!empty($_SESSION['portal_admin']) ? portal_home() . 'admin/' : url('admin/index.php')) . '"><img src="' . e(url('assets/img/logo.png')) . '" alt="Logo">'
        . '<span><b>' . (!empty($_SESSION['portal_admin']) ? 'Pusat Pengelolaan Website' : APP_NAME) . '</b><small>' . e($s['singkatan'] ?? 'Satpol PP') . ' Kab. Majalengka</small></span></a><nav class="nav">';
    foreach (admin_menu() as [$group, $items]) {
        $out = '';
        foreach ($items as [$label, $file, $ic, $roles]) {
            if ($roles !== null && !can(...$roles)) continue;
            $out .= '<a href="' . e(url('admin/' . $file)) . '" class="' . ($active === $file ? 'on' : '') . '">' . icon($ic, 18) . '<span>' . e($label) . '</span></a>';
        }
        if ($out !== '') echo '<div class="nav-group">' . e($group) . '</div>' . $out;
    }
    echo '</nav><div class="side-foot"><a class="site-shortcut" href="' . e(portal_home()) . '" target="_blank" rel="noopener">' . icon('globe', 16) . '<span><b>Website utama</b><small>Buka tampilan publik</small></span>' . icon('external', 14) . '</a><span class="admin-version">PANEL ADMINISTRASI · v' . APP_VERSION . '</span></div></aside>';

    // Lonceng pada panel terpadu hanya menampilkan aktivitas layanan publik.
    $bell = []; $uid = (int)($u['id'] ?? 0);
    try {
        if (empty($_SESSION['portal_admin'])) {
            $n = (int)val("SELECT COUNT(*) FROM disposisi WHERE kepada=? AND status<>'Selesai'", [$uid]);
            if ($n) $bell[] = [$n . ' disposisi menunggu tindakan Anda', 'disposisi.php', 'share'];
            $od = (int)val("SELECT COUNT(*) FROM disposisi WHERE kepada=? AND status<>'Selesai' AND batas IS NOT NULL AND batas<?", [$uid, date('Y-m-d')]);
            if ($od) $bell[] = [$od . ' disposisi melewati batas waktu', 'disposisi.php', 'alert'];
        }
        if (can('operator')) {
            if (empty($_SESSION['portal_admin'])) {
                $sm = (int)val("SELECT COUNT(*) FROM surat_masuk WHERE status='Baru'");
                if ($sm) $bell[] = [$sm . ' surat masuk belum didisposisikan', 'surat_masuk.php?status=Baru', 'inbox'];
            }
        }
    } catch (Throwable $e) {}
    $bc = 0; foreach ($bell as $b) $bc += (int)$b[0];

    echo '<div class="main"><header class="topbar"><button class="icon-btn only-mobile" id="menu-btn" aria-label="Menu">' . icon('menu', 20) . '</button>';
    if (!empty($_SESSION['portal_admin'])) {
        echo '<div class="search" style="max-width:420px;color:var(--muted);font-size:13px">' . icon('globe', 16) . ' Pengelolaan konten website Satpol PP</div>';
    } else {
        echo '<form class="search" action="' . e(url('admin/cari.php')) . '" method="get">' . icon('search', 16)
            . '<input type="search" name="q" placeholder="Cari surat, personel…  ( tekan / )" id="gsearch" value="' . e(get('q')) . '"></form>';
    }
    echo '<div class="spacer"></div>';
    if (empty($_SESSION['portal_admin']) && can('operator')) {
        echo '<details class="dd"><summary class="btn btn-primary btn-sm">' . icon('plus', 16) . '<span class="hide-sm">Baru</span></summary><div class="dd-menu">'
            . '<a href="' . e(url('admin/buat_surat.php')) . '">' . icon('edit', 16) . ' Buat surat keluar</a>'
            . '<a href="' . e(url('admin/surat_masuk.php?act=form')) . '">' . icon('inbox', 16) . ' Catat surat masuk</a>'
            . '<a href="' . e(url('admin/merge.php')) . '">' . icon('table', 16) . ' Mail merge Word–Excel</a></div></details>';
    }
    echo '<button class="icon-btn" id="theme-btn" title="Mode terang/gelap" aria-label="Ganti tema">' . icon('moon', 19) . '</button>';
    echo '<details class="dd"><summary class="icon-btn" aria-label="Notifikasi">' . icon('bell', 19) . ($bc ? '<i class="dot">' . ($bc > 99 ? '99+' : $bc) . '</i>' : '') . '</summary><div class="dd-menu wide">';
    if (!$bell) echo '<div class="dd-empty">Tidak ada notifikasi baru.</div>';
    foreach ($bell as [$t, $f, $ic]) echo '<a href="' . e(url('admin/' . $f)) . '">' . icon($ic, 16) . ' ' . e($t) . '</a>';
    echo '</div></details>';
    echo '<details class="dd"><summary class="usr">' . avatar($u['foto'] ?? null, $u['nama'] ?? '?', 34)
        . '<span class="usr-t hide-sm"><b>' . e($u['nama'] ?? '') . '</b><small>' . e(!empty($_SESSION['portal_admin']) ? 'Administrator Website' : (ROLE_LABEL[$u['role'] ?? ''] ?? '')) . '</small></span></summary><div class="dd-menu right">'
        . '<a href="' . e(!empty($_SESSION['portal_admin']) ? portal_home() . 'admin/' : url('admin/pengaturan.php')) . '">' . icon('user', 16) . ' ' . (!empty($_SESSION['portal_admin']) ? 'Dashboard utama' : 'Akun saya') . '</a>'
        . (!empty($_SESSION['portal_admin']) ? '' : '<a href="' . e(url('admin/panduan.php')) . '">' . icon('help', 16) . ' Panduan</a>')
        . '<a href="' . e(!empty($_SESSION['portal_admin']) ? portal_home() . 'admin/logout.php' : url('logout.php')) . '">' . icon('logout', 16) . ' Keluar</a></div></details>';
    echo '</header><main class="content">';

    $fl = flashes();
    if ($fl) {
        echo '<div class="toasts">';
        foreach ($fl as [$t, $m]) echo '<div class="toast t-' . e($t) . '">' . icon($t === 'error' ? 'alert' : 'check', 18) . '<span>' . e($m) . '</span><button type="button" aria-label="Tutup">&times;</button></div>';
        echo '</div>';
    }
}

function admin_footer(string $js = '', string $inline = ''): void {
    echo '</main></div>'
        . '<dialog id="confirm-modal" class="modal sm"><form method="dialog"><div class="modal-b"><div class="modal-ic">' . icon('alert', 26) . '</div><h3 id="confirm-title">Konfirmasi</h3><p id="confirm-text"></p></div>'
        . '<div class="modal-f"><button value="no" class="btn btn-ghost">Batal</button><button value="yes" class="btn btn-danger" id="confirm-yes">Ya, lanjutkan</button></div></form></dialog>'
        . '<dialog id="wa-modal" class="modal"><form method="dialog"><div class="modal-h"><h3>' . icon('whatsapp', 20) . ' Bagikan lewat WhatsApp</h3><button value="x" class="icon-btn" aria-label="Tutup">' . icon('x', 18) . '</button></div><div class="modal-b">'
        . '<label class="lbl">Nomor WhatsApp tujuan</label><input class="inp" id="wa-num" placeholder="mis. 0812 3456 7890" inputmode="tel">'
        . '<label class="lbl mt">Pesan</label><textarea class="inp" id="wa-msg" rows="6"></textarea>'
        . '<p class="hint" id="wa-hint"></p></div><div class="modal-f"><button value="x" class="btn btn-ghost">Batal</button><button type="button" class="btn btn-wa" id="wa-go">' . icon('whatsapp', 16) . ' Buka WhatsApp</button></div></form></dialog>'
        . '<script>window.APP={base:' . json_encode(BASE_URL) . ',csrf:' . json_encode(csrf_token()) . '}</script>'
        . '<script src="' . e(url('assets/js/app.js?v=' . APP_VERSION)) . '"></script>'
        . ($js !== '' ? '<script src="' . e(url('assets/js/' . $js . '?v=' . APP_VERSION)) . '"></script>' : '')
        . ($inline !== '' ? '<script>' . $inline . '</script>' : '') . '</body></html>';
}

/* ===================== EDITOR SURAT (tampilan ala pengolah kata) ===================== */
function editor_ribbon(): string {
    $b = fn(string $cmd, string $ic, string $t) => '<button type="button" class="tb" data-cmd="' . $cmd . '" title="' . e($t) . '" aria-label="' . e($t) . '">' . icon($ic, 16) . '</button>';
    $fonts = ''; foreach (['Times New Roman', 'Arial', 'Calibri', 'Cambria', 'Tahoma', 'Georgia', 'Bookman Old Style'] as $f) $fonts .= '<option value="' . e($f) . '">' . e($f) . '</option>';
    $sizes = ''; foreach ([8, 9, 10, 11, 12, 13, 14, 16, 18, 20, 24, 28] as $n) $sizes .= '<option value="' . $n . '">' . $n . '</option>';
    $sep = '<span class="rb-sep"></span>';
    return '<div class="ribbon toolbar" role="toolbar" aria-label="Pemformatan surat"><div class="rb-line">'
        . '<div class="rb-grp"><div class="rb-rows"><div class="rb-row">' . $b('undo', 'undo', 'Urungkan (Ctrl+Z)') . $b('redo', 'redo', 'Ulangi (Ctrl+Y)') . '</div></div><div class="rb-cap">Riwayat</div></div>'
        . '<div class="rb-grp"><div class="rb-rows">'
          . '<div class="rb-row"><select id="tb-font" title="Jenis huruf" style="width:148px"><option value="">Jenis huruf</option>' . $fonts . '</select><select id="tb-size" title="Ukuran huruf (pt)" style="width:64px"><option value="">pt</option>' . $sizes . '</select></div>'
          . '<div class="rb-row">' . $b('bold', 'bold', 'Tebal (Ctrl+B)') . $b('italic', 'italic', 'Miring (Ctrl+I)') . $b('underline', 'underline', 'Garis bawah (Ctrl+U)') . $b('strikeThrough', 'strike', 'Coret') . $sep
          . '<label class="tb-color" title="Warna huruf"><b>A</b><input type="color" id="tb-color" value="#111827" aria-label="Warna huruf"></label>'
          . '<label class="tb-color" title="Sorot teks">' . icon('highlight', 14) . '<input type="color" id="tb-highlight" value="#fff176" aria-label="Sorot teks"></label>'
          . $b('removeFormat', 'eraser', 'Hapus format') . '</div></div><div class="rb-cap">Huruf</div></div>'
        . '<div class="rb-grp"><div class="rb-rows">'
          . '<div class="rb-row">' . $b('insertUnorderedList', 'list', 'Daftar poin') . $b('insertOrderedList', 'olist', 'Daftar nomor') . $b('outdent', 'outdent', 'Kurangi indentasi') . $b('indent', 'indent', 'Tambah indentasi') . $sep
          . '<select id="tb-lineheight" title="Jarak antarbaris" style="width:92px"><option value="">Jarak baris</option><option value="1">1,0</option><option value="1.15">1,15</option><option value="1.5">1,5</option><option value="2">2,0</option></select></div>'
          . '<div class="rb-row">' . $b('justifyLeft', 'left', 'Rata kiri') . $b('justifyCenter', 'center', 'Rata tengah') . $b('justifyRight', 'right', 'Rata kanan') . $b('justifyFull', 'justify', 'Rata kiri-kanan') . '</div></div><div class="rb-cap">Paragraf</div></div>'
        . '</div><div class="rb-line rb-line2"><span class="rb-lab">Sisipkan</span>'
          . '<button type="button" class="tb" id="tb-table" title="Sisipkan tabel">' . icon('table', 16) . '<span>Tabel</span></button>'
          . '<button type="button" class="tb" id="tb-break" title="Mulai halaman baru">' . icon('pagebreak', 16) . '<span>Halaman baru</span></button>'
          . '<span class="rb-sep"></span><span class="rb-lab">Surat dinas</span>'
          . '<button type="button" class="tb" id="kop-add" title="Tambah logo ke kop surat">' . icon('image', 16) . '<span>Logo</span></button>'
          . '<button type="button" class="tb" id="tb-kop" title="Pasang ulang kop dari Profil Instansi">' . icon('building', 16) . '<span>Kop surat</span></button>'
          . '<button type="button" class="tb" id="tb-ttd" title="Sisipkan blok tanda tangan">' . icon('stamp', 16) . '<span>Tanda tangan</span></button>'
        . '</div></div>';
}
function editor_logo_pop(): string {
    return '<div class="logo-pop" id="logo-pop" hidden><b>Pilih logo</b><div class="logo-grid" id="logo-grid"><p class="hint" style="grid-column:1/-1">Memuat…</p></div>'
        . '<hr style="border:0;border-top:1px solid var(--line);margin:8px 0"><label class="lbl" style="font-size:12.5px">Unggah logo baru <small>(PNG/JPG, maks 2 MB)</small></label>'
        . '<input class="inp" id="logo-name" placeholder="Nama logo (opsional)" style="margin-bottom:6px"><input class="inp" type="file" id="logo-file" accept="image/png,image/jpeg,image/webp,image/gif"></div>';
}
function editor_logo_tools(): string {
    return '<div class="logo-tools" id="logo-tools" hidden><b>' . icon('image', 16) . ' Logo terpilih</b>'
        . '<label>Ukuran <span id="lg-size-v">92 px</span><input type="range" id="lg-size" min="30" max="220" value="92"></label>'
        . '<button type="button" class="btn btn-ghost btn-sm" id="lg-left">Kiri</button><button type="button" class="btn btn-ghost btn-sm" id="lg-right">Kanan</button><button type="button" class="btn btn-ghost btn-sm" id="lg-top">Rata atas</button>'
        . '<button type="button" class="btn btn-ghost btn-sm" id="lg-dup">' . icon('copy', 14) . ' Gandakan</button><button type="button" class="btn btn-ghost btn-sm" id="lg-del" style="color:var(--err)">' . icon('trash', 14) . ' Hapus</button>'
        . '<span class="hint" style="margin:0">Seret logo untuk memindah · tombol panah untuk geser halus</span></div>';
}
function editor_statusbar(): string {
    return '<div class="statusbar" id="statusbar"><span id="st-page">Halaman 1 dari 1</span><span class="st-dot">·</span><span id="st-words">0 kata</span><span class="spacer"></span>'
        . '<button type="button" class="tb" id="z-out" title="Perkecil" aria-label="Perkecil">' . icon('zoomout', 15) . '</button>'
        . '<input type="range" id="z-range" min="50" max="200" step="5" value="100" aria-label="Zoom">'
        . '<button type="button" class="tb" id="z-in" title="Perbesar" aria-label="Perbesar">' . icon('zoomin', 15) . '</button>'
        . '<b id="z-val">100%</b><button type="button" class="btn btn-ghost btn-sm" id="z-fit">Muat lebar</button></div>';
}

/* ===================== WEBSITE PUBLIK ===================== */
function pub_header(string $title, string $active = ''): void {
    $s = settings();
    echo head_common($title . ' · ' . ($s['singkatan'] ?? 'Satpol PP') . ' Kab. Majalengka', 'site.css');
    echo '<body class="site' . ($active === 'home' ? '' : ' site-inner') . '"><header class="nav-wrap" id="top"><div class="wrap nav">'
        . '<a class="logo" href="' . e(url('index.php')) . '"><img src="' . e(url('assets/img/logo.png')) . '" alt="Logo Satpol PP"><span><b>' . e($s['singkatan'] ?? 'Satpol PP') . ' Majalengka</b><small>' . e($s['motto'] ?? '') . '</small></span></a>'
        . '<input type="checkbox" id="nav-toggle" hidden><label for="nav-toggle" class="burger" aria-label="Menu">' . icon('menu', 22) . '</label><nav class="links">';
    $links = [['Beranda', 'index.php', 'home'], ['Profil', 'profil.php', 'profil'], ['Berita', 'berita.php', 'berita'], ['Kontak', 'kontak.php', 'kontak']];
    foreach ($links as [$l, $f, $k]) echo '<a href="' . e(url($f)) . '" class="' . ($active === $k ? 'on' : '') . '">' . e($l) . '</a>';
    echo '<a href="' . e(portal_home()) . '">Portal Terpadu</a>';
    echo '<a class="btn-login" href="' . e(url('login.php')) . '">' . icon('user', 16) . ' Masuk Pegawai</a></nav></div></header><main>';
}

/** Header halaman dalam website publik (seragam di semua halaman). $crumbs: [[label, file|null], ...] */
function crumbs_html(array $crumbs): string {
    $c = '<nav class="crumbs" aria-label="Jejak halaman"><a href="' . e(url('index.php')) . '">Beranda</a>';
    foreach ($crumbs as [$lab, $file]) {
        $c .= '<span class="sep">&rsaquo;</span>' . ($file ? '<a href="' . e(url($file)) . '">' . e($lab) . '</a>' : '<span aria-current="page">' . e(mb_strimwidth($lab, 0, 46, '…')) . '</span>');
    }
    return $c . '</nav>';
}
function pub_hero(string $title, string $desc = '', string $eyebrow = '', array $crumbs = [], string $meta = ''): void {
    echo '<section class="page-hero"><div class="wrap">' . crumbs_html($crumbs)
        . ($eyebrow !== '' ? '<span class="eyebrow">' . e($eyebrow) . '</span><br>' : '')
        . '<h1>' . e($title) . '</h1>' . ($desc !== '' ? '<p>' . e($desc) . '</p>' : '')
        . ($meta !== '' ? '<div class="meta">' . $meta . '</div>' : '') . '</div></section>';
}

function pub_footer(): void {
    $s = settings();
    echo '</main><footer class="foot"><div class="wrap foot-grid"><div><div class="foot-brand"><img src="' . e(url('assets/img/logo.png')) . '" alt=""><div><b>' . e($s['instansi_nama'] ?? '') . '</b><small>' . e($s['pemda'] ?? '') . '</small></div></div>'
        . '<p>' . e($s['motto'] ?? '') . ' &mdash; menegakkan peraturan daerah, menjaga ketertiban umum dan ketenteraman, serta melindungi masyarakat.</p></div>'
        . '<div><h4>Tautan</h4><a href="' . e(url('profil.php')) . '">Profil</a><a href="' . e(url('berita.php')) . '">Berita</a></div>'
        . '<div><h4>Kontak</h4><p>' . e($s['alamat'] ?? '') . '</p>'
        . (($s['telp'] ?? '') !== '' ? '<p>Telp: ' . e($s['telp']) . '</p>' : '') . (($s['email'] ?? '') !== '' ? '<p>' . e($s['email']) . '</p>' : '')
        . '<a href="' . e(url('kontak.php')) . '">Informasi kontak lengkap ' . icon('arrow', 14) . '</a></div></div>'
        . '<div class="foot-bar"><div class="wrap">&copy; ' . date('Y') . ' ' . e($s['instansi_nama'] ?? '') . ' ' . e($s['pemda'] ?? '') . ' &middot; ' . APP_NAME . '</div></div>'
        . '<script src="' . e(url('assets/js/site.js?v=' . APP_VERSION)) . '"></script></body></html>';
}
