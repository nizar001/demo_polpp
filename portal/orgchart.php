<?php
declare(strict_types=1);
/**
 * Bagan struktur organisasi: satu tampilan rapi berfoto, dipakai di Profil dan Struktur Organisasi.
 * Aturan: jabatan kosong tetap tampil sebagai siluet tanpa tulisan "belum diisi", supaya bagan tidak ramai.
 */

function oc_avatar(?array $p, string $size = ''): string {
    $c = 'oc-av' . ($size !== '' ? ' ' . $size : '');
    if ($p && $p['foto'] !== '') return '<span class="' . $c . '"><img src="' . e($p['foto']) . '" alt="" loading="lazy" decoding="async"></span>';
    if ($p) return '<span class="' . $c . ' ini"><b>' . e(p_inisial($p['nama'])) . '</b></span>';
    return '<span class="' . $c . ' none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8.5" r="3.6"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/></svg></span>';
}

function sx_data(array $p, string $judul = ''): string {
    return ' data-open="1" data-nama="' . e($p['nama']) . '" data-jabatan="' . e($judul !== '' ? $judul : $p['jabatan']) . '" data-foto="' . e($p['foto']) . '"'
        . ' data-pangkat="' . e($p['pangkat']) . '" data-pendidikan="' . e($p['pendidikan']) . '" data-bio="' . e($p['bio']) . '" data-unit="' . e($p['unit'] === 'satpolpp' ? 'Satpol PP' : 'Damkar') . '" data-ini="' . e(p_inisial($p['nama'])) . '"';
}

/** Satu simpul: foto, jabatan, nama. $big untuk pimpinan utama. */
function oc_node(string $judul, ?array $p, string $kelas = ''): string {
    $judul = ltrim($judul, '~');
    $isi = oc_avatar($p, $kelas === 'root' ? 'xl' : 'lg')
        . '<span class="oc-tx"><em>' . e($judul) . '</em>' . ($p ? '<b>' . e($p['nama']) . '</b>' . ($p['pangkat'] !== '' ? '<small>' . e($p['pangkat']) . '</small>' : '') : '') . '</span>';
    if ($p) return '<button type="button" class="oc-node ' . $kelas . '"' . sx_data($p, $judul) . ' aria-label="Lihat detail ' . e($p['nama']) . '">' . $isi . '</button>';
    return '<div class="oc-node empty ' . $kelas . '">' . $isi . '</div>';
}

/**
 * @param string $unit satpolpp|damkar
 * @param array  $people hasil unit_personel()
 */
function portal_orgchart(string $unit, array $people): void {
    $cls = $unit === 'damkar' ? 'dk' : 'sp';
    $org = portal_org_data($unit);
    $keys = static fn(string $v): array => array_values(array_filter(array_map('trim', preg_split('/[;,|]+/u', $v) ?: []), 'strlen'));
    $used = [];
    $n = count($org['branches']);
    echo '<div class="oc ' . $cls . ' ' . ($n <= 5 ? 'rail' : 'grid') . '" style="--n:' . $n . '" role="group" aria-label="Bagan struktur organisasi">';
    echo '<div class="oc-root">' . oc_node((string)$org['root_title'], p_cari_personel($people, $keys((string)$org['root_match']), $used), 'root') . '</div>';
    if ($n) echo '<div class="oc-stem" aria-hidden="true"></div>';
    echo '<div class="oc-branches">';
    foreach ($org['branches'] as $b) {
        echo '<div class="oc-col">';
        echo oc_node((string)$b['title'], p_cari_personel($people, $keys((string)($b['match'] ?? '')), $used), 'head');
        if (!empty($b['children'])) {
            echo '<ul class="oc-kids">';
            foreach ($b['children'] as $c) {
                $ip = p_cari_personel($people, $keys((string)($c['match'] ?? '')), $used);
                $t = ltrim((string)$c['title'], '~');
                $in = oc_avatar($ip, 'sm') . '<span class="oc-tx"><em>' . e($t) . '</em>' . ($ip ? '<b>' . e($ip['nama']) . '</b>' : '') . '</span>';
                echo '<li>' . ($ip ? '<button type="button" class="oc-kid"' . sx_data($ip, $t) . ' aria-label="Lihat detail ' . e($ip['nama']) . '">' . $in . '</button>' : '<div class="oc-kid empty">' . $in . '</div>') . '</li>';
            }
            echo '</ul>';
        }
        echo '</div>';
    }
    echo '</div></div>';
}

/** Daftar anggota: kartu berfoto, dikelompokkan per bidang, rapi dalam grid. */
function portal_team_grid(array $people, string $cls): void {
    if (!$people) { echo '<div class="empty">Belum ada personel yang ditampilkan.</div>'; return; }
    $g = [];
    foreach ($people as $p) $g[$p['bidang'] !== '' ? $p['bidang'] : 'Anggota'][] = $p;
    echo '<div class="oc-team ' . e($cls) . '">';
    foreach ($g as $bd => $arr) {
        echo '<section class="oc-grp"><h4>' . e((string)$bd) . '<span>' . count($arr) . ' orang</span></h4><div class="oc-list">';
        foreach ($arr as $p) {
            echo '<button type="button" class="oc-card"' . sx_data($p) . '>' . oc_avatar($p, 'md')
                . '<span class="oc-tx"><b>' . e($p['nama']) . '</b><em>' . e($p['jabatan'] !== '' ? $p['jabatan'] : 'Personel') . '</em></span></button>';
        }
        echo '</div></section>';
    }
    echo '</div>';
}

/** Jendela detail personel (dipakai bersama struktur.js). */
function portal_person_dialog(): void { ?>
<dialog class="pd" id="pd" aria-labelledby="pdNama">
  <form method="dialog"><button class="pd-x" aria-label="Tutup"><?= pic('close', 18) ?></button></form>
  <div class="pd-ph" id="pdPh"></div>
  <div class="pd-bd">
    <span class="pd-unit" id="pdUnit"></span>
    <h3 id="pdNama"></h3>
    <p class="pd-jab" id="pdJab"></p>
    <dl class="pd-dl">
      <div id="pdPkW"><dt>Pangkat / golongan</dt><dd id="pdPk"></dd></div>
      <div id="pdPdW"><dt>Pendidikan</dt><dd id="pdPd"></dd></div>
    </dl>
    <p class="pd-bio" id="pdBio"></p>
  </div>
</dialog>
<?php }
