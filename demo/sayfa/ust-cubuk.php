<?php
// Demo mağazanın üst bölümü (cekirdek/magaza/sablon.php vitrin_ust içinden; $menu, $uye, $sepetAdet, $marka, $yol hazır).
?>
<header class="cubuk">
  <a class="cubuk-marka" href="/" aria-label="<?= e($marka) ?> ana sayfa">
    <img src="<?= e(varlik('assets/logo.png')) ?>" alt="" width="140" height="140">
    <span><b>Kavanoz</b>Dükkânı</span>
  </a>
  <nav class="cubuk-menu" aria-label="Ana menü">
    <?php foreach ($menu as $h => $etiket): ?><a href="<?= e($h) ?>"<?= str_starts_with($yol, $h) ? ' aria-current="page"' : '' ?>><?= e($etiket) ?></a><?php endforeach; ?>
  </nav>
  <div class="cubuk-sag">
    <a class="cubuk-hesap" href="<?= $uye ? '/hesabim' : '/giris' ?>"><?= $uye ? 'Hesabım' : 'Giriş yap' ?></a>
    <a class="cubuk-sepet" href="/sepet">Sepet<span class="sepet-adet" data-sepet-adet<?= $sepetAdet === 0 ? ' hidden' : '' ?>><?= $sepetAdet ?></span></a>
  </div>
</header>
