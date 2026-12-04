<?php
declare(strict_types=1);

// Sepet. POST islem: ekle (urun, adet), adet (urun, adet), sil (urun). JS isteğine JSON döner.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    vitrin_post_kontrol('/sepet');
    $islem = (string) ($_POST['islem'] ?? '');
    $urunId = (int) ($_POST['urun'] ?? 0);
    $adet = max(0, min(SEPET_EN_FAZLA_ADET, (int) ($_POST['adet'] ?? 1)));
    $s = vt()->prepare('SELECT * FROM urunler WHERE id = ?');
    $s->execute([$urunId]);
    $u = $s->fetch() ?: null;
    $mesaj = '';
    $tamam = true;
    if ($islem === 'ekle') {
        if ($u === null || !urun_satilabilir($u)) {
            $tamam = false;
            $mesaj = 'Bu ürün şu anda satışta değil.';
        } else {
            sepet_ekle($urunId, max(1, $adet));
            $mesaj = $u['ad'] . ' sepete eklendi.';
        }
    } elseif ($islem === 'adet') {
        // −/+ düğmeleri "degis" yollar; adet kutusundaki değerin yerine sepetteki adede eklenir.
        if (isset($_POST['degis'])) {
            $adet = max(0, min(SEPET_EN_FAZLA_ADET, (int) (sepet_ham()[$urunId] ?? 0) + max(-1, min(1, (int) $_POST['degis']))));
            if ($u !== null && $u['stok'] !== null) {
                $adet = min($adet, (int) $u['stok']);
            }
        }
        sepet_adet_yaz($urunId, $adet);
        $mesaj = 'Sepet güncellendi.';
    } elseif ($islem === 'sil') {
        sepet_adet_yaz($urunId, 0);
        $mesaj = 'Ürün sepetten çıkarıldı.';
    }
    $hesap = sepet_hesapla();
    if (json_istegi_mi()) {
        json_yanit(['ok' => $tamam, 'mesaj' => $mesaj, 'adet' => sepet_urun_sayisi(), 'ara_toplam' => fiyat_yaz($hesap['ara_toplam']), 'ara_toplam_sayi' => (float) $hesap['ara_toplam']], $tamam ? 200 : 422);
    }
    bildirim($mesaj, $tamam ? 'tamam' : 'hata');
    $geri = (string) ($_POST['geri'] ?? '');
    yonlendir(preg_match('~^/(?!/)[a-z0-9/\-?=&%]*$~i', $geri) ? $geri : '/sepet');
}

$hesap = sepet_hesapla();
if ($hesap['dusenler'] !== []) {
    bildirim('Satıştan kalkan ürünler sepetinizden çıkarıldı: ' . implode(', ', $hesap['dusenler']), 'hata');
}
vitrin_ust(['baslik' => 'Sepetim | ' . magaza('marka'), 'yol' => '/sepet', 'noindex' => true, 'govde' => 'sayfa-sepet']);
?>
<main id="ana" class="sepet">
  <h1>Sepetim<?php if ($hesap['kalemler'] !== []): ?> <span class="sepet-sayi"><?= sepet_urun_sayisi() ?> ürün</span><?php endif; ?></h1>
  <?php if ($hesap['kalemler'] === []): ?>
    <p class="bos">Sepetiniz boş.</p>
    <p><a class="dugme dugme-ana" href="/urunler">Ürünlere göz atın</a></p>
  <?php else: ?>
  <ul class="sepet-liste">
    <?php foreach ($hesap['kalemler'] as $k): $u = $k['urun']; ?>
    <li class="sepet-satir">
      <a class="sepet-gorsel" href="<?= e(urun_adresi($u)) ?>" tabindex="-1" aria-hidden="true"><?= urun_gorsel($k['gorsel'], '') ?></a>
      <div class="sepet-ad">
        <a href="<?= e(urun_adresi($u)) ?>"><?= e($u['ad']) ?></a>
        <small><?= e(fiyat_yaz($k['birim'])) ?> / adet</small>
      </div>
      <?php $enCok = $u['stok'] !== null ? min(SEPET_EN_FAZLA_ADET, (int) $u['stok']) : SEPET_EN_FAZLA_ADET; ?>
      <form method="post" action="/sepet" class="sepet-adet-form">
        <?= csrf_alan() ?><input type="hidden" name="islem" value="adet"><input type="hidden" name="urun" value="<?= (int) $u['id'] ?>">
        <button class="gizli" type="submit" tabindex="-1">Güncelle</button><?php /* Enter ile gönderimde ilk düğme bu olsun, −/+ değil */ ?>
        <div class="adet-kutu">
          <button class="adet-dugme" type="submit" name="degis" value="-1" aria-label="<?= e($u['ad']) ?> adedini bir azalt"<?= (int) $k['adet'] <= 1 ? ' title="Sıfıra inerse ürün sepetten çıkar"' : '' ?>>−</button>
          <label><span class="gizli"><?= e($u['ad']) ?> adedi</span><input type="number" name="adet" value="<?= (int) $k['adet'] ?>" min="0" max="<?= $enCok ?>" inputmode="numeric" data-otomatik-gonder></label>
          <button class="adet-dugme" type="submit" name="degis" value="1" aria-label="<?= e($u['ad']) ?> adedini bir artır"<?= (int) $k['adet'] >= $enCok ? ' disabled' : '' ?>>+</button>
        </div>
      </form>
      <strong class="sepet-tutar"><?= e(fiyat_yaz($k['tutar'])) ?></strong>
      <form method="post" action="/sepet" class="sepet-sil">
        <?= csrf_alan() ?><input type="hidden" name="islem" value="sil"><input type="hidden" name="urun" value="<?= (int) $u['id'] ?>">
        <button class="sepet-kaldir" type="submit" aria-label="<?= e($u['ad']) ?> ürününü sepetten çıkar">Kaldır</button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
  <aside class="sepet-ozet" aria-label="Sepet özeti">
    <dl>
      <dt>Ara toplam</dt><dd><?= e(fiyat_yaz($hesap['ara_toplam'])) ?></dd>
      <dt>Kargo</dt><dd><?= $hesap['kargo'] > 0 ? e(fiyat_yaz($hesap['kargo'])) : 'Bedava' ?></dd>
      <dt class="toplam">Toplam</dt><dd class="toplam"><?= e(fiyat_yaz($hesap['toplam'])) ?></dd>
    </dl>
    <?= kargo_bandi($hesap['ara_toplam']) ?>
    <a class="dugme dugme-ana dugme-tam" href="/odeme">Siparişi tamamla</a>
    <a class="dugme dugme-ikinci dugme-tam sepet-devam" href="/urunler">Alışverişe devam et</a>
  </aside>
  <?php endif; ?>
</main>
<?php
vitrin_alt();
