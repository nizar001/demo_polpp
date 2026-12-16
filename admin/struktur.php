<?php
declare(strict_types=1);
/**
 * Editor bagan struktur organisasi GABUNGAN Satpol PP dan Damkar.
 * Kelas (kotak) bisa ditambah, diubah, dipindah, diubah ukurannya, dihapus; garis dapat dihubungkan.
 * Tanpa foto: hanya jabatan, nama, dan keterangan.
 */
require __DIR__ . '/auth.php';
$admin = portal_admin_require();
require_once __DIR__ . '/_nav.php';
require_once __DIR__ . '/../portal/bagan.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $balas = static function (int $kode, array $isi): void {
        http_response_code($kode);
        echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    };
    if (!p_csrf_ok()) $balas(419, ['ok' => false, 'pesan' => 'Sesi formulir berakhir. Muat ulang halaman, lalu simpan lagi.']);
    $raw = json_decode((string)($_POST['data'] ?? ''), true);
    if (!is_array($raw)) $balas(400, ['ok' => false, 'pesan' => 'Data bagan tidak terbaca. Coba simpan ulang.']);
    $bersih = bagan_bersihkan($raw);
    if (!$bersih['node']) $balas(422, ['ok' => false, 'pesan' => 'Bagan kosong. Tambahkan minimal satu kelas sebelum menyimpan.']);
    $gagal = bagan_simpan($bersih);
    if ($gagal !== '') $balas(500, ['ok' => false, 'pesan' => $gagal]);
    $balas(200, ['ok' => true, 'pesan' => 'Bagan tersimpan dan sudah tampil di website.', 'data' => $bersih, 'waktu' => date('H:i')]);
}

$data = bagan_data();
$boot = json_encode([
    'data' => $data,
    'def' => bagan_default(),
    'orang' => array_map(static fn($o) => ['v' => $o['unit'] . ':' . $o['id'], 't' => $o['nama'] . ' (' . ($o['unit'] === 'damkar' ? 'Damkar' : 'Satpol PP') . ')'], bagan_orang_lengkap()),
    'csrf' => p_csrf(),
    'simpan' => purl('admin/struktur.php'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
?><!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#071225">
<title>Struktur organisasi gabungan · Administrator Website</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(purl('admin/assets/admin.css')) ?>?v=6">
<link rel="stylesheet" href="<?= e(purl('assets/bagan.css')) ?>?v=1">
<link rel="stylesheet" href="<?= e(purl('admin/assets/bagan-editor.css')) ?>?v=1">
</head><body class="portal-admin bge-page">
<?php adm_topbar($admin, 'struktur'); ?>
<main class="admin-main bge-main">
  <header class="bge-head">
    <div>
      <h1>Struktur organisasi</h1>
      <p>Satu bagan untuk Satpol PP dan Damkar. Geser kotak untuk mengatur letak, pilih kotak untuk mengubah nama dan jabatan.</p>
    </div>
    <div class="bge-head-act">
      <span class="bge-state" id="bgeState" data-s="ok">Tersimpan</span>
      <button type="button" class="bge-ib" data-act="undo" title="Urungkan (Ctrl+Z)" aria-label="Urungkan" disabled><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg></button>
      <button type="button" class="bge-ib" data-act="redo" title="Ulangi (Ctrl+Y)" aria-label="Ulangi" disabled><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 14l5-5-5-5"/><path d="M20 9H10a6 6 0 0 0 0 12h3"/></svg></button>
      <a class="bge-btn ghost" href="<?= e(purl('struktur.php#bagan')) ?>" target="_blank" rel="noopener">Lihat di website</a>
      <button type="button" class="bge-btn" data-act="save">Simpan bagan</button>
    </div>
  </header>

  <div class="bge" id="bge">
    <div class="bge-bar" role="toolbar" aria-label="Alat bagan">
      <div class="bge-grp">
        <label class="sr" for="bgeNewType">Jenis kelas baru</label>
        <select id="bgeNewType" class="bge-sel"></select>
        <button type="button" class="bge-btn sm" data-act="add">Tambah kelas</button>
      </div>
      <div class="bge-grp">
        <button type="button" class="bge-tg" data-act="connect" aria-pressed="false" title="Klik kotak asal lalu kotak tujuan (C)">Hubungkan garis</button>
        <label class="sr" for="bgeLineType">Jenis garis baru</label>
        <select id="bgeLineType" class="bge-sel"></select>
      </div>
      <div class="bge-grp">
        <button type="button" class="bge-ib" data-act="zout" aria-label="Perkecil">−</button>
        <button type="button" class="bge-zv" data-act="zfit" id="bgeZoom" title="Paskan ke layar (0)">100%</button>
        <button type="button" class="bge-ib" data-act="zin" aria-label="Perbesar">+</button>
        <button type="button" class="bge-tg" data-act="grid" aria-pressed="true">Kisi</button>
      </div>
      <p class="bge-hint" id="bgeHint">Seret kotak untuk memindah. Shift+klik memilih beberapa. Alt saat menyeret mematikan kisi.</p>
    </div>

    <div class="bge-body">
      <div class="bge-view grid" id="bgeView" tabindex="0" aria-label="Kanvas bagan">
        <div class="bge-size" id="bgeSize"><div class="bg-stage bge-stage" id="bgeStage"></div></div>
      </div>

      <aside class="bge-panel" aria-label="Panel pengaturan bagan">
        <div class="bge-tabs" role="tablist">
          <button type="button" role="tab" aria-selected="true" data-tab="prop">Properti</button>
          <button type="button" role="tab" aria-selected="false" data-tab="list">Daftar kelas <span id="bgeCount"></span></button>
          <button type="button" role="tab" aria-selected="false" data-tab="set">Pengaturan</button>
        </div>
        <div class="bge-pane" data-pane="prop" id="bgeProp"></div>
        <div class="bge-pane" data-pane="list" hidden>
          <form class="bge-addform" id="bgeAddForm" autocomplete="off">
            <b>Kelas baru</b>
            <input name="jabatan" placeholder="Jabatan, misalnya Seksi Operasi" required maxlength="200">
            <input name="nama" placeholder="Nama pejabat (boleh kosong)" maxlength="160">
            <div class="bge-row2"><select name="tipe" class="bge-sel" aria-label="Jenis kelas"></select><select name="atasan" class="bge-sel" aria-label="Atasan langsung"></select></div>
            <button type="submit" class="bge-btn sm">Tambah ke bagan</button>
          </form>
          <div class="bge-filter"><input type="search" id="bgeSearch" placeholder="Cari jabatan atau nama" aria-label="Cari kelas"><select id="bgeFilter" class="bge-sel" aria-label="Saring jenis"></select></div>
          <div class="bge-list" id="bgeList"></div>
        </div>
        <div class="bge-pane" data-pane="set" id="bgeSet" hidden></div>
      </aside>
    </div>
  </div>
  <div class="bge-toast" id="bgeToast" role="status" aria-live="polite"></div>
  <input type="file" id="bgeImport" accept="application/json,.json" hidden>
</main>
<script type="application/json" id="bgeBoot"><?= $boot ?></script>
<script src="<?= e(purl('assets/bagan.js')) ?>?v=1"></script>
<script src="<?= e(purl('admin/assets/bagan-editor.js')) ?>?v=1"></script>
</body></html>
