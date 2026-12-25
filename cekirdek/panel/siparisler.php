<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$id = (int) ($_GET['id'] ?? 0);
$siparis = $id > 0 ? siparis_bul($id) : null;
if ($id > 0 && $siparis === null) {
    yonlendir('/yonetim/siparisler');
}

if ($siparis !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? '');
    if ($islem === 'odendi') {
        // Havale ulaştı ya da ödeme elle doğrulandı: stok bir kez düşer.
        if (siparis_odendi($id, 'Panelden elle onaylandı')) {
            bildirim('Ödeme alındı olarak işaretlendi.');
        } else {
            bildirim('Bu sipariş zaten ödeme bekler durumda değil.', 'hata');
        }
        yonlendir('/yonetim/siparisler?id=' . $id);
    }
    if (str_starts_with($islem, 'geliver_') && geliver_acik()) {
        try {
            if ($islem === 'geliver_olustur' && $siparis['geliver_id'] === '') {
                $desi = (float) str_replace(',', '.', (string) ($_POST['desi'] ?? '0'));
                geliver_gonderi_olustur($siparis, $desi > 0 && $desi < 1000 ? $desi : null);
                bildirim('Gönderi açıldı. Kargo teklifleri birkaç saniye içinde aşağıda görünür.');
            } elseif ($islem === 'geliver_al' && $siparis['geliver_id'] !== '' && $siparis['etiket_adresi'] === '') {
                geliver_satin_al($siparis, (string) ($_POST['teklif'] ?? ''));
                bildirim('Kargo etiketi alındı, sipariş "Kargoda" oldu. Müşteriye takip numarası e-postayla gitti.');
            } elseif ($islem === 'geliver_iptal' && $siparis['etiket_adresi'] === '') {
                geliver_iptal($siparis);
                bildirim('Gönderi kaldırıldı. İsterseniz yeniden oluşturabilirsiniz.');
            } elseif ($islem === 'geliver_yenile' && $siparis['geliver_id'] !== '') {
                bildirim('Kargo durumu: ' . geliver_durum_yenile($siparis));
            }
        } catch (GeliverHatasi $h) {
            bildirim($h->getMessage(), 'hata');
        }
        yonlendir('/yonetim/siparisler?id=' . $id . '#kargo');
    }
    if ($islem === 'kaydet') {
        $durum = (string) ($_POST['durum'] ?? '');
        // Sayfa açıkken ödeme gelmiş olabilir: seçime dokunulmadıysa sipariş şimdiki durumunda kalır.
        $onceki = (string) ($_POST['onceki'] ?? $siparis['durum']);
        if ($durum === $onceki) {
            $durum = $siparis['durum'];
        }
        $odenmemis = $siparis['odeme_zamani'] === null && in_array($siparis['durum'], ['odeme_bekliyor', 'iptal'], true);
        $takipAdres = trim((string) ($_POST['takip_adresi'] ?? ''));
        if (!isset(SIPARIS_DURUMLARI[$durum])) {
            bildirim('Geçersiz durum.', 'hata');
        } elseif ($durum !== $siparis['durum'] && $onceki !== $siparis['durum']) {
            bildirim('Siz sayfadayken siparişin durumu "' . SIPARIS_DURUMLARI[$siparis['durum']] . '" oldu, kaydedilmedi. Güncel hâline bakıp yeniden deneyin.', 'hata');
        } elseif ($odenmemis && in_array($durum, ['odendi', 'hazirlaniyor', 'kargoda', 'teslim'], true)) {
            bildirim($siparis['durum'] === 'iptal'
                ? 'Bu siparişin ödemesi alınmamıştı. Önce "Ödeme bekleniyor" yapıp kaydedin, sonra "Ödeme alındı" düğmesini kullanın, stok da düşsün.'
                : 'Ödeme alındıysa "Ödeme alındı" düğmesini kullanın, stok da düşsün.', 'hata');
        } elseif ($durum === 'odeme_bekliyor' && $siparis['odeme_zamani'] !== null) {
            bildirim('Ödemesi alınmış sipariş yeniden "Ödeme bekleniyor" yapılamaz, stok ikinci kez düşerdi.', 'hata');
        } elseif ($takipAdres !== '' && !preg_match('~^https?://\S+$~i', $takipAdres)) {
            bildirim('Takip adresi https:// ile başlamalı.', 'hata');
        } else {
            // Son denetim veritabanında: bu satırla okuma arasında gelen ödeme de ezilmez.
            vt()->prepare('UPDATE siparisler SET durum = IF(durum = ?, ?, durum), kargo_firma = ?, takip_no = ?, takip_adresi = ?, panel_notu = ? WHERE id = ?')->execute([
                $siparis['durum'], $durum, mb_substr(trim((string) ($_POST['kargo_firma'] ?? '')), 0, 60), mb_substr(trim((string) ($_POST['takip_no'] ?? '')), 0, 60),
                mb_substr($takipAdres, 0, 300), mb_substr(trim((string) ($_POST['panel_notu'] ?? '')), 0, 5000), $id,
            ]);
            $odenmisti = in_array($siparis['durum'], ['odendi', 'hazirlaniyor', 'kargoda', 'teslim'], true);
            bildirim($odenmisti && in_array($durum, ['iptal', 'iade'], true)
                ? 'Kaydedildi. Stok kendiliğinden artmaz: ürün yeniden satılacaksa adedini Ürünler ekranından artırın.'
                : 'Kaydedildi.');
            if ($durum === 'kargoda' && $siparis['durum'] !== 'kargoda' && ($guncel = siparis_bul($id)) !== null) {
                // Elle kargoya verilen siparişte de müşteri takip bilgisini e-postayla alır.
                siparis_epostasi($guncel, 'kargoda');
                bildirim('Kaydedildi. Müşteriye kargo e-postası gitti.');
            }
        }
        yonlendir('/yonetim/siparisler?id=' . $id);
    }
}

