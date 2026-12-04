<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$ayar = panel_ayar();
$yapilacaklar = ($ayar['yapilacaklar'])();
panel_ust('Ana ekran', 'ana');
?>
<div class="tur-davet" data-tur-davet hidden>
  <div><strong>Panele hoş geldiniz</strong><small>Kısa bir turla her şeyin yerini ve nasıl kullanıldığını gösterelim. İstediğiniz yerde kapatabilirsiniz.</small></div>
  <div class="tur-davet-dugmeler">
    <button class="dugme dugme-birincil" type="button" data-tur-baslat>Turu başlat</button>
    <button class="dugme dugme-sessiz-koyu" type="button" data-tur-gec>Şimdilik geç</button>
  </div>
</div>
<div class="karsilama">
  <div>
    <p>Hoş geldiniz</p>
    <h1>Ne yapmak istiyorsunuz?</h1>
  </div>
  <a class="dugme dugme-vurgu" href="/" target="_blank" rel="noopener"><?= panel_simge('dis') ?>Siteyi Gör</a>
</div>
<div class="kisayollar">
<?php foreach ($ayar['menu'] as $m): if (empty($m['foto'])) { continue; } ?>
  <a class="kisayol" href="<?= e($m['yol']) ?>">
    <span class="kisayol-foto"><?= foto_img($m['foto']) ?></span>
    <span class="kisayol-yazi">
      <strong><?= e($m['etiket']) ?></strong>
      <small><?= e($m['aciklama']) ?></small>
    </span>
  </a>
<?php endforeach; ?>
</div>
<?php if ($yapilacaklar !== []): ?>
<section class="sirada" aria-labelledby="sirada-baslik">
  <h2 id="sirada-baslik">Sırada bekleyenler</h2>
  <ul>
  <?php foreach ($yapilacaklar as [$metin, $yol]): ?>
    <li><a href="<?= e($yol) ?>"><?= e($metin) ?><span aria-hidden="true">→</span></a></li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<h2 class="diger-baslik">Diğer işler</h2>
<div class="diger-isler">
<?php foreach ($ayar['menu'] as $m): if (!empty($m['foto'])) { continue; } ?>
  <a href="<?= e($m['yol']) ?>"><?= panel_simge($m['simge']) ?><span><strong><?= e($m['etiket']) ?></strong><small><?= e($m['aciklama']) ?></small></span></a>
<?php endforeach; ?>
  <a href="/yonetim/yardim"><?= panel_simge('yardim') ?><span><strong>Yardım</strong><small>Adım adım anlatım, fotoğraf ölçüleri</small></span></a>
  <a href="/yonetim/sifre"><?= panel_simge('kilit') ?><span><strong>Şifre</strong><small>Giriş şifrenizi değiştirin</small></span></a>
</div>
<form method="post" action="/yonetim/cikis" class="cikis-form">
  <?= csrf_alan() ?>
  <button class="dugme dugme-ikincil" type="submit">Çıkış yap</button>
</form>
<?php
panel_alt();
