<?php
declare(strict_types=1);

$telefon = firma_bilgisi('telefon');
$whatsapp = ayar('whatsapp');
vitrin_ust([
    'baslik' => 'İletişim | ' . magaza('marka'),
    'aciklama' => magaza('marka') . ' iletişim: telefon, WhatsApp, e-posta ve adres.',
    'yol' => '/iletisim',
    'govde' => 'sayfa-iletisim',
]);
?>
<main id="ana" class="iletisim">
  <div class="iletisim-sol">
  <h1>Bize ulaşın</h1>
  <div class="iletisim-hucreler">
    <a class="hucre" href="tel:<?= e(tel_baglanti($telefon)) ?>"><span>Telefon</span><strong><?= e($telefon) ?></strong></a>
    <?php if ($whatsapp !== ''): ?><a class="hucre" href="<?= e(whatsapp_baglanti($whatsapp)) ?>" target="_blank" rel="noopener"><span>WhatsApp</span><strong><?= e($whatsapp) ?></strong></a><?php endif; ?>
    <a class="hucre" href="mailto:<?= e(firma_bilgisi('eposta')) ?>"><span>E-posta</span><strong><?= e(firma_bilgisi('eposta')) ?></strong></a>
  </div>
  <address><?= e(firma_bilgisi('firma_unvan')) ?><br><?= e(firma_bilgisi('adres')) ?></address>
  </div>
  <iframe class="harita" title="Konum" src="https://www.google.com/maps?q=<?= e(rawurlencode(firma_bilgisi('adres'))) ?>&amp;output=embed" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
</main>
<?php
vitrin_alt();