panel_ust(panel_etiket('siparisler', 'Siparişler'), 'siparisler');
if ($siparis !== null):
    $kalemler = siparis_kalemleri($id);
    ?>
<p><a class="geri" href="/yonetim/siparisler">← <?= e(panel_etiket('siparisler', 'Siparişler')) ?></a></p>
<h1>Sipariş <?= e($siparis['no']) ?></h1>
<p class="aciklama"><?= e(date('d.m.Y H:i', strtotime($siparis['olusturma']))) ?> · <?= $siparis['odeme'] === 'kart' ? 'Kartla ödeme' : 'Havale / EFT' ?> · <strong><?= e(SIPARIS_DURUMLARI[$siparis['durum']]) ?></strong><?= $siparis['odeme_zamani'] ? ' · ödeme ' . e(date('d.m.Y H:i', strtotime($siparis['odeme_zamani']))) : '' ?></p>
<?php if ($siparis['durum'] === 'odeme_bekliyor'): ?>
<div class="ornek-uyari">
  <?php if ($siparis['odeme'] === 'havale'): ?>
    <strong>Havale bekleniyor.</strong> Hesabınıza <?= e(fiyat_yaz($siparis['toplam'])) ?> geldiyse işaretleyin, stok düşer.
  <?php else: ?>
    <strong>Kartla ödeme tamamlanmadı.</strong> Müşteri ödeme sayfasından çıkmış olabilir. PayTR panelinde ödeme görünüyorsa işaretleyin.
  <?php endif; ?>
  <form method="post" data-sil="<?= e($siparis['no']) ?> siparişinin ödemesi alındı olarak işaretlensin mi?" data-sil-dugme="Evet, ödeme alındı"><?= csrf_alan() ?><button class="dugme dugme-birincil" name="islem" value="odendi" type="submit">Ödeme alındı</button></form>
