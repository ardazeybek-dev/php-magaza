<?php
declare(strict_types=1);

// Teslimat + fatura bilgisi + sözleşme onayı → sipariş yazılır → kartla ödeme ya da havale.
$hesap = sepet_hesapla();
$sepetUyarisi = sepet_uyarisi($hesap);
if ($hesap['kalemler'] === []) {
    if ($sepetUyarisi !== '') {
        bildirim($sepetUyarisi, 'hata');
    }
    yonlendir('/sepet');
}
$yontemler = [];
if (paytr_acik()) {
    $yontemler['kart'] = 'Kredi / banka kartı';
}
if (havale_acik()) {
    $yontemler['havale'] = 'Havale / EFT';
}
$uye = uye();
$alanlar = ['ad_soyad', 'eposta', 'telefon', 'il', 'ilce', 'adres', 'fatura_tur', 'fatura_ad', 'tc_no', 'vergi_dairesi', 'vergi_no', 'fatura_adres', 'musteri_notu', 'odeme'];
$v = array_fill_keys($alanlar, '');
$v['fatura_tur'] = 'bireysel';
$v['odeme'] = (string) array_key_first($yontemler);
if ($uye) {
    $v = array_merge($v, array_intersect_key($uye, array_flip(['ad_soyad', 'eposta', 'telefon', 'il', 'ilce', 'adres', 'vergi_dairesi', 'vergi_no'])));
    if ($uye['tur'] === 'kurumsal') {
        $v['fatura_tur'] = 'kurumsal';
        $v['fatura_ad'] = $uye['firma_unvan'];
    }
}
$hatalar = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    vitrin_post_kontrol('/odeme');
    foreach ($alanlar as $a) {
        $v[$a] = trim((string) ($_POST[$a] ?? ''));
    }
    $v['eposta'] = mb_strtolower($v['eposta']);
    $v['telefon'] = telefon_temiz($v['telefon']);
    $ayni = !empty($_POST['fatura_ayni']);
    $sinir = ['ad_soyad' => 120, 'ilce' => 60, 'adres' => 500, 'fatura_ad' => 200, 'vergi_dairesi' => 120, 'fatura_adres' => 500, 'musteri_notu' => 500];
    foreach ($sinir as $a => $n) {
        if (mb_strlen($v[$a]) > $n) {
            $hatalar[$a] = 'En fazla ' . $n . ' karakter yazabilirsiniz.';
        }
    }
    if (mb_strlen($v['ad_soyad']) < 3) { $hatalar['ad_soyad'] = 'Adınızı ve soyadınızı yazın.'; }
    if (preg_match('/[^\x21-\x7e]/', $v['eposta'])) {
        $hatalar['eposta'] = 'E-posta adresinde Türkçe harf ya da boşluk olamaz (ç, ğ, ı, ö, ş, ü). Lütfen kontrol edin.';
    } elseif (!eposta_odeme_uygun($v['eposta'])) {
        $hatalar['eposta'] = 'Geçerli bir e-posta adresi yazın.';
    }
    if (!telefon_gecerli($v['telefon'])) { $hatalar['telefon'] = 'Telefonu 05xx xxx xx xx biçiminde yazın.'; }
    if (!in_array($v['il'], ILLER, true)) { $hatalar['il'] = 'İl seçin.'; }
    if ($v['ilce'] === '') { $hatalar['ilce'] = 'İlçe yazın.'; }
    if (mb_strlen($v['adres']) < 10) { $hatalar['adres'] = 'Açık adresinizi yazın (mahalle, sokak, kapı no).'; }
    if (!in_array($v['fatura_tur'], ['bireysel', 'kurumsal'], true)) { $v['fatura_tur'] = 'bireysel'; }
    if ($v['fatura_tur'] === 'bireysel') {
        $v['fatura_ad'] = $v['fatura_ad'] !== '' ? $v['fatura_ad'] : $v['ad_soyad'];
        $v['vergi_dairesi'] = '';
        $v['vergi_no'] = '';
        if ($v['tc_no'] !== '' && !tc_gecerli($v['tc_no'])) { $hatalar['tc_no'] = 'T.C. kimlik numarası geçersiz.'; }
    } else {
        $v['tc_no'] = '';
        if (mb_strlen($v['fatura_ad']) < 2) { $hatalar['fatura_ad'] = 'Firma unvanını yazın.'; }
        if ($v['vergi_dairesi'] === '') { $hatalar['vergi_dairesi'] = 'Vergi dairesini yazın.'; }
        if (!vergi_no_gecerli($v['vergi_no'])) { $hatalar['vergi_no'] = 'Vergi numarası 10 haneli olmalı (şahıs şirketinde T.C. no).'; }
    }
    if ($ayni) {
        $v['fatura_adres'] = '';
    } elseif (mb_strlen($v['fatura_adres']) < 10) {
        $hatalar['fatura_adres'] = 'Fatura adresini yazın ya da "teslimat adresiyle aynı" kutusunu işaretleyin.';
    }
    if (!isset($yontemler[$v['odeme']])) { $hatalar['odeme'] = 'Ödeme yöntemi seçin.'; }
    if (empty($_POST['sozlesme'])) { $hatalar['sozlesme'] = 'Devam etmek için ön bilgilendirme formunu ve mesafeli satış sözleşmesini onaylayın.'; }

    // Müşteri neyi onayladıysa sipariş odur: özet değiştiyse yenisini görüp yeniden onaylar.
    if (!hash_equals(sepet_izi($hesap), (string) ($_POST['ozet'] ?? ''))) {
        $hatalar['ozet'] = 'Sepetiniz az önce değişti. Aşağıdaki güncel özeti kontrol edip yeniden onaylayın.';
    }

    if ($hatalar === []) {
        $siparis = siparis_olustur($hesap, $v, $v['odeme']);
        olay_yaz('siparis', $siparis['no'] . ' oluşturuldu, ' . $v['odeme'] . ', ' . $siparis['toplam']);
        if ($v['odeme'] === 'havale') {
            sepet_bosalt();
            yanit_bitir_sonra(siparis_sonuc_adresi($siparis), static fn () => siparis_epostasi($siparis, 'havale'));
        }
        yonlendir('/odeme/ode?no=' . rawurlencode($siparis['no']) . '&e=' . $siparis['erisim']);
    }
}

