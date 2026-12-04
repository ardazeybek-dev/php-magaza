<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$id = (int) ($_GET['id'] ?? 0);
$uyeKayit = null;
if ($id > 0) {
    $s = vt()->prepare('SELECT * FROM uyeler WHERE id = ?');
    $s->execute([$id]);
    $uyeKayit = $s->fetch() ?: null;
    if ($uyeKayit === null) {
        yonlendir('/yonetim/uyeler');
    }
}
if ($uyeKayit !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? '');
    $horecaDurum = ['onayla' => 'onayli', 'reddet' => 'red', 'beklet' => 'bekliyor'][$islem] ?? null;
    if ($horecaDurum !== null && horeca_acik()) {
        vt()->prepare("UPDATE uyeler SET horeca = ?, tur = 'kurumsal' WHERE id = ?")->execute([$horecaDurum, $id]);
        olay_yaz('uye', 'HORECA ' . $horecaDurum . ' #' . $id);
        if ($horecaDurum === 'onayli' && $uyeKayit['horeca'] !== 'onayli' && function_exists('eposta_gonder')) {
            eposta_gonder((string) $uyeKayit['eposta'], 'HORECA başvurunuz onaylandı',
                "Merhaba {$uyeKayit['ad_soyad']},

" . ($uyeKayit['firma_unvan'] !== '' ? $uyeKayit['firma_unvan'] . ' için yaptığınız ' : 'Yaptığınız ') . "HORECA başvurusu onaylandı. Hesabınıza giriş yaparak ürün özelliklerini ve ambalaj seçeneklerini görebilirsiniz:
" . site_adresi() . "/horeca

" . magaza('marka') . "
" . firma_bilgisi('telefon'),
                (string) firma_bilgisi('eposta'));
        }
        bildirim($horecaDurum === 'onayli' ? 'Onaylandı. Üye HORECA kataloğunu artık görür.' : 'Kaydedildi.');
        yonlendir('/yonetim/uyeler?id=' . $id);
    }
    if ($islem === 'sil') {
        // Siparişler silinmez (fatura kaydı), üyeyle bağı kopar.
        vt()->prepare('DELETE FROM uyeler WHERE id = ?')->execute([$id]);
        bildirim('Üyelik silindi. Siparişleri kayıtlarda duruyor.');
        yonlendir('/yonetim/uyeler');
    }
}

panel_ust(panel_etiket('uyeler', 'Üyeler'), 'uyeler');
if ($uyeKayit !== null):
    $s = vt()->prepare('SELECT * FROM siparisler WHERE uye_id = ? ORDER BY id DESC LIMIT 50');
    $s->execute([$id]);
    $siparisler = $s->fetchAll();
    $durumAd = ['yok' => '', 'bekliyor' => 'HORECA onay bekliyor', 'onayli' => 'HORECA onaylı', 'red' => 'HORECA reddedildi'];
    ?>
<p><a class="geri" href="/yonetim/uyeler">← <?= e(panel_etiket('uyeler', 'Üyeler')) ?></a></p>
<h1><?= e($uyeKayit['firma_unvan'] !== '' ? $uyeKayit['firma_unvan'] : $uyeKayit['ad_soyad']) ?></h1>
<?php if ($uyeKayit['horeca'] !== 'yok'): ?><p class="aciklama"><strong><?= e($durumAd[$uyeKayit['horeca']]) ?></strong></p><?php endif; ?>
<dl class="bilgi-liste">
  <dt>Ad soyad</dt><dd><?= e($uyeKayit['ad_soyad']) ?></dd>
  <dt>E-posta</dt><dd><a href="mailto:<?= e($uyeKayit['eposta']) ?>"><?= e($uyeKayit['eposta']) ?></a></dd>
  <dt>Telefon</dt><dd><a href="tel:<?= e(tel_baglanti($uyeKayit['telefon'])) ?>"><?= e($uyeKayit['telefon']) ?></a> · <a href="<?= e(whatsapp_baglanti($uyeKayit['telefon'])) ?>" target="_blank" rel="noopener">WhatsApp</a></dd>
  <?php if ($uyeKayit['tur'] === 'kurumsal'): ?>
  <dt>Firma</dt><dd><?= e($uyeKayit['firma_unvan']) ?> (<?= e($uyeKayit['firma_turu']) ?>)</dd>
  <dt>Vergi</dt><dd><?= e($uyeKayit['vergi_dairesi']) ?> · <?= e($uyeKayit['vergi_no']) ?></dd>
  <dt>Adres</dt><dd><?= e($uyeKayit['adres']) ?>, <?= e($uyeKayit['ilce']) ?> / <?= e($uyeKayit['il']) ?></dd>
  <?php endif; ?>
  <dt>Üyelik</dt><dd><?= e(date('d.m.Y', strtotime($uyeKayit['olusturma']))) ?><?= $uyeKayit['ileti_izni'] ? ' · kampanya iletisine izin verdi' : '' ?></dd>
