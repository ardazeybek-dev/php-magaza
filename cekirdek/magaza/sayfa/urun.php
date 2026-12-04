<?php
declare(strict_types=1);

$u = urun_bul_slug($parca[1]);
if ($u === null || !urun_gorunur($u)) {
    // HORECA ürünü onaysız ziyaretçiye var olduğunu bile söylemez.
    require __DIR__ . '/404.php';
    return;
}
$horeca = $u['satis'] === 'horeca';
$gorseller = urun_gorselleri((int) $u['id']);
$kardesler = urun_kardesleri($u);
$kategori = null;
if ($u['kategori_id'] !== null) {
    $s = vt()->prepare('SELECT * FROM kategoriler WHERE id = ?');
    $s->execute([(int) $u['kategori_id']]);
    $kategori = $s->fetch() ?: null;
}
$aciklama = trim($u['kisa']) !== '' ? $u['kisa'] : mb_substr(trim(strip_tags($u['aciklama'])), 0, 300);
$sema = null;
if (!$horeca && $u['fiyat'] !== null) {
    $sema = [
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $u['ad'], 'description' => mb_substr($aciklama, 0, 500),
        'sku' => $u['kod'] ?? (string) $u['id'], 'brand' => ['@type' => 'Brand', 'name' => (string) magaza('marka')],
        'offers' => ['@type' => 'Offer', 'priceCurrency' => 'TRY', 'price' => number_format((float) $u['fiyat'], 2, '.', ''),
            'availability' => urun_satilabilir($u) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => site_adresi() . urun_adresi($u)],
    ];
    if ($gorseller !== []) {
        $sema['image'] = site_adresi() . '/yuklenen/' . $gorseller[0] . '.jpg';
    }
    if ($u['barkod'] !== '') {
        $sema['gtin13'] = $u['barkod'];
    }
}
vitrin_ust([
    'baslik' => $u['ad'] . ' | ' . magaza('marka'),
    'aciklama' => mb_substr(preg_replace('/\s+/u', ' ', $aciklama), 0, 160),
    'yol' => urun_adresi($u),
    'og_tur' => 'product',
    'og_gorsel' => $gorseller !== [] ? site_adresi() . '/yuklenen/' . $gorseller[0] . '.jpg' : '',
    'noindex' => $horeca,
    'sema' => $sema,
    'govde' => 'sayfa-urun',
]);
?>
<main id="ana" class="urun ton-<?= urun_tonu($u) ?>">
  <nav class="iz" aria-label="Konum">
    <a href="<?= $horeca ? '/horeca' : '/urunler' ?>"><?= $horeca ? 'HORECA' : 'Ürünler' ?></a>
    <?php if ($kategori && !$horeca): ?><a href="/urunler?k=<?= e(rawurlencode($kategori['slug'])) ?>"><?= e($kategori['ad']) ?></a><?php endif; ?>
  </nav>
  <div class="urun-gorseller" data-galeri>
    <figure class="urun-ana-gorsel"<?= $gorseller !== [] ? ' data-buyutec' : '' ?>><?= urun_gorsel($gorseller[0] ?? null, $u['ad'], false, true) ?>
      <?php if (count($gorseller) > 1): ?>
      <button type="button" class="galeri-ok geri" data-galeri-ok="-1" aria-label="Önceki fotoğraf"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
      <button type="button" class="galeri-ok ileri" data-galeri-ok="1" aria-label="Sonraki fotoğraf"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
      <span class="galeri-sayac" aria-live="polite"><span data-galeri-no>1</span> / <?= count($gorseller) ?></span>
      <?php endif; ?>
    </figure>
    <?php if (count($gorseller) > 1): ?>
    <div class="urun-kucukler">
      <?php foreach ($gorseller as $n => $g): ?>
        <button type="button" class="urun-kucuk" data-buyuk="/yuklenen/<?= e($g) ?>.jpg" aria-label="<?= $n + 1 ?>. fotoğrafı göster"<?= $n === 0 ? ' aria-current="true"' : '' ?>><?= gorsel_html($g, '', ['kucuk' => true]) ?></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="urun-bilgi">
    <?php // Gramaj seçeneği olan üründe başlık grup adıdır, gramaj seçeneklerde görünür. ?>
    <h1><?= e($kardesler !== [] && $u['grup'] !== '' ? $u['grup'] : $u['ad']) ?></h1>
    <?php if (!$horeca): ?><p class="urun-fiyat"><?= fiyat_html($u) ?></p><?php endif; ?>
    <?php if ($kardesler !== []): ?>
    <div class="secenekler" role="group" aria-label="<?= $horeca ? 'Ambalaj' : 'Gramaj' ?>">
      <?php foreach ($kardesler as $k): ?>
        <a class="secenek" href="<?= e(urun_adresi($k)) ?>"<?= (int) $k['id'] === (int) $u['id'] ? ' aria-current="true"' : '' ?>>
          <strong><?= e($k['gramaj'] !== '' ? $k['gramaj'] : $k['ad']) ?></strong>
          <?php if ($k['ambalaj'] !== ''): ?><small><?= e($k['ambalaj']) ?></small><?php endif; ?>
          <?php if (!$horeca && $k['fiyat'] !== null): ?><small><?= e(fiyat_yaz($k['fiyat'])) ?></small><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php elseif ($u['gramaj'] !== '' || $u['ambalaj'] !== ''): ?>
      <p class="urun-olcu"><?= e(trim($u['gramaj'] . ' ' . $u['ambalaj'])) ?></p>
    <?php endif; ?>
    <?php if (trim($u['kisa']) !== ''): ?><p class="urun-kisa"><?= e($u['kisa']) ?></p><?php endif; ?>
    <?php if ($horeca): ?>
      <p>Fiyat ve teslimat için bize yazın, aynı gün dönüş yapalım.</p>
      <?= iletisim_dugmeleri('HORECA: ' . $u['ad']) ?>
    <?php else: ?>
      <?= sepete_ekle_formu($u) ?>
    <?php endif; ?>
  </div>
  <?php if (trim($u['aciklama']) !== ''): ?>
  <section class="urun-aciklama" aria-labelledby="aciklama-baslik">
    <h2 id="aciklama-baslik">Ürün hakkında</h2>
    <?= $u['xml_kaynak'] ? xml_html_temizle($u['aciklama']) : paragraflar($u['aciklama']) ?>
  </section>
  <?php endif; ?>
</main>
<?php
vitrin_alt();
