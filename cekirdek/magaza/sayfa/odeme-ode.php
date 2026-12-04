<?php
declare(strict_types=1);

// Kartla ödeme: PayTR güvenli ödeme çerçevesi. Sipariş, numara + erişim anahtarıyla açılır.
$siparis = siparis_bul_no(adres_metni('no'));
if ($siparis === null || !hash_equals($siparis['erisim'], adres_metni('e'))) {
    require __DIR__ . '/404.php';
    return;
}
if ($siparis['durum'] !== 'odeme_bekliyor' || $siparis['odeme'] !== 'kart') {
    yonlendir(siparis_sonuc_adresi($siparis));
}
$jeton = '';
$hata = '';
if (!paytr_acik()) {
    $hata = 'Kartla ödeme şu anda kapalı.';
} else {
    try {
        $jeton = paytr_jeton($siparis);
    } catch (RuntimeException $h) {
        error_log('PayTR jeton: ' . $h->getMessage());
        $hata = 'Ödeme sayfası şu anda açılamadı. Birkaç dakika sonra yeniden deneyin ya da bize yazın.';
    }
}
guvenlik_csp(['frame' => ["'self'", 'https://www.paytr.com'], 'script' => ['https://www.paytr.com']]);
vitrin_ust(['baslik' => 'Ödeme | ' . magaza('marka'), 'yol' => '/odeme/ode', 'noindex' => true, 'govde' => 'sayfa-ode']);
?>
<main id="ana" class="ode">
  <h1>Ödeme</h1>
  <p class="ode-ozet">Sipariş <strong><?= e($siparis['no']) ?></strong>, toplam <strong><?= e(fiyat_yaz($siparis['toplam'])) ?></strong></p>
  <?php if ($hata !== ''): ?>
    <p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p>
    <?= iletisim_dugmeleri('Sipariş ' . $siparis['no'] . ' ödemesi') ?>
  <?php else: ?>
    <script src="https://www.paytr.com/js/iframeResizer.min.js"></script>
    <iframe src="https://www.paytr.com/odeme/guvenli/<?= e($jeton) ?>" id="paytriframe" title="PayTR güvenli ödeme" class="paytr-cerceve"></iframe>
    <script src="<?= e(vitrin_varlik('paytr.js')) ?>"></script>
  <?php endif; ?>
</main>
<?php
vitrin_alt();
