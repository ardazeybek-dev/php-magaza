<?php
declare(strict_types=1);

// Sipariş durumu. PayTR başarılı/başarısız dönüşü buraya gelir (çerçeve içinden olabilir, vitrin.js üst pencereye taşır).
// Oturuma bağlı değildir: numara + erişim anahtarı yeter, müşteri bu adresi saklayıp siparişini izleyebilir.
$siparis = siparis_bul_no(adres_metni('no'));
if ($siparis === null || !hash_equals($siparis['erisim'], adres_metni('e'))) {
    require __DIR__ . '/404.php';
    return;
}
if (($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe') {
    // PayTR çerçevesinin içinden geldi: oturuma dokunmadan üst pencereye geç (çerez çerçevede yazılırsa asıl oturumu ezebilir).
    guvenlik_csp(['ust' => ['https://www.paytr.com']]);
    $adres = siparis_sonuc_adresi($siparis) . (adres_metni('d') === 'hata' ? '&d=hata' : '');
    echo '<!doctype html><html lang="tr"><meta charset="utf-8"><title>Yönlendiriliyor</title><body class="cerceve-kir">'
        . '<p><a href="' . e($adres) . '" target="_top">Devam etmek için dokunun</a></p><script src="' . e(vitrin_varlik('vitrin.js')) . '"></script></body></html>';
    exit;
}
$basarisiz = adres_metni('d') === 'hata';
if (!$basarisiz && $siparis['odeme'] === 'kart') {
    // PayTR başarılı ödemede yalnız bu adrese döner; bildirim gecikse de sepet artık boşalır.
    sepet_bosalt();
}
$kalemler = siparis_kalemleri((int) $siparis['id']);
$bekliyor = $siparis['durum'] === 'odeme_bekliyor';
guvenlik_csp(['ust' => ['https://www.paytr.com']]);
$basEk = ($bekliyor && $siparis['odeme'] === 'kart' && !$basarisiz) ? '<meta http-equiv="refresh" content="6">' : '';
vitrin_ust(['baslik' => 'Sipariş ' . $siparis['no'] . ' | ' . magaza('marka'), 'yol' => '/odeme/sonuc', 'noindex' => true, 'govde' => 'sayfa-sonuc cerceve-kir', 'bas_ek' => $basEk]);
?>
<main id="ana" class="sonuc">
  <?php if ($basarisiz && $bekliyor): ?>
    <h1>Ödeme tamamlanmadı</h1>
    <p>Kartınızdan çekim yapılmadı. Bilgileri kontrol edip yeniden deneyebilirsiniz.</p>
    <p class="dugmeler"><a class="dugme dugme-ana" href="/odeme/ode?no=<?= e(rawurlencode($siparis['no'])) ?>&amp;e=<?= e($siparis['erisim']) ?>">Yeniden dene</a> <a class="dugme dugme-ikinci" href="/sepet">Sepete dön</a></p>
  <?php elseif ($bekliyor && $siparis['odeme'] === 'kart'): ?>
    <h1>Ödemeniz onaylanıyor</h1>
    <p>Bu birkaç saniye sürer, sayfa kendiliğinden yenilenir.</p>
  <?php elseif ($bekliyor && $siparis['odeme'] === 'havale'): ?>
    <h1>Siparişiniz alındı</h1>
    <p>Aşağıdaki hesaba <strong><?= e(fiyat_yaz($siparis['toplam'])) ?></strong> gönderirken açıklamaya sipariş numaranızı (<strong><?= e($siparis['no']) ?></strong>) yazın. Ödemeniz ulaşınca siparişinizi hazırlarız.</p>
    <dl class="banka">
      <dt>Alıcı</dt><dd><?= e(ayar('iban_ad', firma_bilgisi('firma_unvan'))) ?></dd>
      <?php if (ayar('banka') !== ''): ?><dt>Banka</dt><dd><?= e(ayar('banka')) ?></dd><?php endif; ?>
      <dt>IBAN</dt><dd><?= e(ayar('iban')) ?></dd>
    </dl>
  <?php else: ?>
    <h1><?= $siparis['durum'] === 'odendi' ? 'Teşekkürler, siparişiniz alındı' : 'Sipariş durumu: ' . e(SIPARIS_DURUMLARI[$siparis['durum']]) ?></h1>
    <p>Sipariş numaranız <strong><?= e($siparis['no']) ?></strong>. <?= $siparis['takip_no'] !== '' ? 'Kargo takip numarası: <strong>' . e($siparis['takip_no']) . '</strong>' . ($siparis['takip_adresi'] !== '' ? ' <a href="' . e($siparis['takip_adresi']) . '" target="_blank" rel="noopener">Kargoyu izle</a>' : '') : 'Kargoya verdiğimizde takip numarası bu sayfada görünür.' ?></p>
  <?php endif; ?>

  <section class="sonuc-detay" aria-labelledby="detay-baslik">
    <h2 id="detay-baslik">Sipariş <?= e($siparis['no']) ?></h2>
    <ul>
      <?php foreach ($kalemler as $k): ?><li><span><?= (int) $k['adet'] ?> × <?= e($k['ad']) ?></span><span><?= e(fiyat_yaz((float) $k['birim_fiyat'] * (int) $k['adet'])) ?></span></li><?php endforeach; ?>
    </ul>
    <dl>
      <dt>Ara toplam</dt><dd><?= e(fiyat_yaz($siparis['ara_toplam'])) ?></dd>
      <dt>Kargo</dt><dd><?= (float) $siparis['kargo'] > 0 ? e(fiyat_yaz($siparis['kargo'])) : 'Bedava' ?></dd>
      <dt class="toplam">Toplam</dt><dd class="toplam"><?= e(fiyat_yaz($siparis['toplam'])) ?></dd>
    </dl>
    <p class="yardim">Teslimat: <?= e($siparis['ad_soyad']) ?>, <?= e($siparis['ilce']) ?> / <?= e($siparis['il']) ?>. Bu sayfanın adresini saklarsanız siparişinizi buradan izleyebilirsiniz.</p>
  </section>
  <?= iletisim_dugmeleri('Sipariş ' . $siparis['no']) ?>
</main>
<?php
vitrin_alt();