</dl>
<?php if (horeca_acik() && $uyeKayit['tur'] === 'kurumsal'): ?>
<form method="post" class="form-dugmeler">
  <?= csrf_alan() ?>
  <?php if ($uyeKayit['horeca'] !== 'onayli'): ?><button class="dugme dugme-birincil" name="islem" value="onayla" type="submit">HORECA onayla</button><?php endif; ?>
  <?php if ($uyeKayit['horeca'] !== 'red'): ?><button class="dugme dugme-ikincil" name="islem" value="reddet" type="submit"><?= $uyeKayit['horeca'] === 'onayli' ? 'Onayı kaldır' : 'Reddet' ?></button><?php endif; ?>
</form>
<?php endif; ?>
<h2>Siparişleri</h2>
<?php if ($siparisler === []): ?><p class="bos">Sipariş yok.</p><?php else: ?>
<ul class="liste"><?php foreach ($siparisler as $sp): ?><li class="satir"><div class="satir-metin"><strong><?= e($sp['no']) ?></strong><small><?= e(date('d.m.Y', strtotime($sp['olusturma']))) ?> · <?= e(SIPARIS_DURUMLARI[$sp['durum']]) ?> · <?= e(fiyat_yaz($sp['toplam'])) ?></small></div><a class="dugme dugme-ikincil" href="/yonetim/siparisler?id=<?= (int) $sp['id'] ?>">Aç</a></li><?php endforeach; ?></ul>
<?php endif; ?>
<form method="post" class="sil-form" data-sil="Bu üyelik silinsin mi? Siparişleri kayıtlarda kalır." data-sil-dugme="Evet, üyeliği sil"><?= csrf_alan() ?><button class="dugme dugme-tehlike" name="islem" value="sil" type="submit">Üyeliği sil</button></form>
<?php else:
    $bekleyen = horeca_acik() ? (int) vt()->query("SELECT COUNT(*) FROM uyeler WHERE horeca = 'bekliyor'")->fetchColumn() : 0;
    $suzgec = adres_metni('s');
    $kosul = match ($suzgec) {
        'bekliyor' => "horeca = 'bekliyor'",
        'horeca'   => "horeca = 'onayli'",
        default    => '1=1',
    };
    $liste = vt()->query("SELECT * FROM uyeler WHERE {$kosul} ORDER BY horeca = 'bekliyor' DESC, id DESC LIMIT 300")->fetchAll();
    ?>
<h1><?= e(panel_etiket('uyeler', 'Üyeler')) ?></h1>
<?php if (horeca_acik()): ?>
<nav class="sekmeler" aria-label="Üye türü">
  <a href="/yonetim/uyeler"<?= $suzgec === '' ? ' aria-current="page"' : '' ?>>Tümü</a>
  <a href="/yonetim/uyeler?s=bekliyor"<?= $suzgec === 'bekliyor' ? ' aria-current="page"' : '' ?>>Onay bekleyen <span class="sayi"><?= $bekleyen ?></span></a>
  <a href="/yonetim/uyeler?s=horeca"<?= $suzgec === 'horeca' ? ' aria-current="page"' : '' ?>>HORECA onaylı</a>
</nav>
<?php endif; ?>
<?php if ($liste === []): ?><p class="bos">Üye yok.</p><?php else: ?>
<ul class="liste">
<?php foreach ($liste as $u): ?>
  <li class="satir">
    <div class="satir-metin">
      <strong><?= e($u['firma_unvan'] !== '' ? $u['firma_unvan'] . ' · ' . $u['ad_soyad'] : $u['ad_soyad']) ?></strong>
      <?php if ($u['horeca'] === 'bekliyor'): ?><span class="etiket etiket-ornek">Onay bekliyor</span><?php elseif ($u['horeca'] === 'onayli'): ?><span class="etiket etiket-tamam">HORECA</span><?php endif; ?>
      <small><?= e($u['eposta']) ?> · <?= e(date('d.m.Y', strtotime($u['olusturma']))) ?></small>
    </div>
    <a class="dugme dugme-ikincil" href="/yonetim/uyeler?id=<?= (int) $u['id'] ?>">Aç</a>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php endif;
panel_alt();
