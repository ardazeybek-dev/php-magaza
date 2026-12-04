<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$ayar = panel_ayar();
$olculer = [];
foreach (($ayar['gorsel_alanlari'])() as $grup => $liste) {
    foreach ($liste as $alan) {
        $olculer[$grup][$alan['g'] . ' × ' . $alan['y']] = true;
    }
}
$bannerVar = array_filter($ayar['menu'], static fn (array $m): bool => $m['kod'] === 'bannerlar') !== [];
panel_ust('Yardım', 'yardim');
?>
<h1>Yardım</h1>
<p><button class="dugme dugme-birincil dugme-tam" type="button" data-tur-baslat>Panel turunu başlat</button></p>
<h2>Nasıl yapılır?</h2>
<div class="sss">
<?php foreach ($ayar['yardim'] as [$soru, $adimlar]): ?>
  <details>
    <summary><?= e($soru) ?></summary>
    <ol><?php foreach ($adimlar as $adim): ?><li><?= e($adim) ?></li><?php endforeach; ?></ol>
  </details>
<?php endforeach; ?>
</div>
<h2>Fotoğraf ölçüleri</h2>
<p class="aciklama">Farklı ölçüde fotoğraf da yükleyebilirsiniz, sistem sığdırır. Bu ölçülere yakın olursa en iyi sonucu verir.</p>
<table class="olcu-tablo">
  <thead><tr><th scope="col">Alan</th><th scope="col">Piksel</th></tr></thead>
  <tbody>
    <?php if ($bannerVar): ?>
    <tr><td>Açılış fotoğrafı (bilgisayar)</td><td>1920 × 800</td></tr>
    <tr><td>Açılış fotoğrafı (telefon)</td><td>1000 × 1250</td></tr>
    <tr><td>Menü ürünü</td><td>800 × 800</td></tr>
    <?php endif; ?>
    <?php foreach ($olculer as $grup => $degerler): ?>
    <tr><td><?= e($grup) ?></td><td><?= e(implode(', ', array_keys($degerler))) ?></td></tr>
    <?php endforeach; ?>
    <tr><td>Sayfa ve iştirak fotoğrafları</td><td>1600 × 1200</td></tr>
  </tbody>
</table>
<p class="yardim yardim-alt">Telefonla çektiğiniz fotoğrafı doğrudan yükleyebilirsiniz. iPhone'da HEIC hatası alırsanız fotoğrafı JPG olarak kaydedip yükleyin.</p>
<?php
panel_alt();
