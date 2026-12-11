<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

$d = p_data(); $sp = $d['sp']; $dk = $d['dk']; $lm = $d['linmas'];
// Jaga agar bagian Tupoksi tetap tampil meskipun pengaturan instansi belum diisi.
if (trim((string)($sp['tupoksi'] ?? '')) === '') {
    $sp['tupoksi'] = "Menegakkan Peraturan Daerah dan Peraturan Kepala Daerah.\nMenyelenggarakan ketertiban umum dan ketenteraman masyarakat.\nMenyelenggarakan pelindungan masyarakat.";
}
if (trim((string)($dk['tugas'] ?? '')) === '') {
    $dk['tugas'] = "Melaksanakan pencegahan dan kesiapsiagaan terhadap bahaya kebakaran.\nMelaksanakan operasi pemadaman dan penanganan kebakaran.\nMelaksanakan penyelamatan, evakuasi, dan penanganan keadaan darurat sesuai kewenangan.";
}

/* ---------- Data personel kedua unit, dipilah: pimpinan / pejabat struktural / personel ---------- */
$rxPimpinan   = '/^\s*(kepala\s+(satuan|satpol|badan|dinas)|plt\.?\s*kepala|plh\.?\s*kepala|sekretaris|wakil\s+kepala)/iu';
$rxStruktural = '/^\s*(kepala|kabid|kasi|kasubag|kasubbag|koordinator|komandan\s+(regu|pleton)|plt|plh)/iu';