$hata = static fn (string $a): string => isset($hatalar[$a]) ? '<p class="alan-hata" id="' . $a . '-hata">' . e($hatalar[$a]) . '</p>' : '';
$hataIz = static fn (string $a): string => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="' . $a . '-hata"' : '';
$ayniIsaretli = ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !empty($_POST['fatura_ayni']);
vitrin_ust(['baslik' => 'Siparişi tamamla | ' . magaza('marka'), 'yol' => '/odeme', 'noindex' => true, 'govde' => 'sayfa-odeme']);
?>
<main id="ana" class="odeme">
  <h1>Siparişi tamamla</h1>
  <?php if ($yontemler === []): ?>
    <div class="uyari">
      <p><strong>İnternetten ödeme çok yakında açılıyor.</strong> Şimdilik siparişinizi WhatsApp ya da e-postayla alıyoruz, sepetinizdeki ürünleri yazmanız yeterli.</p>
      <?= iletisim_dugmeleri('Sipariş vermek istiyorum') ?>
    </div>
  <?php else: ?>
  <?php if (isset($hatalar['ozet']) || $sepetUyarisi !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e(trim(($hatalar['ozet'] ?? '') . ' ' . $sepetUyarisi)) ?></p><?php endif; ?>
  <?php if (array_diff_key($hatalar, ['ozet' => 1]) !== []): ?><p class="bildirim bildirim-hata" role="alert">Lütfen işaretli alanları düzeltin.</p><?php endif; ?>
  <?php if (!$uye): ?><p class="odeme-uye">Üye misiniz? <a href="/giris?donus=/odeme">Giriş yapın</a>, bilgileriniz dolu gelsin. Üye olmadan da devam edebilirsiniz.</p><?php endif; ?>
  <form method="post" action="/odeme" class="odeme-form" novalidate>
    <?= csrf_alan() ?>
    <input type="hidden" name="ozet" value="<?= e(sepet_izi($hesap)) ?>">
    <fieldset>
      <legend>Teslimat bilgileri</legend>
      <div class="alan"><label for="ad_soyad">Ad soyad</label><input id="ad_soyad" name="ad_soyad" autocomplete="name" required maxlength="120" value="<?= e($v['ad_soyad']) ?>"<?= $hataIz('ad_soyad') ?>><?= $hata('ad_soyad') ?></div>
      <div class="alan-ikili">
        <div class="alan"><label for="eposta">E-posta</label><input id="eposta" name="eposta" type="email" autocomplete="email" required maxlength="190" value="<?= e($v['eposta']) ?>"<?= $hataIz('eposta') ?>><?= $hata('eposta') ?></div>
        <div class="alan"><label for="telefon">Cep telefonu</label><input id="telefon" name="telefon" type="tel" autocomplete="tel" required maxlength="20" placeholder="05xx xxx xx xx" value="<?= e($v['telefon']) ?>"<?= $hataIz('telefon') ?>><?= $hata('telefon') ?></div>
      </div>
      <div class="alan-ikili">
        <div class="alan"><label for="il">İl</label>
          <select id="il" name="il" required autocomplete="address-level1"<?= $hataIz('il') ?>><option value="">Seçin</option><?php foreach (ILLER as $il): ?><option<?= $il === $v['il'] ? ' selected' : '' ?>><?= e($il) ?></option><?php endforeach; ?></select><?= $hata('il') ?></div>
        <div class="alan"><label for="ilce">İlçe</label><input id="ilce" name="ilce" required maxlength="60" autocomplete="address-level2" value="<?= e($v['ilce']) ?>"<?= $hataIz('ilce') ?>><?= $hata('ilce') ?></div>
      </div>
      <div class="alan"><label for="adres">Açık adres</label><textarea id="adres" name="adres" rows="3" required maxlength="500" autocomplete="street-address"<?= $hataIz('adres') ?>><?= e($v['adres']) ?></textarea><?= $hata('adres') ?></div>
    </fieldset>
    <fieldset>
      <legend>Fatura bilgileri</legend>
      <div class="secim-ikili" role="radiogroup" aria-label="Fatura türü">
        <label><input type="radio" name="fatura_tur" value="bireysel"<?= $v['fatura_tur'] === 'bireysel' ? ' checked' : '' ?> data-fatura-tur> Bireysel</label>
        <label><input type="radio" name="fatura_tur" value="kurumsal"<?= $v['fatura_tur'] === 'kurumsal' ? ' checked' : '' ?> data-fatura-tur> Kurumsal (firma adına)</label>
      </div>
      <div data-fatura="bireysel">
        <div class="alan"><label for="tc_no">T.C. kimlik no <small>(isteğe bağlı)</small></label><input id="tc_no" name="tc_no" inputmode="numeric" maxlength="11" pattern="\d{11}" value="<?= e($v['tc_no']) ?>"<?= $hataIz('tc_no') ?>><?= $hata('tc_no') ?></div>
      </div>
      <div data-fatura="kurumsal">
        <div class="alan"><label for="fatura_ad">Firma unvanı</label><input id="fatura_ad" name="fatura_ad" maxlength="200" autocomplete="organization" value="<?= e($v['fatura_tur'] === 'kurumsal' ? $v['fatura_ad'] : '') ?>"<?= $hataIz('fatura_ad') ?>><?= $hata('fatura_ad') ?></div>
        <div class="alan-ikili">
          <div class="alan"><label for="vergi_dairesi">Vergi dairesi</label><input id="vergi_dairesi" name="vergi_dairesi" maxlength="120" value="<?= e($v['vergi_dairesi']) ?>"<?= $hataIz('vergi_dairesi') ?>><?= $hata('vergi_dairesi') ?></div>
          <div class="alan"><label for="vergi_no">Vergi no</label><input id="vergi_no" name="vergi_no" inputmode="numeric" maxlength="11" value="<?= e($v['vergi_no']) ?>"<?= $hataIz('vergi_no') ?>><?= $hata('vergi_no') ?></div>
        </div>
      </div>
      <label class="onay-satir"><input type="checkbox" name="fatura_ayni" value="1"<?= $ayniIsaretli ? ' checked' : '' ?> data-fatura-ayni> Fatura adresi teslimat adresiyle aynı</label>
      <div class="alan" data-fatura-adres><label for="fatura_adres">Fatura adresi</label><textarea id="fatura_adres" name="fatura_adres" rows="3" maxlength="500"<?= $hataIz('fatura_adres') ?>><?= e($v['fatura_adres']) ?></textarea><?= $hata('fatura_adres') ?></div>
    </fieldset>
    <fieldset>
      <legend>Ödeme</legend>
      <div class="secim-ikili" role="radiogroup" aria-label="Ödeme yöntemi">
        <?php foreach ($yontemler as $kod => $ad): ?><label><input type="radio" name="odeme" value="<?= e($kod) ?>"<?= $v['odeme'] === $kod ? ' checked' : '' ?>> <?= e($ad) ?></label><?php endforeach; ?>
      </div>
      <?= $hata('odeme') ?>
      <?php if (isset($yontemler['havale'])): ?><p class="yardim">Havale/EFT seçerseniz banka bilgileri sipariş sonrası gösterilir; ödemeniz ulaşınca siparişiniz hazırlanır.</p><?php endif; ?>
      <div class="alan"><label for="musteri_notu">Sipariş notu <small>(isteğe bağlı)</small></label><textarea id="musteri_notu" name="musteri_notu" rows="2" maxlength="500"><?= e($v['musteri_notu']) ?></textarea></div>
    </fieldset>
    <aside class="odeme-ozet" aria-label="Sipariş özeti">
      <h2>Siparişiniz</h2>
      <ul>
        <?php foreach ($hesap['kalemler'] as $k): ?><li><span><?= (int) $k['adet'] ?> × <?= e($k['urun']['ad']) ?></span><span><?= e(fiyat_yaz($k['tutar'])) ?></span></li><?php endforeach; ?>
      </ul>
      <dl>
        <dt>Ara toplam</dt><dd><?= e(fiyat_yaz($hesap['ara_toplam'])) ?></dd>
        <dt>Kargo</dt><dd><?= $hesap['kargo'] > 0 ? e(fiyat_yaz($hesap['kargo'])) : 'Bedava' ?></dd>
        <dt class="toplam">Toplam (KDV dahil)</dt><dd class="toplam"><?= e(fiyat_yaz($hesap['toplam'])) ?></dd>
      </dl>
      <label class="onay-satir<?= isset($hatalar['sozlesme']) ? ' onay-hata' : '' ?>"><input type="checkbox" name="sozlesme" value="1" required<?= $hataIz('sozlesme') ?>> <span><a href="/sayfa/on-bilgilendirme-formu" target="_blank">Ön bilgilendirme formunu</a> ve <a href="/sayfa/mesafeli-satis-sozlesmesi" target="_blank">mesafeli satış sözleşmesini</a> okudum, onaylıyorum.</span></label>
      <?= $hata('sozlesme') ?>
      <button class="dugme dugme-ana dugme-tam" type="submit">Ödemeye geç</button>
      <p class="yardim">Kart bilgileriniz PayTR'nin güvenli sayfasında alınır, bu sitede saklanmaz.</p>
    </aside>
  </form>
  <?php endif; ?>
</main>
<?php
vitrin_alt();
