<?php
declare(strict_types=1);

http_response_code(404);
vitrin_ust(['baslik' => 'Sayfa bulunamadı | ' . magaza('marka'), 'yol' => '/404', 'noindex' => true]);
?>
<main id="ana" class="tek-kolon">
  <h1>Bu sayfa burada değil</h1>
  <p>Adres değişmiş ya da ürün satıştan kalkmış olabilir.</p>
  <p class="dugmeler"><a class="dugme dugme-ana" href="/urunler">Ürünlere göz atın</a> <a class="dugme dugme-ikinci" href="/">Ana sayfa</a></p>
</main>
<?php
vitrin_alt();