function org_orang(string $unit, array $r): array {
    return [
        'nama' => (string)$r['nama'], 'jabatan' => trim((string)($r['jabatan'] ?? '')), 'bidang' => trim((string)($r['bidang'] ?? '')),
        'pangkat' => trim((string)($r['pangkat'] ?? '')), 'foto' => p_foto($unit, $r['foto'] ?? ''), 'unit' => $unit,
    ];
}
function org_inisial(string $n): string {
    $n = preg_replace('/\b(Drs?|Ir|H|Hj)\.?(?=\s)/u', '', $n) ?? $n;
    $n = explode(',', $n)[0];
    $w = preg_split('/[\s.]+/', trim($n), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return mb_strtoupper(mb_substr($w[0] ?? '?', 0, 1) . (isset($w[1]) ? mb_substr($w[1], 0, 1) : ''));
}

$org = ['satpolpp' => ['pimpinan' => [], 'struktural' => [], 'personel' => []], 'damkar' => ['pimpinan' => [], 'struktural' => [], 'personel' => []]];

foreach (unit_rows('satpolpp', 'SELECT nama, jabatan, bidang, pangkat, foto FROM personel WHERE aktif = 1 AND tampil = 1 ORDER BY urutan, id') as $r) {
    $o = org_orang('satpolpp', $r);
    if (preg_match($rxPimpinan, $o['jabatan'])) $org['satpolpp']['pimpinan'][] = $o;
    elseif (preg_match($rxStruktural, $o['jabatan'])) $org['satpolpp']['struktural'][] = $o;
    else $org['satpolpp']['personel'][] = $o;
}
// Bila belum ada pimpinan di data personel, pakai pejabat penandatangan pada Pengaturan Satpol PP.
$pj = trim((string)($sp['pejabat_nama'] ?? ''));
if (!$org['satpolpp']['pimpinan'] && $pj !== '' && stripos($pj, 'NAMA KEPALA') === false) {
    $org['satpolpp']['pimpinan'][] = ['nama' => $pj, 'jabatan' => trim((string)($sp['pejabat_jabatan'] ?? 'Kepala Satpol PP')), 'bidang' => '', 'pangkat' => trim((string)($sp['pejabat_pangkat'] ?? '')), 'foto' => '', 'unit' => 'satpolpp'];
}
foreach (unit_rows('damkar', 'SELECT nama, jabatan, kategori, pangkat, foto FROM personel WHERE tampil = 1 ORDER BY urut, id') as $r) {
    $o = org_orang('damkar', $r);
    $k = (string)$r['kategori'];
    if ($k === 'pimpinan') $org['damkar']['pimpinan'][] = $o;
    elseif ($k === 'struktural') $org['damkar']['struktural'][] = $o;
    else $org['damkar']['personel'][] = $o;
}
$adaOrang = false;
foreach ($org as $u) foreach ($u as $g) if ($g) $adaOrang = true;

/* Satpol PP: kelompokkan personel per bidang */
$spBidang = [];
foreach ($org['satpolpp']['personel'] as $o) $spBidang[$o['bidang'] !== '' ? $o['bidang'] : 'Anggota Satpol PP'][] = $o;

/* Susunan bidang Satpol PP (ringkasan) */
$spUnsur = [
    ['Sekretariat', ['Sub Bagian Umum dan Kepegawaian', 'Sub Bagian Keuangan', 'Kelompok Jabatan Fungsional']],
    ['Bidang Penegakan Perundang-undangan Daerah', ['Seksi Penyelidikan dan Penyidikan', 'Seksi Penindakan']],
    ['Bidang Ketertiban Umum dan Ketenteraman Masyarakat', ['Seksi Operasi dan Pengendalian', 'Seksi Kerja Sama']],
    ['Bidang Perlindungan Masyarakat dan SDM Aparatur', ['Seksi Perlindungan Masyarakat', 'Seksi Pembinaan dan Pengembangan SDM Aparatur']],
];

/* ---------- Komponen tampilan ---------- */
$kartuOrang = static function (array $o, bool $lead = false): string {
    $ph = $o['foto'] !== '' ? '<img class="ph" src="' . e($o['foto']) . '" alt="Foto ' . e($o['nama']) . '" loading="lazy" width="56" height="56">' : '<div class="ph" aria-hidden="true">' . e(org_inisial($o['nama'])) . '</div>';
    $sub = $o['jabatan'] !== '' ? $o['jabatan'] : 'Personel ' . UNIT_INFO[$o['unit']]['pendek'];
    $ext = $o['pangkat'] !== '' ? '<span>' . e($o['pangkat']) . '</span>' : '';
    return '<div class="person' . ($lead ? ' lead' : '') . '">' . $ph . '<div><b>' . e($o['nama']) . '</b><span>' . e($sub) . '</span>' . ($lead ? $ext : '') . '</div></div>';
};
$daftar = static function (string $judul, array $arr, callable $k, bool $lead = false): void {
    if (!$arr) return;
    echo '<div class="grp"><h4>' . e($judul) . ' <span style="font-weight:500;letter-spacing:0;text-transform:none">(' . count($arr) . ')</span></h4><div class="people">';
    foreach ($arr as $o) echo $k($o, $lead);
    echo '</div></div>';
};
$vmBlok = static function (string $cls, string $judul, string $logo, array $s, string $tugasKey): void {
    $misi = p_lines($s['misi'] ?? ''); $tugasRaw = $s[$tugasKey] ?? ''; $tugas = is_array($tugasRaw) ? $tugasRaw : p_lines((string)$tugasRaw);
    $sej = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim((string)($s['sejarah'] ?? ''))) ?: []), 'strlen'));
    ?>
    <article class="panel <?= $cls ?>" id="<?= $cls === 'sp' ? 'satpolpp' : ($cls === 'dk' ? 'damkar' : 'linmas') ?>">
      <div class="uh"><img src="<?= e(purl($logo)) ?>" alt="" width="60" height="60"><h2 style="margin:0"><?= e($judul) ?></h2></div>
      <?php if (!empty($s['visi'])): ?><h3>Visi</h3><p><?= e($s['visi']) ?></p><?php endif; ?>
      <?php if ($misi): ?><h3>Misi</h3><ol class="prose"><?php foreach ($misi as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ol><?php endif; ?>
      <?php if ($tugas): ?><h3><?= $tugasKey === 'tupoksi' ? 'Tugas Pokok dan Fungsi (Tupoksi)' : 'Tugas dan Fungsi' ?></h3><ul class="prose"><?php foreach ($tugas as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($sej): ?><h3>Sejarah singkat</h3><div class="prose"><?php foreach (array_slice($sej, 0, 3) as $p): ?><p><?= nl2br(e($p)) ?></p><?php endforeach; ?></div><?php endif; ?>
    </article>
    <?php
};

require_once __DIR__ . '/portal/bagan.php';
portal_header('Profil', 'profil', ['css' => ['assets/struktur.css', 'assets/bagan.css'], 'body' => 'page-profile']);
portal_hero('Profil Organisasi', 'Kenali peran Satpol PP, Pemadam Kebakaran, dan Perlindungan Masyarakat dalam mendukung pelayanan Kabupaten Majalengka.');
?>
<section class="sec"><div class="wrap">
  <div class="sec-nav" aria-label="Lompat ke bagian"><a class="chip" href="#visi">Visi, misi &amp; Tupoksi</a><a class="chip" href="#struktur">Struktur organisasi</a><a class="chip" href="#linmas">Linmas</a><a class="chip" href="<?= e(purl('struktur.php#bagan')) ?>">Lihat bagan hierarki</a></div>
  <div class="vm" id="visi">
    <?php $vmBlok('sp', 'Satuan Polisi Pamong Praja', 'assets/img/logo-satpolpp.png', $sp, 'tupoksi'); ?>
    <?php $vmBlok('dk', 'Pemadam Kebakaran', 'assets/img/logo-damkar.png', $dk, 'tugas'); ?>
    <?php $vmBlok('linmas', $lm['nama'], 'assets/img/logo-aslinmas.png', $lm, 'tugas'); ?>
  </div>
</div></section>

<section class="sec alt" id="struktur"><div class="wrap">
  <div class="sh"><h2>Struktur Organisasi</h2><p>Satpol PP dan Pemadam Kebakaran dalam satu bagan: pimpinan, sekretariat, bidang, seksi, dan pos.</p></div>
  <?php bagan_render(null, 'bagan-profil'); ?>
  <div class="org" style="margin-top:34px">
    <div class="org-unit lm">
      <div class="org-unit-h"><img src="<?= e(purl('assets/img/logo-aslinmas.png')) ?>" alt="Logo Linmas" width="54" height="54"><div><h3><?= e($lm['nama']) ?></h3><small><?= e($lm['subjudul']) ?></small></div></div>
      <p class="linmas-org-desc"><?= e($lm['deskripsi']) ?></p>
      <div class="bag"><article><b>Fokus perlindungan masyarakat</b><ul><?php foreach ($lm['tugas'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul></article></div>
    </div>
  </div>
</div></section>
<?php portal_footer(['js' => ['assets/bagan.js']]);