</div>
<?php endif; ?>
<section class="siparis-bolum">
  <h2>Ürünler</h2>
  <table class="olcu-tablo">
    <thead><tr><th>Ürün</th><th>Adet</th><th>Birim</th><th>Tutar</th></tr></thead>
    <tbody>
    <?php foreach ($kalemler as $k): ?><tr><td><?= e($k['ad']) ?><?= $k['kod'] !== '' ? ' <small>(' . e($k['kod']) . ')</small>' : '' ?></td><td><?= (int) $k['adet'] ?></td><td><?= e(fiyat_yaz($k['birim_fiyat'])) ?></td><td><?= e(fiyat_yaz((float) $k['birim_fiyat'] * (int) $k['adet'])) ?></td></tr><?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="3">Ara toplam</td><td><?= e(fiyat_yaz($siparis['ara_toplam'])) ?></td></tr>
      <tr><td colspan="3">Kargo (<?= e(rtrim(rtrim((string) $siparis['desi'], '0'), '.')) ?> desi)</td><td><?= (float) $siparis['kargo'] > 0 ? e(fiyat_yaz($siparis['kargo'])) : 'Bedava' ?></td></tr>
      <tr><th colspan="3">Toplam</th><th><?= e(fiyat_yaz($siparis['toplam'])) ?></th></tr>
    </tfoot>
  </table>
</section>
<section class="siparis-bolum">
  <h2>Teslimat</h2>
  <p><strong><?= e($siparis['ad_soyad']) ?></strong><br><?= nl2br(e($siparis['adres'])) ?><br><?= e($siparis['ilce']) ?> / <?= e($siparis['il']) ?></p>
  <p><a href="tel:<?= e(tel_baglanti($siparis['telefon'])) ?>"><?= e($siparis['telefon']) ?></a> · <a href="mailto:<?= e($siparis['eposta']) ?>"><?= e($siparis['eposta']) ?></a> · <a href="<?= e(whatsapp_baglanti($siparis['telefon'])) ?>" target="_blank" rel="noopener">WhatsApp</a></p>
  <?php if ($siparis['musteri_notu'] !== ''): ?><p><strong>Müşteri notu:</strong> <?= e($siparis['musteri_notu']) ?></p><?php endif; ?>
</section>
<section class="siparis-bolum">
  <h2>Fatura</h2>
  <p><?= $siparis['fatura_tur'] === 'kurumsal' ? 'Kurumsal' : 'Bireysel' ?>: <strong><?= e($siparis['fatura_ad']) ?></strong><br>
  <?php if ($siparis['fatura_tur'] === 'kurumsal'): ?>Vergi dairesi: <?= e($siparis['vergi_dairesi']) ?> · Vergi no: <?= e($siparis['vergi_no']) ?><br><?php elseif ($siparis['tc_no'] !== ''): ?>T.C. no: <?= e($siparis['tc_no']) ?><br><?php endif; ?>
  Adres: <?= $siparis['fatura_adres'] !== '' ? e($siparis['fatura_adres']) : 'Teslimat adresiyle aynı' ?></p>
