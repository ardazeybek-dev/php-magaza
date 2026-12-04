<?php
declare(strict_types=1);

// Panelden düzenlenen metin sayfaları: hakkımızda, sık sorulanlar ve yasal metinler.
$slug = $parca[1];
$izinli = array_merge(array_keys(YASAL_SAYFALAR), ['hakkimizda', 'sss']);
$kayit = in_array($slug, $izinli, true) ? sayfa_kaydi($slug) : null;
if ($kayit === null || trim($kayit['icerik']) === '') {
    require __DIR__ . '/404.php';
    return;
}
$yasal = isset(YASAL_SAYFALAR[$slug]);
vitrin_ust([
    'baslik' => $kayit['baslik'] . ' | ' . magaza('marka'),
    'aciklama' => mb_substr(trim(preg_replace('/\s+/u', ' ', preg_replace('/^#{2,}\h*/mu', '', strip_tags(yasal_doldur($kayit['icerik']))))), 0, 160),
    'yol' => '/sayfa/' . $slug,
    'govde' => 'sayfa-metin' . ($yasal ? ' sayfa-yasal' : ''),
]);
?>
<?php if ($yasal): // Sözleşmeler: solda bütün sözleşmelerin listesi, sağda metin ?>
<main id="ana" class="yasal">
  <nav class="yasal-menu" aria-label="Sözleşmeler">
    <b>Sözleşmeler</b>
    <?php foreach (YASAL_SAYFALAR as $s => $ad): ?><a href="/sayfa/<?= e($s) ?>"<?= $s === $slug ? ' aria-current="page"' : '' ?>><?= e($ad) ?></a><?php endforeach; ?>
  </nav>
  <article class="yasal-metin metin">
    <h1><?= e($kayit['baslik']) ?></h1>
    <?= yasal_html($kayit['icerik']) ?>
    <p class="yardim">Son güncelleme: <?= e(date('d.m.Y', strtotime($kayit['guncelleme']))) ?></p>
  </article>
</main>
<?php else: ?>
<?php $foto = gorsel_html($kayit['gorsel'] ?? null, '', ['oncelikli' => true, 'g' => 1600, 'y' => 1200, 'boy' => '(max-width: 900px) 100vw, 80vw']); // Panelde Yazılar > Fotoğraf: sağdaki büyük fotoğrafın yerine geçer ?>
<main id="ana" class="tek-kolon metin<?= $foto !== '' ? ' foto-var' : '' ?>">
  <?php if ($foto !== ''): ?><figure class="metin-foto"><?= $foto ?></figure><?php endif; ?>
  <h1><?= e($kayit['baslik']) ?></h1>
  <?= yasal_html($kayit['icerik']) ?>
</main>
<?php endif; ?>
<?php
vitrin_alt();
