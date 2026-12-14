<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_nav.php';

$unit = (string)($_POST['unit'] ?? $_GET['unit'] ?? 'satpolpp');
if (!in_array($unit, ['satpolpp', 'damkar'], true)) $unit = 'satpolpp';
$isSp = $unit === 'satpolpp';
$unitName = $isSp ? 'Satpol PP' : 'Pemadam Kebakaran';
$pdo = unit_pdo($unit);
$action = (string)($_GET['aksi'] ?? '');
$id = max(0, (int)($_GET['id'] ?? 0));
$errors = [];
$message = isset($_GET['tersimpan']) ? 'Berita berhasil disimpan.' : '';
$editing = null;
$flash = $_SESSION['portal_news_flash'] ?? null;
unset($_SESSION['portal_news_flash']);
if (is_array($flash)) {
    if (($flash['type'] ?? '') === 'error') $errors[] = (string)($flash['message'] ?? 'Perubahan belum dapat disimpan.');
    else $message = (string)($flash['message'] ?? 'Berita berhasil disimpan.');
}

function adm_news_slug(string $value): string {
    $value = trim($value);
    if (function_exists('iconv')) $value = (string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return substr(trim($value, '-') ?: 'berita-' . date('YmdHis'), 0, 160);
}
function adm_news_unique_slug(PDO $pdo, string $title, int $except = 0): string {
    $base = adm_news_slug($title); $slug = $base; $n = 2;
    while (true) {
        $st = $pdo->prepare('SELECT id FROM berita WHERE slug = ? AND id <> ? LIMIT 1');
        $st->execute([$slug, $except]);
        if (!$st->fetchColumn()) return $slug;
        $slug = $base . '-' . $n++;
    }
}
function adm_news_file_path(string $unit, string $stored): ?string {
    $stored = str_replace('\\', '/', trim($stored));
    if ($stored === '' || str_contains($stored, '..')) return null;
    $base = PORTAL_ROOT . '/' . $unit . ($unit === 'damkar' ? '/uploads/' : '/');
    $path = realpath($base . ltrim($stored, '/'));
    $realBase = realpath($base);
    if (!$path || !$realBase || !str_starts_with($path, $realBase . DIRECTORY_SEPARATOR) || !is_file($path)) return null;
    return $path;
}
function adm_news_delete_image(string $unit, ?string $stored): void {
    if (!$stored) return;
    $path = adm_news_file_path($unit, $stored);
    if ($path) @unlink($path);
}
function adm_news_store_image(string $unit, string $field): ?array {
    $upload = p_upload($field, $unit, 'uploads/berita', ['jpg', 'jpeg', 'png', 'webp'], 4);
    if (!$upload) return null;
    if ($unit === 'damkar') $upload['path'] = preg_replace('~^uploads/~', '', $upload['path']) ?: $upload['path'];
    return $upload;
}

if (!$pdo) {
    $errors[] = 'Database ' . $unitName . ' belum tersambung. Buka menu Cek & Perbaiki.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!p_csrf_ok()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.';
    } else {
        $do = (string)($_POST['do'] ?? 'simpan');
        try {
            if ($do === 'hapus') {
                $targetId = max(0, (int)($_POST['id'] ?? 0));
                $st = $pdo->prepare('SELECT * FROM berita WHERE id = ? LIMIT 1');
                $st->execute([$targetId]);
                $old = $st->fetch(PDO::FETCH_ASSOC);
                if ($old) {
                    // Pindah ke tempat sampah dulu; gambar tetap tersimpan sampai dihapus permanen.
                    if (!adm_sampah_masuk($unit, 'berita', (string)$old['judul'], $old)) throw new RuntimeException('Tempat sampah belum siap, berita tidak dihapus.');
                    $del = $pdo->prepare('DELETE FROM berita WHERE id = ?');
                    $del->execute([$targetId]);
                    portal_log('berita-hapus', $unit . ': ' . (string)$old['judul']);
                    $_SESSION['portal_news_flash'] = ['type' => 'success', 'message' => 'Berita “' . (string)$old['judul'] . '” dipindah ke Tempat sampah. Bisa dipulihkan dari menu Tempat sampah.'];
                }
                header('Location: ' . purl('admin/berita.php?unit=' . $unit)); exit;
            }

            $postId = max(0, (int)($_POST['id'] ?? 0));
            $old = null;
            if ($postId > 0) {
                $st = $pdo->prepare('SELECT * FROM berita WHERE id = ? LIMIT 1');
                $st->execute([$postId]);
                $old = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                if (!$old) throw new RuntimeException('Berita yang akan diubah tidak ditemukan.');
            }
            $judul = mb_substr(trim((string)($_POST['judul'] ?? '')), 0, 200);
            $kategori = mb_substr(trim((string)($_POST['kategori'] ?? 'Kegiatan')) ?: 'Kegiatan', 0, 50);
            $ringkasan = mb_substr(trim((string)($_POST['ringkasan'] ?? '')), 0, 400);
            $tanggal = trim((string)($_POST['tanggal'] ?? date('Y-m-d')));
            $isiRaw = (string)($_POST['isi'] ?? '');
            $isi = p_clean_html($isiRaw);
            $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($isiRaw)) ?? '');
            $published = isset($_POST['publish']) ? 1 : 0;
            if ($judul === '') throw new RuntimeException('Judul berita wajib diisi.');
            if ($plain === '') throw new RuntimeException('Isi berita wajib diisi.');
            $dateCheck = DateTime::createFromFormat('!Y-m-d', $tanggal);
            if (!$dateCheck || $dateCheck->format('Y-m-d') !== $tanggal) throw new RuntimeException('Tanggal berita tidak valid.');
            if ($ringkasan === '') $ringkasan = mb_substr(trim(preg_replace('/\s+/u', ' ', $plain) ?? ''), 0, 220);

            $slug = $old ? (string)$old['slug'] : adm_news_unique_slug($pdo, $judul);
            $image = adm_news_store_image($unit, 'gambar');
            $gambar = $image['path'] ?? (string)($old['gambar'] ?? '');

            if ($isSp) {
                $data = [
                    'judul' => $judul, 'slug' => $slug, 'ringkasan' => $ringkasan, 'isi' => $isi,
                    'gambar' => $gambar !== '' ? $gambar : null, 'publish' => $published,
                    'tanggal' => $tanggal, 'penulis' => (int)($admin['satpol_id'] ?? $admin['id'] ?? 0),
                ];
            } else {
                $data = [
                    'judul' => $judul, 'slug' => $slug, 'kategori' => $kategori, 'ringkasan' => $ringkasan,
                    'isi' => $isi, 'gambar' => $gambar !== '' ? $gambar : null,
                    'status' => $published ? 'terbit' : 'draft', 'penulis' => mb_substr((string)($admin['nama'] ?? 'Administrator'), 0, 100),
                    'created_at' => $tanggal . ' ' . date('H:i:s'),
                ];
            }

            if ($old) {
                $sets = implode(', ', array_map(static fn($key) => '`' . $key . '` = ?', array_keys($data)));
                $st = $pdo->prepare('UPDATE berita SET ' . $sets . ' WHERE id = ?');
                $st->execute([...array_values($data), $postId]);
                portal_log('berita-ubah', $unit . ': ' . $judul);
                if ($image && !empty($old['gambar'])) adm_news_delete_image($unit, (string)$old['gambar']);
            } else {
                if ($isSp) $data['created_at'] = date('Y-m-d H:i:s');
                $cols = array_keys($data);
                $quoted = implode(', ', array_map(static fn($key) => '`' . $key . '`', $cols));
                $marks = implode(', ', array_fill(0, count($cols), '?'));
                $st = $pdo->prepare('INSERT INTO berita (' . $quoted . ') VALUES (' . $marks . ')');
                $st->execute(array_values($data));
                portal_log('berita-tambah', $unit . ': ' . $judul);
                $postId = (int)$pdo->lastInsertId();
            }
            $_SESSION['portal_news_flash'] = ['type' => 'success', 'message' => $published ? 'Berita disimpan dan diterbitkan.' : 'Berita disimpan sebagai draf.'];
            header('Location: ' . purl('admin/berita.php?unit=' . $unit)); exit;
        } catch (Throwable $e) {
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Berita belum dapat disimpan. Periksa database dan folder uploads/berita.';
            $action = 'baru'; $id = max(0, (int)($_POST['id'] ?? 0));
        }
    }
}