</section>
<?php if (geliver_acik() && $siparis['durum'] !== 'odeme_bekliyor'): ?>
<section class="siparis-bolum" id="kargo">
  <h2>Kargo (Geliver)<?= geliver_ayar()['test'] ? ' <span class="etiket etiket-ornek">Deneme modu</span>' : '' ?></h2>
  <?php if ($siparis['etiket_adresi'] !== ''): ?>
    <p><?= $siparis['kargo_firma'] !== '' ? e($siparis['kargo_firma']) . ' · ' : '' ?>Takip no: <strong><?= e($siparis['takip_no']) ?></strong></p>
    <div class="form-dugmeler">
      <a class="dugme dugme-birincil" href="<?= e($siparis['etiket_adresi']) ?>" target="_blank" rel="noopener">Etiketi yazdır</a>
      <?php if ($siparis['takip_adresi'] !== ''): ?><a class="dugme dugme-ikincil" href="<?= e($siparis['takip_adresi']) ?>" target="_blank" rel="noopener">Kargoyu izle</a><?php endif; ?>
      <form method="post"><?= csrf_alan() ?><button class="dugme dugme-ikincil" name="islem" value="geliver_yenile" type="submit">Durumu yenile</button></form>
    </div>
    <p class="yardim">Etiketi yazdırıp koliye yapıştırın. Kargo teslim edilince "Durumu yenile" siparişi kendiliğinden "Teslim edildi" yapar.</p>
  <?php elseif ($siparis['geliver_id'] === ''):
      $onerilen = rtrim(rtrim(number_format(max(1, (float) $siparis['desi']), 2, '.', ''), '0'), '.'); ?>
    <p>Kargo etiketini buradan alırsınız: önce teklifleri getirin, sonra size uyan kargo firmasını seçin. Ücret Geliver bakiyenizden düşer.</p>
    <form method="post" class="form">
      <?= csrf_alan() ?>
      <div class="alan"><label for="desi">Koli desisi</label><input id="desi" name="desi" inputmode="decimal" value="<?= e($onerilen) ?>"><p class="yardim">Siparişteki ürünlerden hesaplandı. Koli farklıysa düzeltin (en × boy × yükseklik / 3000).</p></div>
      <div class="form-dugmeler"><button class="dugme dugme-birincil" name="islem" value="geliver_olustur" type="submit">Kargo tekliflerini getir</button></div>
    </form>
  <?php else:
      try {
          $teklif = geliver_teklifler(geliver_gonderi($siparis['geliver_id']));
          $teklifHata = '';
      } catch (GeliverHatasi $h) {
          $teklif = ['liste' => [], 'yuzde' => 0];
          $teklifHata = $h->getMessage();
      } ?>
    <?php if ($teklifHata !== ''): ?><p class="bildirim bildirim-hata"><?= e($teklifHata) ?></p><?php endif; ?>
    <?php if ($teklif['liste'] === []): ?>
      <p>Kargo firmalarından teklif bekleniyor<?= $teklif['yuzde'] > 0 ? ' (%' . (int) $teklif['yuzde'] . ')' : '' ?>. Birkaç saniye sonra <a href="/yonetim/siparisler?id=<?= (int) $id ?>#kargo">sayfayı yenileyin</a>.</p>
    <?php else: ?>
      <ul class="liste">
      <?php foreach ($teklif['liste'] as $n => $t): ?>
        <li class="satir">
          <div class="satir-metin"><strong><?= e($t['firma']) ?></strong><?= $n === 0 ? ' <span class="etiket etiket-tamam">En uygun</span>' : '' ?><small><?= e($t['hizmet']) ?><?= $t['sure'] !== '' ? ' · ' . e($t['sure']) : '' ?></small></div>
          <form method="post" data-sil="<?= e($t['firma']) ?> ile <?= e(fiyat_yaz($t['tutar'])) ?> ödenerek etiket alınsın mı?" data-sil-dugme="Evet, etiketi al">
            <?= csrf_alan() ?><input type="hidden" name="teklif" value="<?= e($t['id']) ?>">
            <button class="dugme dugme-birincil" name="islem" value="geliver_al" type="submit"><?= e(fiyat_yaz($t['tutar'])) ?> · Etiketi al</button>
          </form>
        </li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <form method="post"><?= csrf_alan() ?><button class="dugme dugme-ikincil" name="islem" value="geliver_iptal" type="submit">Vazgeç, gönderiyi kaldır</button></form>
  <?php endif; ?>
</section>
<?php endif; ?>
<form method="post" class="form">
  <?= csrf_alan() ?>
  <fieldset>
    <legend>Durum ve kargo</legend>
    <input type="hidden" name="onceki" value="<?= e($siparis['durum']) ?>">
    <div class="alan"><label for="durum">Durum</label><select id="durum" name="durum"><?php foreach (SIPARIS_DURUMLARI as $kod => $ad): ?><option value="<?= e($kod) ?>"<?= $kod === $siparis['durum'] ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select></div>
    <div class="alan"><label for="kargo_firma">Kargo firması</label><input id="kargo_firma" name="kargo_firma" maxlength="60" value="<?= e($siparis['kargo_firma']) ?>"></div>
    <div class="alan"><label for="takip_no">Takip numarası</label><input id="takip_no" name="takip_no" maxlength="60" value="<?= e($siparis['takip_no']) ?>"><p class="yardim">Müşteri sipariş sayfasında görür.</p></div>
    <div class="alan"><label for="takip_adresi">Takip adresi</label><input id="takip_adresi" name="takip_adresi" type="url" maxlength="300" value="<?= e($siparis['takip_adresi']) ?>" placeholder="https://"></div>
    <div class="alan"><label for="panel_notu">Kendi notunuz</label><textarea id="panel_notu" name="panel_notu" rows="2" maxlength="5000"><?= e($siparis['panel_notu']) ?></textarea><p class="yardim">Yalnız panelde görünür.</p></div>
  </fieldset>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" name="islem" value="kaydet" type="submit">Kaydet</button></div>
