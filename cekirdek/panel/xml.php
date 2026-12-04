<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

if (magaza('xml') === null) {
    hata_sayfasi(404, 'Sayfa bulunamadı', 'Bu mağazada XML eşitleme yok.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['islem'] ?? '') === 'esitle') {
    // Oturum kilidi açılsın: uzun eşitleme sırasında panelin diğer sekmeleri donmasın.
    session_write_close();
    try {
        $o = xml_esitle();
        oturum_baslat();
        bildirim("Ürünler güncellendi: {$o['yeni']} yeni, {$o['guncel']} güncellendi" . ($o['kapanan'] ? ", {$o['kapanan']} ürün kaynakta olmadığı için satıştan kalktı" : '') . '.'
            . ($o['hata'] ? ' ' . count($o['hata']) . ' ürünün fotoğrafı inemedi, bir sonraki güncellemede yeniden denenecek.' : ''));
    } catch (Throwable $h) {
        error_log('XML eşitleme: ' . $h);
        oturum_baslat();
        bildirim(str_contains($h->getMessage(), 'zaten çalışıyor') ? $h->getMessage() : 'Kaynak siteye ulaşılamadı, ürünler değişmedi. Biraz sonra yeniden deneyin.', 'hata');
    }
    yonlendir('/yonetim/xml');
}

$son = ayar('xml_son');
$ozet = json_decode(ayar('xml_ozet', '{}'), true) ?: [];
$adet = vt()->query('SELECT COUNT(*) AS toplam, SUM(aktif) AS satista, SUM(stok = 0) AS tukenen FROM urunler WHERE xml_kaynak = 1')->fetch();
panel_ust(panel_etiket('xml', 'XML eşitleme'), 'xml');
?>
<h1><?= e(panel_etiket('xml', 'XML eşitleme')) ?></h1>
<p class="aciklama">Ürünlerin adı, fiyatı, stoğu, açıklaması ve fotoğrafları tanımlı XML kaynağından gelir. Site bunu her gece kendisi yapar. Kaynak sitede bir değişiklik yaptıysanız ve hemen görmek istiyorsanız aşağıdaki düğmeye dokunun.</p>
<dl class="ozet-liste">
  <div><dt>Son güncelleme</dt><dd><?= $son !== '' ? e(date('d.m.Y H:i', strtotime($son))) : 'Henüz yapılmadı' ?></dd></div>
  <div><dt>Satıştaki ürün</dt><dd><?= (int) $adet['satista'] ?> / <?= (int) $adet['toplam'] ?></dd></div>
  <div><dt>Stoğu biten</dt><dd><?= (int) $adet['tukenen'] ?></dd></div>
  <?php if (!empty($ozet['hata'])): ?><div><dt>Fotoğrafı inemeyen</dt><dd><?= count($ozet['hata']) ?> ürün</dd></div><?php endif; ?>
</dl>
<form method="post" class="form" data-bekle="Ürünler güncelleniyor, bu birkaç dakika sürebilir…">
  <?= csrf_alan() ?>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" name="islem" value="esitle" type="submit"><?= panel_simge('yenile') ?> Şimdi güncelle</button></div>
</form>
<p class="aciklama">Fotoğraflar yalnızca kaynak sitede değiştiyse yeniden indirilir, bu yüzden güncelleme genellikle bir dakikadan kısa sürer. Bu ürünlerin adını veya fiyatını buradaki panelden değiştirirseniz bir sonraki güncellemede kaynaktaki hâline döner; kalıcı değişikliği kaynak sitede yapın.</p>
<?php panel_alt();
