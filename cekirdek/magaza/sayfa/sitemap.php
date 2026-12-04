<?php
declare(strict_types=1);

header('Content-Type: application/xml; charset=utf-8');
$yollar = ['/', '/urunler', '/iletisim', '/sayfa/hakkimizda'];
if (horeca_acik()) {
    $yollar[] = '/horeca';
}
foreach (array_keys(YASAL_SAYFALAR) as $slug) {
    $yollar[] = '/sayfa/' . $slug;
}
foreach (kategori_agaci() as $k) {
    $yollar[] = '/urunler?k=' . rawurlencode($k['slug']);
}
// Yalnız perakende ürünler: HORECA kataloğu üyeye özeldir.
foreach (urun_listesi(['satis' => 'perakende'], 5000) as $u) {
    $yollar[] = urun_adresi($u);
}
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($yollar as $y) {
    echo '<url><loc>' . e(site_adresi() . $y) . '</loc></url>';
}
echo '</urlset>';
