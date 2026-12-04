<?php
declare(strict_types=1);

// HORECA: fiyat, sepet, kargo yok. Onaylı kurumsal üye ürün ve ambalajları görür, WhatsApp / e-postayla alım yapar.
$tanitim = sayfa_kaydi('horeca') ?? ['baslik' => 'HORECA', 'icerik' => ''];
$uye = uye();
$onayli = horeca_onayli();
$urunler = $onayli ? urun_listesi(['satis' => 'horeca'], 200) : [];
$kapak = kapak_gorselleri(array_column($urunler, 'id'));
$firma = $uye['firma_unvan'] ?? '';
vitrin_ust([
    'baslik' => ($tanitim['baslik'] !== '' ? $tanitim['baslik'] : 'HORECA') . ' | ' . magaza('marka'),
    'aciklama' => 'Otel, restoran, kafe ve pastaneler için büyük ambalajlı ürünler.',
    'yol' => '/horeca',
    'govde' => 'sayfa-horeca',
]);
?>
<main id="ana" class="horeca">
  <section class="horeca-bas">
    <h1><?= e($tanitim['baslik'] !== '' ? $tanitim['baslik'] : 'HORECA') ?></h1>
    <?= paragraflar($tanitim['icerik']) ?>
  </section>
  <?php if (!$onayli): ?>
    <section class="horeca-kapi">
      <?php if ($uye === null): ?>
        <p>Ürün ve ambalaj bilgileri onaylı işletme üyelerimize açıktır.</p>
        <p class="dugmeler"><a class="dugme dugme-ana" href="/kayit?tur=horeca">İşletme olarak başvurun</a> <a class="dugme dugme-ikinci" href="/giris?donus=/horeca">Giriş yapın</a></p>
      <?php elseif ($uye['tur'] !== 'kurumsal' || $uye['horeca'] === 'yok'): ?>
        <p>Bireysel üyeliğinizle HORECA kataloğu açılmaz. İşletmeniz adına başvurmak için bize yazın.</p>
        <?= iletisim_dugmeleri('HORECA başvurusu: ' . $uye['ad_soyad']) ?>
      <?php elseif ($uye['horeca'] === 'bekliyor'): ?>
        <p><strong>Başvurunuz inceleniyor.</strong> Onayladığımızda katalog bu sayfada açılır. Acele ederseniz bize yazın.</p>
        <?= iletisim_dugmeleri('HORECA başvurusu: ' . $firma) ?>
      <?php else: ?>
        <p>Başvurunuz şu an için onaylanmadı. Ayrıntı için bize ulaşabilirsiniz.</p>
        <?= iletisim_dugmeleri('HORECA başvurusu: ' . $firma) ?>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <section class="horeca-katalog" aria-label="HORECA ürünleri">
      <?php foreach (urun_gruplari($urunler) as $grup => $liste): $ilk = $liste[0]; ?>
      <article class="horeca-urun">
        <a class="horeca-gorsel" href="<?= e(urun_adresi($ilk)) ?>" tabindex="-1" aria-hidden="true"><?= urun_gorsel($kapak[(int) $ilk['id']] ?? null, '') ?></a>
        <div>
          <h2><a href="<?= e(urun_adresi($ilk)) ?>"><?= e($grup) ?></a></h2>
          <?php if (trim($ilk['kisa']) !== ''): ?><p><?= e(mb_strimwidth($ilk['kisa'], 0, 260, '…')) ?></p><?php endif; ?>
          <ul class="ambalajlar">
            <?php foreach ($liste as $u): ?><li><strong><?= e($u['gramaj']) ?></strong> <?= e($u['ambalaj']) ?></li><?php endforeach; ?>
          </ul>
          <?= iletisim_dugmeleri('HORECA sipariş: ' . $grup . ($firma !== '' ? ' (' . $firma . ')' : '')) ?>
        </div>
      </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
<?php
vitrin_alt();