if ($pdo && $id > 0 && in_array($action, ['ubah', 'baru'], true)) {
    try {
        $st = $pdo->prepare('SELECT * FROM berita WHERE id = ? LIMIT 1'); $st->execute([$id]);
        $editing = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$editing) $errors[] = 'Berita tidak ditemukan.';
    } catch (Throwable $e) { $errors[] = 'Data berita tidak dapat dibaca.'; }
}
$isForm = in_array($action, ['baru', 'ubah'], true);
if ($isForm) {
    $v = array_merge(['judul'=>'','kategori'=>'Kegiatan','ringkasan'=>'','isi'=>'','gambar'=>'','tanggal'=>date('Y-m-d'),'publish'=>1,'status'=>'terbit'], $editing ?: []);
    if (!$isSp && !empty($v['created_at'])) $v['tanggal'] = substr((string)$v['created_at'], 0, 10);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {
        foreach (['judul','kategori','ringkasan','isi','tanggal'] as $key) if (isset($_POST[$key])) $v[$key] = (string)$_POST[$key];
        $v['publish'] = isset($_POST['publish']) ? 1 : 0;
    }
    $isPublished = $isSp ? (int)($v['publish'] ?? 1) === 1 : (string)($v['status'] ?? 'terbit') === 'terbit';
    $coverUrl = !empty($v['gambar']) ? p_img($unit, (string)$v['gambar']) : '';
    ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title><?= $id ? 'Ubah berita' : 'Tulis berita' ?> · Majalengka</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6"><link rel="stylesheet" href="<?= e(purl('admin/assets/berita-editor.css')) ?>?v=1">
</head><body class="portal-admin news-admin">
<?php adm_topbar($admin, 'berita'); ?>
<main class="admin-main news-main">
  <div class="news-topline"><a class="news-back" href="<?= e(purl('admin/berita.php?unit=' . $unit)) ?>">← Daftar berita</a><span class="news-save-state" id="saveState"><i></i> Siap menulis</span></div>
  <section class="news-welcome"><div><span class="eyebrow">Ruang redaksi terpadu · <?= e($unitName) ?></span><h1><?= $id ? 'Ubah berita' : 'Tulis berita baru' ?></h1><p>Editor berita satu portal. Artikel terbit di website Satpol PP &amp; Damkar Majalengka, bukan panel website unit terpisah.</p></div>
    <label class="news-unit-switch" for="unitSwitch"><span>Unit berita</span><select id="unitSwitch" aria-label="Pilih unit berita"><option value="satpolpp" <?= $isSp?'selected':'' ?>>Satpol PP</option><option value="damkar" <?= !$isSp?'selected':'' ?>>Damkar</option></select></label></section>
  <?php if ($message): ?><div class="admin-alert success"><?= e($message) ?></div><?php endif; ?><?php foreach ($errors as $error): ?><div class="admin-alert error"><?= e($error) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" id="newsForm" class="news-editor-layout">
    <?= p_csrf_field() ?><input type="hidden" name="unit" value="<?= e($unit) ?>"><input type="hidden" name="do" value="simpan"><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="isi" id="newsHtml">
    <section class="news-editor-main">
      <div class="news-title-card"><label for="newsTitle">Judul berita</label><input id="newsTitle" name="judul" maxlength="200" required value="<?= e($v['judul']) ?>" placeholder="Tulis judul berita yang jelas dan informatif"><div class="news-title-meta"><span id="titleCount">0 / 200</span><span>Judul akan menjadi judul utama artikel publik.</span></div></div>
      <div class="word-ribbon">
        <div class="word-ribbon-head"><div class="word-mark">W</div><div><b>Editor Berita Majalengka</b><small>Pengolah naskah kaya · kompatibel dengan HTML aman</small></div><div class="word-ribbon-tabs" role="tablist" aria-label="Kelompok alat editor"><button type="button" class="active" data-tab="home">Beranda</button><button type="button" data-tab="insert">Sisipkan</button><button type="button" data-tab="review">Tinjau</button><button type="button" data-tab="view">Tampilan</button></div></div>
        <div class="ribbon-panel active" data-panel="home">
          <div class="ribbon-group"><div class="ribbon-actions"><button type="button" data-cmd="undo" title="Urungkan">↶</button><button type="button" data-cmd="redo" title="Ulangi">↷</button><button type="button" data-cmd="removeFormat" title="Hapus format">Tx</button></div><small>Papan klip</small></div>
          <div class="ribbon-group wide"><div class="ribbon-actions"><select id="fontName" aria-label="Jenis huruf"><option>Arial</option><option>Calibri</option><option>Georgia</option><option>Tahoma</option><option>Times New Roman</option><option>Verdana</option></select><select id="fontSize" aria-label="Ukuran huruf"><option value="2">10</option><option value="3" selected>12</option><option value="4">14</option><option value="5">18</option><option value="6">24</option><option value="7">36</option></select><button type="button" data-cmd="bold"><b>B</b></button><button type="button" data-cmd="italic"><i>I</i></button><button type="button" data-cmd="underline"><u>U</u></button><button type="button" data-cmd="strikeThrough"><s>S</s></button><label class="color-tool" title="Warna teks">A<input type="color" id="textColor" value="#172033"></label><label class="color-tool marker" title="Warna sorotan">▰<input type="color" id="highlightColor" value="#fff29a"></label></div><small>Huruf</small></div>
          <div class="ribbon-group"><div class="ribbon-actions"><button type="button" data-cmd="justifyLeft" title="Rata kiri">☰</button><button type="button" data-cmd="justifyCenter" title="Rata tengah">≡</button><button type="button" data-cmd="justifyRight" title="Rata kanan">☷</button><button type="button" data-cmd="justifyFull" title="Rata kiri-kanan">▤</button><button type="button" data-cmd="insertUnorderedList" title="Daftar poin">•≡</button><button type="button" data-cmd="insertOrderedList" title="Daftar angka">1≡</button><button type="button" data-cmd="outdent" title="Kurangi inden">⇤</button><button type="button" data-cmd="indent" title="Tambah inden">⇥</button></div><small>Paragraf</small></div>
          <div class="ribbon-group"><div class="ribbon-actions"><select id="blockFormat" aria-label="Gaya paragraf"><option value="p">Normal</option><option value="h2">Judul 1</option><option value="h3">Judul 2</option><option value="h4">Judul 3</option><option value="blockquote">Kutipan</option></select></div><small>Gaya</small></div>
        </div>
        <div class="ribbon-panel" data-panel="insert"><div class="ribbon-group"><div class="ribbon-actions"><button type="button" id="insertLink">↗ Tautan</button><button type="button" id="insertImage">▧ Gambar</button><button type="button" id="insertTable">▦ Tabel</button><button type="button" data-cmd="insertHorizontalRule">― Garis</button></div><small>Sisipkan</small></div><div class="ribbon-group"><div class="ribbon-actions"><button type="button" id="insertDate">Tanggal</button><button type="button" id="insertQuote">❝ Kutipan</button></div><small>Elemen</small></div></div>
        <div class="ribbon-panel" data-panel="review"><div class="ribbon-group"><div class="ribbon-actions"><button type="button" id="findReplace">Cari / Ganti</button><button type="button" id="countWords">Hitung kata</button><button type="button" id="clearFormatting">Hapus format</button></div><small>Tinjau naskah</small></div><div class="ribbon-stats"><span><b id="wordCount">0</b> kata</span><span><b id="charCount">0</b> karakter</span><span><b id="readTime">1</b> menit baca</span></div></div>
        <div class="ribbon-panel" data-panel="view"><div class="ribbon-group"><div class="ribbon-actions"><button type="button" id="toggleSource">&lt;/&gt; HTML</button><button type="button" id="toggleFullscreen">⛶ Layar penuh</button><button type="button" id="previewNews">Pratinjau</button></div><small>Tampilan</small></div><div class="ribbon-group"><div class="ribbon-actions"><span class="zoom-label">Kanvas berita · A4 nyaman dibaca</span></div><small>Dokumen</small></div></div>
        <input type="file" id="bodyImage" accept="image/jpeg,image/png,image/webp" hidden>
      </div>
      <div class="editor-workspace" id="editorWorkspace"><div class="editor-page-wrap"><div class="editor-page"><div id="newsEditor" class="news-canvas" contenteditable="true" spellcheck="true" aria-label="Isi berita" data-placeholder="Mulai tulis berita di sini. Gunakan toolbar untuk judul, paragraf, tabel, gambar, tautan, daftar, dan format teks."><?= p_clean_html((string)$v['isi']) ?></div><textarea id="sourceEditor" class="source-editor" spellcheck="false" aria-label="Kode HTML berita" hidden></textarea></div></div><div class="editor-foot"><span>Gunakan Ctrl+B untuk tebal, Ctrl+I untuk miring, Ctrl+K untuk tautan.</span><span id="editorHint">Autosinkron saat disimpan</span></div></div>
    </section>
    <aside class="news-editor-side">
      <section class="side-card publish-card"><div class="side-card-head"><span>Publikasi</span><span class="publish-dot <?= $isPublished?'on':'' ?>" id="publishDot"></span></div><label class="publish-toggle"><input type="checkbox" name="publish" id="publishCheck" value="1" <?= $isPublished?'checked':'' ?>><span class="toggle-ui"></span><span><b id="publishLabel"><?= $isPublished?'Terbitkan berita':'Simpan sebagai draf' ?></b><small id="publishHelp"><?= $isPublished?'Berita tampil di website publik.':'Berita hanya terlihat oleh admin.' ?></small></span></label><div class="side-actions"><button class="primary-save" type="submit" name="submitMode" value="save">Simpan berita</button><button class="secondary-save" type="button" id="previewSide">Pratinjau</button></div></section>
      <section class="side-card"><div class="side-card-head"><span>Detail berita</span></div><label class="side-label" for="newsCategory">Kategori</label><select id="newsCategory" name="kategori"><option <?= ($v['kategori']??'')==='Kegiatan'?'selected':'' ?>>Kegiatan</option><option <?= ($v['kategori']??'')==='Pengumuman'?'selected':'' ?>>Pengumuman</option><option <?= ($v['kategori']??'')==='Edukasi'?'selected':'' ?>>Edukasi</option><option <?= ($v['kategori']??'')==='Informasi'?'selected':'' ?>>Informasi</option><option <?= ($v['kategori']??'')==='Layanan'?'selected':'' ?>>Layanan</option></select><label class="side-label" for="newsDate">Tanggal publikasi</label><input type="date" id="newsDate" name="tanggal" value="<?= e((string)($v['tanggal'] ?? date('Y-m-d'))) ?>"><label class="side-label" for="newsSummary">Ringkasan</label><textarea id="newsSummary" name="ringkasan" maxlength="400" rows="4" placeholder="Ringkasan singkat untuk kartu berita..."><?= e((string)$v['ringkasan']) ?></textarea><div class="field-meter"><span id="summaryCount">0 / 400</span><small>Ditampilkan pada daftar berita.</small></div></section>
      <section class="side-card"><div class="side-card-head"><span>Gambar utama</span><span class="image-spec">JPG / PNG / WebP</span></div><label class="cover-upload" for="coverImage"><input id="coverImage" type="file" name="gambar" accept="image/jpeg,image/png,image/webp"><span class="cover-preview" id="coverPreview"><?php if ($coverUrl): ?><img src="<?= e($coverUrl) ?>" alt="Gambar utama berita"><?php else: ?><span>＋</span><small>Unggah gambar sampul</small><?php endif; ?></span></label><small class="side-hint">Maksimal 4 MB. Gambar tampil pada daftar dan halaman artikel.</small></section>
      <section class="side-card side-checklist"><div class="side-card-head"><span>Sebelum terbit</span></div><ul><li>Judul jelas dan tidak terlalu panjang.</li><li>Isi memuat informasi utama kegiatan.</li><li>Foto tidak buram dan sesuai konteks.</li><li>Periksa nama, tanggal, dan lokasi.</li></ul></section>
      <?php if ($id): ?><section class="side-card danger-card"><div class="side-card-head"><span>Hapus berita</span></div><p>Hapus berita ini dari arsip portal. Tindakan tidak dapat dibatalkan.</p><button type="button" class="delete-news" id="deleteNews">Hapus berita</button></section><?php endif; ?>
    </aside>
  </form>
  <?php if ($id): ?><form method="post" id="deleteForm" class="delete-form" action="<?= e(purl('admin/berita.php?unit=' . $unit)) ?>"><?= p_csrf_field() ?><input type="hidden" name="unit" value="<?= e($unit) ?>"><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= (int)$id ?>"></form><?php endif; ?>
  <dialog id="previewDialog" class="preview-dialog"><div class="preview-dialog-head"><b>Pratinjau artikel</b><button type="button" id="closePreview">Tutup</button></div><iframe title="Pratinjau artikel" id="previewFrame" sandbox=""></iframe></dialog>
  <footer class="admin-footer">Semua berita dikelola dalam satu portal. Artikel terbit di <?= e(purl('berita.php')) ?>.</footer>
</main>
<script>window.PORTAL_NEWS_EDITOR = <?= json_encode(['unit'=>$unit,'csrf'=>p_csrf(),'imageEndpoint'=>purl('admin/berita-image.php'),'portalUrl'=>purl('berita.php'),'coverUrl'=>$coverUrl], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(purl('admin/assets/berita-editor.js')) ?>?v=1" defer></script>
</body></html><?php
    exit;
}

$rows = [];
if ($pdo) {
    try {
        if ($isSp) $rows = $pdo->query('SELECT id,judul,slug,ringkasan,gambar,tanggal,publish AS published,0 AS views FROM berita ORDER BY COALESCE(tanggal,created_at) DESC,id DESC')->fetchAll(PDO::FETCH_ASSOC);
        else $rows = $pdo->query("SELECT id,judul,slug,ringkasan,kategori,gambar,created_at AS tanggal,(status='terbit') AS published,views FROM berita ORDER BY created_at DESC,id DESC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { $errors[] = 'Daftar berita belum dapat dibaca. Pastikan tabel berita tersedia.'; }
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225"><title>Ruang Redaksi · Majalengka</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6"><link rel="stylesheet" href="<?= e(purl('admin/assets/berita-editor.css')) ?>?v=1"></head>
<body class="portal-admin news-admin"><?php adm_topbar($admin, 'berita'); ?><main class="admin-main news-main">
  <section class="news-welcome"><div><span class="eyebrow">Pusat publikasi terpadu</span><h1>Ruang redaksi Majalengka.</h1><p>Buat, ubah, atur tanggal, simpan draf, dan terbitkan berita Satpol PP maupun Damkar dari satu halaman admin.</p></div><a class="primary-save new-article" href="<?= e(purl('admin/berita.php?aksi=baru&unit=' . $unit)) ?>">＋ Tulis berita baru</a></section>
  <?php if ($message): ?><div class="admin-alert success"><?= e($message) ?></div><?php endif; ?><?php foreach ($errors as $error): ?><div class="admin-alert error"><?= e($error) ?></div><?php endforeach; ?>
  <nav class="news-unit-tabs" aria-label="Filter unit berita"><a class="<?= $isSp?'active':'' ?>" href="<?= e(purl('admin/berita.php?unit=satpolpp')) ?>"><span class="unit-mark sp">SP</span><span><b>Satpol PP</b><small>Berita dan pengumuman</small></span></a><a class="<?= !$isSp?'active':'' ?>" href="<?= e(purl('admin/berita.php?unit=damkar')) ?>"><span class="unit-mark dk">DK</span><span><b>Damkar</b><small>Kegiatan dan informasi</small></span></a></nav>
  <section class="news-list-toolbar"><div><b><?= count($rows) ?> berita <?= e($unitName) ?></b><small><?= count(array_filter($rows, static fn($r)=>(int)$r['published']===1)) ?> diterbitkan · <?= count(array_filter($rows, static fn($r)=>(int)$r['published']!==1)) ?> draf</small></div><input type="search" id="newsSearch" placeholder="Cari judul berita..."></section>
  <?php if (!$rows): ?><section class="news-empty-admin"><div class="empty-news-icon">✎</div><h2>Belum ada berita</h2><p>Mulai publikasi pertama untuk <?= e($unitName) ?>. Naskah dapat disimpan sebagai draf sebelum diterbitkan.</p><a class="primary-save" href="<?= e(purl('admin/berita.php?aksi=baru&unit=' . $unit)) ?>">Tulis berita pertama</a></section>
  <?php else: ?><section class="news-admin-table-wrap"><table class="news-admin-table"><thead><tr><th>Artikel</th><th>Tanggal</th><th>Status</th><th>Dibaca</th><th>Aksi</th></tr></thead><tbody id="newsRows">
  <?php foreach ($rows as $r): $img = $r['gambar'] ? p_img($unit, (string)$r['gambar']) : ''; ?><tr data-title="<?= e(mb_strtolower((string)$r['judul'])) ?>"><td><div class="article-cell"><?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="article-placeholder">📰</span><?php endif; ?><span><b><?= e($r['judul']) ?></b><small><?= e($r['ringkasan'] ?: 'Belum ada ringkasan') ?></small></span></div></td><td><?= e(p_tgl((string)$r['tanggal'])) ?></td><td><span class="news-status <?= (int)$r['published']===1?'published':'draft' ?>"><?= (int)$r['published']===1?'Terbit':'Draf' ?></span></td><td><?= number_format((int)$r['views'],0,',','.') ?></td><td><div class="article-actions"><a href="<?= e(purl('admin/berita.php?aksi=ubah&unit='.$unit.'&id='.(int)$r['id'])) ?>" title="Ubah berita">Ubah</a><a href="<?= e(purl('berita.php?u='.$unit.'&s='.rawurlencode((string)$r['slug']))) ?>" target="_blank" rel="noopener" title="Pratinjau artikel">Lihat</a></div></td></tr><?php endforeach; ?>
  </tbody></table></section><?php endif; ?>
  <footer class="admin-footer">Tautan publik tetap berada pada website utama Satpol PP &amp; Damkar Kabupaten Majalengka.</footer>
</main><script>
(function(){var sw=document.getElementById('newsSearch'),rows=[].slice.call(document.querySelectorAll('#newsRows tr'));if(sw)sw.addEventListener('input',function(){var q=sw.value.trim().toLowerCase();rows.forEach(function(r){r.hidden=q!==''&&r.getAttribute('data-title').indexOf(q)===-1;});});})();
</script></body></html>
