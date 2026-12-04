<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';

oturum_baslat();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (oturum_gecerli_mi()) {
    yonlendir('/yonetim/');
}

$bilgi = bildirim_al();
$hata = $bilgi['mesaj'] ?? '';
$kullanici = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!post_duz_mu()) {
        hata_sayfasi(400, 'Geçersiz istek', 'Bu istek işlenemedi. Sayfayı yenileyip yeniden deneyin.');
    }
    $ip = istemci_ip();
    $kullanici = trim((string) ($_POST['kullanici'] ?? ''));
    if (!csrf_gecerli()) {
        // Sayfa uzun süre açık kaldıysa çıkmaza düşürme, formu tazeleyip yeniden sor.
        http_response_code(403);
        $hata = 'Sayfa uzun süre açık kaldığı için yenilendi. Lütfen şifrenizi yazıp yeniden giriş yapın.';
    } elseif (giris_engelli_mi($ip)) {
        http_response_code(429);
        $hata = 'Çok fazla hatalı deneme yapıldı. Lütfen 15 dakika sonra yeniden deneyin.';
    } elseif (giris_yap($kullanici, (string) ($_POST['parola'] ?? ''))) {
        yonlendir('/yonetim/');
    } else {
        giris_hatasi_kaydet($ip);
        $hata = 'Kullanıcı adı veya şifre hatalı.';
    }
}
$marka = panel_ayar()['marka'];
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Giriş | <?= e($marka) ?> Paneli</title>
<link rel="icon" href="/assets/simge.png" type="image/png">
<link rel="stylesheet" href="/yonetim/varlik?d=panel.css&amp;s=<?= (int) filemtime(CEKIRDEK . '/varlik/panel.css') ?>">
</head>
<body class="panel giris-sayfa" data-tema="<?= e((require SITE_KOK . "/panel-ayar.php")["tema"] ?? "") ?>" data-yazi="<?= e(function_exists('panel_yazi') ? panel_yazi() : '') ?>">
<main class="giris-kutu">
  <?php foreach (['logo.png', 'logo.webp'] as $logo): if (is_file(WEB_KOK . '/assets/' . $logo)): ?><img class="giris-logo" src="/assets/<?= $logo ?>" alt=""><?php break; endif; endforeach; ?>
  <h1><?= e($marka) ?></h1>
  <p class="giris-alt">Yönetim paneline giriş</p>
  <?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
  <form method="post" action="/yonetim/giris">
    <?= csrf_alan() ?>
    <div class="alan">
      <label for="kullanici">Kullanıcı adı</label>
      <input id="kullanici" name="kullanici" autocomplete="username" autocapitalize="none" required value="<?= e($kullanici) ?>">
    </div>
    <div class="alan">
      <label for="parola">Şifre</label>
      <input id="parola" name="parola" type="password" autocomplete="current-password" required>
    </div>
    <button class="dugme dugme-birincil dugme-tam" type="submit">Giriş yap</button>
  </form>
</main>
</body>
</html>
