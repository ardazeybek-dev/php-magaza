<?php
declare(strict_types=1);

$agac = kategori_agaci();
$kSlug = adres_metni('k');
$arama = mb_substr(trim(adres_metni('q')), 0, 80);
$secili = null;
foreach ($agac as $k) {
    if ($k['slug'] === $kSlug) {
        $secili = $k;
    }
    foreach ($k['altlar'] as $alt) {
        if ($alt['slug'] === $kSlug) {
            $secili = $alt;
        }
    }
}
if ($kSlug !== '' && $secili === null) {
    require __DIR__ . '/404.php';
    return;
}
$urunler = urun_listesi(['kategori' => $secili['id'] ?? null, 'arama' => $arama], 500);
$kapak = kapak_gorselleri(array_column($urunler, 'id'));
$baslik = $secili['ad'] ?? ($arama !== '' ? '"' . $arama . '" araması' : 'Tüm ürünler');
vitrin_ust([
    'baslik' => $baslik . ' | ' . magaza('marka'),
    'aciklama' => $baslik . ': ' . magaza('marka') . ' ürünleri, fiyatları ve sipariş.',
    'yol' => '/urunler' . ($secili ? '?k=' . rawurlencode($secili['slug']) : ''),
    'noindex' => $arama !== '',
    'govde' => 'sayfa-urunler',
]);
?>
<main id="ana" class="katalog-sayfa">
  <div class="katalog-bas">
    <div class="katalog-baslik">
      <h1><?= e($baslik) ?></h1>
      <p class="katalog-sayi"><?= count($urunler) ?> ürün</p>
    </div>
    <form class="arama" method="get" action="/urunler" role="search">
      <label for="q" class="gizli">Ürün ara</label>
      <input id="q" name="q" type="search" value="<?= e($arama) ?>" placeholder="Ürün ara" maxlength="80">
      <button class="dugme dugme-ikinci" type="submit">Ara</button>
    </form>
  </div>
  <?php if (count($agac) > 1): ?>
  <nav class="kategori-menu" aria-label="Kategoriler">
    <a href="/urunler"<?= $secili === null ? ' aria-current="page"' : '' ?>>Tümü</a>
    <?php foreach ($agac as $k): ?>
      <a href="/urunler?k=<?= e(rawurlencode($k['slug'])) ?>"<?= ($secili['id'] ?? 0) === $k['id'] ? ' aria-current="page"' : '' ?>><?= e($k['ad']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <?php if ($arama === ''): ?><?= kampanya_alani('urunler') ?><?php endif; ?>
  <?php if ($urunler === []): ?>
    <p class="bos">Aradığınız ürün bulunamadı. <a href="/urunler">Tüm ürünlere dönün</a>.</p>
  <?php else: ?>
  <div class="kartlar">
    <?php foreach ($urunler as $n => $u): ?><?= urun_karti($u, $kapak[(int) $u['id']] ?? null, $n % 4) ?><?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
<?php
vitrin_alt();
