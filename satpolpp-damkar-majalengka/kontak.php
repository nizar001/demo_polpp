<?php
declare(strict_types=1);
require __DIR__ . '/portal/bootstrap.php';
require __DIR__ . '/portal/layout.php';

$d = p_data(); $sp = $d['sp']; $dk = $d['dk'];
$wa = static fn(string $n): string => ($n = preg_replace('/\D/', '', $n) ?? '') === '' ? '' : (str_starts_with($n, '0') ? '62' . substr($n, 1) : $n);
$mapQ = trim((string)($sp['maps_query'] ?? '')) ?: (trim((string)($sp['alamat'] ?? '')) ?: (trim((string)($dk['maps_query'] ?? '')) ?: (trim((string)($dk['alamat'] ?? '')) ?: 'Majalengka')));
$mapUrl = 'https://www.google.com/maps?q=' . rawurlencode($mapQ);
$alamatPin = trim((string)($sp['alamat'] ?? '')) ?: (trim((string)($dk['alamat'] ?? '')) ?: 'Kabupaten Majalengka, Jawa Barat');
$kartu = static function (string $cls, string $judul, string $sub, string $logo, array $x) use ($wa): void {
    $unit = (string)($x['unit'] ?? '');
    $fallback = PORTAL_CALL_CENTER[$unit] ?? null;
    $tel = trim((string)($x['tel'] ?? ''));
    $telHref = $tel !== '' ? preg_replace('/[^0-9+]/', '', $tel) : (string)($fallback['tel'] ?? '');
    $telLabel = $tel !== '' ? $tel : (string)($fallback['nomor'] ?? '');
    $em = trim((string)($x['email'] ?? '')); $w = $wa($x['wa'] ?? '');
    $alamat = trim((string)($x['alamat'] ?? '')); $jam = trim((string)($x['jam'] ?? ''));
    ?>
    <article class="kt <?= $cls ?>">
      <header class="kt-h"><img src="<?= e(purl($logo)) ?>" alt="" width="52" height="52"><div><h2><?= e($judul) ?></h2><p><?= e($sub) ?></p></div></header>
      <dl class="kt-dl">
        <?php if ($alamat !== ''): ?><div><dt>Alamat</dt><dd><?= nl2br(e($alamat)) ?></dd></div><?php endif; ?>
        <?php if ($telLabel !== ''): ?><div><dt>Telepon</dt><dd><a href="tel:<?= e($telHref) ?>"><?= e($telLabel) ?></a></dd></div><?php endif; ?>
        <?php if ($em !== ''): ?><div><dt>Email</dt><dd><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a></dd></div><?php endif; ?>
        <?php if ($w !== ''): ?><div><dt>WhatsApp</dt><dd><a href="https://wa.me/<?= e($w) ?>" target="_blank" rel="noopener"><?= e($x['wa']) ?></a></dd></div><?php endif; ?>
        <?php if ($jam !== ''): ?><div><dt>Jam layanan</dt><dd><?= e($jam) ?></dd></div><?php endif; ?>
      </dl>
      <a class="kt-lnk" href="<?= e(p_cs_wa($unit)) ?>" target="_blank" rel="noopener">Hubungi CS <?= e($x['pendek']) ?> lewat WhatsApp</a>
    </article>
    <?php
};

portal_header('Kontak', 'kontak', ['css' => [], 'body' => 'page-kontak']);
portal_hero('Kontak', 'Hubungi Satpol PP atau Damkar Kabupaten Majalengka lewat kanal resmi berikut.');
?>
<section class="sec kt-sec"><div class="wrap">
  <div class="kt-layout">
    <div class="kt-col">
      <?php $kartu('sp', 'Satuan Polisi Pamong Praja', 'Ketertiban umum dan penegakan Perda', 'assets/img/logo-satpolpp.png', ['alamat' => $sp['alamat'] ?? '', 'tel' => $sp['telp'] ?? '', 'email' => $sp['email'] ?? '', 'wa' => $sp['wa'] ?? '', 'jam' => $sp['jam_layanan'] ?? '', 'unit' => 'satpolpp', 'pendek' => 'Satpol PP']); ?>
      <?php $kartu('dk', 'Pemadam Kebakaran', 'Pemadaman, penyelamatan, dan evakuasi', 'assets/img/logo-damkar.png', ['alamat' => $dk['alamat'] ?? '', 'tel' => $dk['telepon'] ?? '', 'email' => $dk['email'] ?? '', 'wa' => $dk['wa'] ?? '', 'jam' => $dk['jam_operasional'] ?? '', 'unit' => 'damkar', 'pendek' => 'Damkar']); ?>
      <?php p_sosmed_kartu(); ?>
    </div>
    <div class="kt-mapw">
      <iframe class="kt-map" src="<?= e($mapUrl . '&output=embed') ?>" title="Peta lokasi kantor" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      <div class="kt-pin"><div><b>Lokasi kantor</b><span><?= e($alamatPin) ?></span></div><a class="btn btn-navy btn-sm" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener">Buka di Google Maps</a></div>
    </div>
  </div>
</div></section>
<?php portal_footer();
