<?php
declare(strict_types=1);

$uye = uye();
if ($uye === null) {
    yonlendir('/giris?donus=/hesabim');
}
$s = vt()->prepare('SELECT * FROM siparisler WHERE uye_id = ? ORDER BY id DESC LIMIT 50');
$s->execute([(int) $uye['id']]);
$siparisler = $s->fetchAll();
vitrin_ust(['baslik' => 'Hesabım | ' . magaza('marka'), 'yol' => '/hesabim', 'noindex' => true, 'govde' => 'sayfa-hesap']);
?>
<main id="ana" class="tek-kolon hesap">
  <h1>Merhaba, <?= e(explode(' ', $uye['ad_soyad'])[0]) ?></h1>
  <?php if (horeca_acik() && $uye['tur'] === 'kurumsal'): ?>
    <div class="uyari">
      <?php if ($uye['horeca'] === 'onayli'): ?>
        <p><strong>HORECA üyeliğiniz onaylı.</strong> <a href="/horeca">HORECA kataloğuna gidin</a>.</p>
      <?php elseif ($uye['horeca'] === 'bekliyor'): ?>
        <p><strong>HORECA başvurunuz inceleniyor.</strong> Onaylandığında katalog burada açılır.</p>
      <?php elseif ($uye['horeca'] === 'red'): ?>
        <p>HORECA başvurunuz şu an için onaylanmadı. Bilgi için <a href="/iletisim">bize ulaşın</a>.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <section aria-labelledby="siparis-baslik">
    <h2 id="siparis-baslik">Siparişlerim</h2>
    <?php if ($siparisler === []): ?>
      <p class="bos">Henüz siparişiniz yok. <a href="/urunler">Ürünlere göz atın</a>.</p>
    <?php else: ?>
    <ul class="siparis-liste">
      <?php foreach ($siparisler as $sp): ?>
      <li>
        <a href="<?= e(siparis_sonuc_adresi($sp)) ?>"><strong><?= e($sp['no']) ?></strong></a>
        <span><?= e(date('d.m.Y', strtotime($sp['olusturma']))) ?></span>
        <span><?= e(SIPARIS_DURUMLARI[$sp['durum']]) ?></span>
        <span><?= e(fiyat_yaz($sp['toplam'])) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <section aria-labelledby="bilgi-baslik">
    <h2 id="bilgi-baslik">Bilgilerim</h2>
    <dl class="bilgi">
      <dt>Ad soyad</dt><dd><?= e($uye['ad_soyad']) ?></dd>
      <dt>E-posta</dt><dd><?= e($uye['eposta']) ?></dd>
      <dt>Telefon</dt><dd><?= e($uye['telefon']) ?></dd>
      <?php if ($uye['firma_unvan'] !== ''): ?><dt>Firma</dt><dd><?= e($uye['firma_unvan']) ?></dd><?php endif; ?>
    </dl>
    <p class="yardim">Bilgilerinizi değiştirmek ya da üyeliğinizi silmek için <a href="/iletisim">bize yazın</a>.</p>
  </section>
  <form method="post" action="/cikis"><?= csrf_alan() ?><button class="dugme dugme-ikinci" type="submit">Çıkış yap</button></form>
</main>
<?php
vitrin_alt();
