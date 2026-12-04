<?php
declare(strict_types=1);

// Mağaza vitrininin tek giriş noktası. Site public/index.php bu dosyayı yükler.
// Sayfa önce SITE_KOK/sayfa/<ad>.php içinde aranır (siteye özel sürüm), yoksa çekirdektekisi açılır.

require_once __DIR__ . '/sablon.php';

$yol = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$yol = '/' . trim(rawurldecode($yol), '/');
$parca = [];

$sabit = [
    '/'               => 'anasayfa',
    '/urunler'        => 'urunler',
    '/sepet'          => 'sepet',
    '/odeme'          => 'odeme',
    '/odeme/ode'      => 'odeme-ode',
    '/odeme/sonuc'    => 'odeme-sonuc',
    '/odeme/bildirim' => 'paytr-bildirim',
    '/giris'          => 'giris',
    '/kayit'          => 'kayit',
    '/cikis'          => 'cikis',
    '/hesabim'        => 'hesabim',
    '/horeca'         => 'horeca',
    '/iletisim'       => 'iletisim',
    '/sitemap.xml'    => 'sitemap',
    '/robots.txt'     => 'robots',
];

$sayfa = $sabit[$yol] ?? null;
if ($sayfa === null && preg_match('~^/urun/([a-z0-9-]{1,220})$~', $yol, $parca)) {
    $sayfa = 'urun';
} elseif ($sayfa === null && preg_match('~^/sayfa/([a-z0-9-]{1,60})$~', $yol, $parca)) {
    $sayfa = 'sayfa';
} elseif ($sayfa === null && preg_match('~^/varlik/([a-z0-9-]+\.(?:js|css))$~', $yol, $parca)) {
    $sayfa = 'varlik';
}
if ($sayfa === 'horeca' && !horeca_acik()) {
    $sayfa = null;
}
if ($sayfa === null) {
    $sayfa = '404';
}

$dosya = SITE_KOK . '/sayfa/' . $sayfa . '.php';
require is_file($dosya) ? $dosya : __DIR__ . '/sayfa/' . $sayfa . '.php';