</form>
<p><a href="<?= e(siparis_sonuc_adresi($siparis)) ?>" target="_blank" rel="noopener">Müşterinin gördüğü sipariş sayfası</a></p>
<?php else:
    $sekmeler = [
        'yeni'     => ['Yeni', "durum = 'odendi' OR (durum = 'odeme_bekliyor' AND odeme = 'havale')"],
        'hazirlik' => ['Hazırlanıyor', "durum = 'hazirlaniyor'"],
        'kargo'    => ['Kargoda', "durum = 'kargoda'"],
        'biten'    => ['Tamamlanan', "durum IN ('teslim','iptal','iade')"],
        'yarim'    => ['Ödenmemiş', "durum = 'odeme_bekliyor' AND odeme = 'kart'"],
        'tum'      => ['Tümü', '1=1'],
    ];
    $sekme = adres_metni('s');
    $sekme = isset($sekmeler[$sekme]) ? $sekme : 'yeni';
    $sayilar = [];
    foreach ($sekmeler as $k => [, $kosul]) {
        $sayilar[$k] = (int) vt()->query("SELECT COUNT(*) FROM siparisler WHERE {$kosul}")->fetchColumn();
    }
    $liste = vt()->query("SELECT * FROM siparisler WHERE {$sekmeler[$sekme][1]} ORDER BY id DESC LIMIT 200")->fetchAll();
    ?>
<h1><?= e(panel_etiket('siparisler', 'Siparişler')) ?></h1>
<nav class="sekmeler" aria-label="Sipariş durumu">
  <?php foreach ($sekmeler as $k => [$ad]): ?><a href="/yonetim/siparisler?s=<?= $k ?>"<?= $k === $sekme ? ' aria-current="page"' : '' ?>><?= e($ad) ?> <span class="sayi"><?= $sayilar[$k] ?></span></a><?php endforeach; ?>
</nav>
<?php if ($sekme === 'yarim'): ?><p class="aciklama">Müşterinin ödeme sayfasında yarıda bıraktığı siparişler. Ödeme gelmediyse bir şey yapmanıza gerek yok.</p><?php endif; ?>
<?php if ($liste === []): ?>
  <p class="bos">Bu bölümde sipariş yok.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($liste as $sp): ?>
  <li class="satir siparis-satir durum-<?= e($sp['durum']) ?>">
    <span class="siparis-harf" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(trim((string) $sp['ad_soyad']), 0, 1))) ?></span>
    <div class="satir-metin">
      <strong><?= e($sp['no']) ?> · <?= e($sp['ad_soyad']) ?></strong>
      <span class="etiket<?= $sp['durum'] === 'odendi' ? ' etiket-tamam' : ($sp['durum'] === 'odeme_bekliyor' ? ' etiket-ornek' : '') ?>"><?= e(SIPARIS_DURUMLARI[$sp['durum']]) ?><?= $sp['durum'] === 'odeme_bekliyor' && $sp['odeme'] === 'havale' ? ' (havale)' : '' ?></span>
      <small><?= e(date('d.m.Y H:i', strtotime($sp['olusturma']))) ?> · <?= e($sp['il']) ?><span class="siparis-tutar-ic"> · <?= e(fiyat_yaz($sp['toplam'])) ?></span></small>
    </div>
    <strong class="siparis-tutar"><?= e(fiyat_yaz($sp['toplam'])) ?></strong>
    <a class="dugme dugme-ikincil" href="/yonetim/siparisler?id=<?= (int) $sp['id'] ?>">Aç</a>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php endif;
panel_alt();
