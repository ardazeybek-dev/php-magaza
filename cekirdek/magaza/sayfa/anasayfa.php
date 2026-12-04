<?php
declare(strict_types=1);

// Genel ana sayfa. Sitenin kendi tasarımı varsa SITE_KOK/sayfa/anasayfa.php bunun yerine açılır.
$giris = sayfa_kaydi('giris') ?? ['baslik' => '', 'icerik' => ''];
$oneCikan = urun_listesi(['one_cikan' => true], 12);
if ($oneCikan === []) {
    $oneCikan = urun_listesi([], 12);
}
$kapak = kapak_gorselleri(array_column($oneCikan, 'id'));
vitrin_ust([
    'baslik' => magaza('marka') . ' | ' . ($giris['baslik'] !== '' ? $giris['baslik'] : 'Çiftlikten kapınıza'),
    'aciklama' => mb_substr(trim(preg_replace('/\s+/u', ' ', $giris['icerik'])), 0, 160),
    'yol' => '/',
    'govde' => 'sayfa-ana',
]);
?>
<main id="ana">
  <section class="acilis">
    <h1><?= e($giris['baslik'] !== '' ? $giris['baslik'] : (string) magaza('marka')) ?></h1>
    <div class="acilis-metin"><?= paragraflar($giris['icerik']) ?></div>
    <p><a class="dugme dugme-ana" href="/urunler">Ürünleri görün</a></p>
  </section>
  <section class="katalog" aria-labelledby="katalog-baslik">
    <h2 id="katalog-baslik">Öne çıkanlar</h2>
    <div class="kartlar">
      <?php foreach ($oneCikan as $n => $u): ?><?= urun_karti($u, $kapak[(int) $u['id']] ?? null, $n % 4) ?><?php endforeach; ?>
    </div>
    <p><a class="metin-bag" href="/urunler">Tüm ürünler</a></p>
  </section>
</main>
<?php
vitrin_alt();
