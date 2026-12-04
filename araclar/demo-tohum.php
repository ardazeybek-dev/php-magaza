<?php
// Demo mağazanın başlangıç içeriği: yazılar, yasal metinler, iletişim, 12 ürün ve çizilmiş ürün görselleri.
// Var olanın üstüne yazmaz, tekrar çalıştırmak güvenlidir. Kullanım: php araclar/demo-tohum.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/demo/uygulama.php';

$sayfa = vt()->prepare('INSERT IGNORE INTO sayfalar (slug, baslik, icerik, ornek) VALUES (?, ?, ?, ?)');
foreach (require CEKIRDEK . '/magaza/yasal-metinler.php' as $slug => [$baslik, $icerik]) {
    $sayfa->execute([$slug, $baslik, $icerik, 1]);
}

$ayar = static function (string $anahtar, string $deger): void {
    if (ayar($anahtar) === '') {
        ayar_yaz($anahtar, $deger);
    }
};
$ayar('firma_unvan', 'Kavanoz Dükkânı Gıda Ltd. Şti.');
$ayar('adres', 'Örnek Mah. Deneme Sok. No:1, Kadıköy, İstanbul');
$ayar('telefon', '0 212 555 00 00');
$ayar('eposta', 'info@example.com');
$ayar('whatsapp', '0 555 000 00 00');

$sayfa->execute(['giris', 'Kavanozda doğal lezzet', "Bal, reçel, pekmez ve tahin; küçük üreticilerden seçilip kavanozlanır. Bu bir demo mağazadır: ürünler, fiyatlar ve firma bilgileri örnektir.", 1]);
$sayfa->execute(['hakkimizda', 'Hakkımızda', "Kavanoz Dükkânı, bu e-ticaret altyapısının nasıl çalıştığını göstermek için kurulmuş hayalî bir mağazadır.\n\nÜrün kataloğu, sepet, kartla ödeme, kargo ve yönetim paneli gerçek bir mağazadaki gibi çalışır.", 1]);
$sayfa->execute(['horeca', 'Otel, restoran ve kafeler için', "İşletmeler için büyük ambalajlı ürünler. HORECA üyeliği onaylanınca fiyatsız kurumsal katalog açılır, sipariş WhatsApp ya da e-postayla iletilir.", 1]);
$sayfa->execute(['sss', 'Sık sorulanlar', "## Üye olmam gerekir mi?\n\nHayır, üye olmadan da sipariş verebilirsiniz.\n\n## Kargo ne kadar?\n\n1.500 TL ve üzeri siparişlerde kargo bedava. Altında ücret sepette, ödemeden önce görünür.\n\n## Nasıl öderim?\n\nKartla, PayTR'nin güvenli ödeme sayfasında ya da havale ile.", 1]);

if ((int) vt()->query('SELECT COUNT(*) FROM urunler')->fetchColumn() > 0) {
    echo "demo: yazılar hazır, ürünler zaten var\n";
    exit;
}

/** Kavanoz çizer: düz zemin, cam gövde, kapak, etiket. Gerçek fotoğraf yerine geçen örnek görsel. */
function kavanoz_ciz(array $icerik, array $kapak, array $zemin): string
{
    $g = 1200;
    $im = imagecreatetruecolor($g, $g);
    imageantialias($im, true);
    $renk = static fn (array $r) => imagecolorallocate($im, ...$r);
    imagefilledrectangle($im, 0, 0, $g, $g, $renk($zemin));
    imagefilledellipse($im, 600, 1010, 620, 70, $renk([max(0, $zemin[0] - 25), max(0, $zemin[1] - 25), max(0, $zemin[2] - 25)]));
    // gövde
    imagefilledrectangle($im, 330, 360, 870, 960, $renk($icerik));
    imagefilledellipse($im, 600, 960, 540, 90, $renk($icerik));
    imagefilledrectangle($im, 360, 330, 840, 380, $renk($icerik));
    // cam parlaması
    imagefilledrectangle($im, 380, 420, 410, 900, $renk([min(255, $icerik[0] + 50), min(255, $icerik[1] + 50), min(255, $icerik[2] + 50)]));
    // kapak
    imagefilledrectangle($im, 350, 220, 850, 330, $renk($kapak));
    imagefilledellipse($im, 600, 220, 500, 50, $renk([min(255, $kapak[0] + 30), min(255, $kapak[1] + 30), min(255, $kapak[2] + 30)]));
    // etiket
    imagefilledrectangle($im, 400, 520, 800, 780, $renk([250, 246, 236]));
    imagefilledrectangle($im, 440, 600, 760, 618, $renk($kapak));
    imagefilledrectangle($im, 470, 660, 730, 672, $renk([190, 180, 160]));
    imagefilledrectangle($im, 500, 700, 700, 712, $renk([190, 180, 160]));
    $dosya = tempnam(sys_get_temp_dir(), 'kvz') . '.png';
    imagepng($im, $dosya);
    imagedestroy($im);
    return $dosya;
}

$urunler = [
    // grup, ad, kısa, gramaj, fiyat, desi, içerik rengi, kapak, zemin, öne çıkan
    ['Bal', 'Çiçek Balı', 'Yayla çiçeklerinden süzme bal.', '460 gr', 420, 1, [214, 150, 40], [60, 60, 60], [245, 227, 168], 1],
    ['Bal', 'Kestane Balı', 'Koyu renkli, hafif acımsı kestane balı.', '460 gr', 520, 1, [120, 70, 25], [60, 60, 60], [245, 227, 168], 1],
    ['Bal', 'Çiçek Balı', 'Yayla çiçeklerinden süzme bal, aile boyu.', '850 gr', 760, 2, [214, 150, 40], [60, 60, 60], [245, 227, 168], 0],
    ['Reçel', 'Çilek Reçeli', 'Bütün çilekle, az şekerle pişirilir.', '380 gr', 210, 1, [190, 40, 55], [200, 200, 200], [243, 198, 205], 1],
    ['Reçel', 'Kayısı Reçeli', 'Malatya kayısısıyla, parçalı.', '380 gr', 190, 1, [235, 140, 40], [200, 200, 200], [243, 198, 205], 1],
    ['Reçel', 'Vişne Reçeli', 'Ekşimsi vişne, koyu kıvam.', '380 gr', 200, 1, [120, 20, 40], [200, 200, 200], [243, 198, 205], 0],
    ['Pekmez', 'Üzüm Pekmezi', 'Katkısız, odun ateşinde kaynatılır.', '700 gr', 230, 1, [70, 30, 20], [150, 110, 60], [235, 203, 166], 1],
    ['Pekmez', 'Keçiboynuzu Pekmezi', 'Demir ve lif kaynağı, şekersiz.', '700 gr', 260, 1, [55, 35, 25], [150, 110, 60], [235, 203, 166], 0],
    ['Tahin', 'Bozkır Tahini', 'Çifte kavrulmuş susamdan.', '600 gr', 280, 1, [200, 165, 120], [90, 70, 50], [220, 232, 243], 1],
    ['Tahin', 'Kepekli Tahin', 'Kabuklu susamdan, yoğun aroma.', '600 gr', 300, 1, [170, 130, 85], [90, 70, 50], [220, 232, 243], 0],
];
$horeca = [
    ['Çiçek Balı', 'Çiçek Balı Teneke', 'Mutfaklar için büyük ambalaj.', '5 kg', 6, [214, 150, 40], [120, 120, 120], [245, 227, 168]],
    ['Çilek Reçeli', 'Çilek Reçeli Kova', 'Kahvaltı büfeleri için.', '3 kg', 4, [190, 40, 55], [120, 120, 120], [243, 198, 205]],
];

$ekle = vt()->prepare('INSERT INTO urunler (satis, ad, grup, slug, kod, kisa, aciklama, gramaj, ambalaj, fiyat, desi, one_cikan, sira) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$gorselEkle = vt()->prepare('INSERT INTO urun_gorselleri (urun_id, gorsel, sira) VALUES (?, ?, ?)');
$sira = 1;
foreach ($urunler as [$grup, $ad, $kisa, $gramaj, $fiyat, $desi, $ic, $kp, $zm, $one]) {
    $tam = "{$ad} {$gramaj}";
    $kod = strtoupper(substr(slug_uret($ad), 0, 3)) . (int) $gramaj;
    $ekle->execute(['perakende', $tam, $ad, slug_benzersiz('urunler', $tam), $kod, $kisa, $kisa . "\n\nDemo ürün: açıklama, fiyat ve görsel örnektir.", $gramaj, 'Cam kavanoz', $fiyat, $desi, $one, $sira++]);
    $gorselEkle->execute([(int) vt()->lastInsertId(), gorsel_isle(kavanoz_ciz($ic, $kp, $zm), 'urun'), 0]);
}
foreach ($horeca as [$grup, $ad, $kisa, $gramaj, $desi, $ic, $kp, $zm]) {
    $tam = "{$ad} {$gramaj} HORECA";
    $ekle->execute(['horeca', $tam, $grup, slug_benzersiz('urunler', $tam), 'H' . strtoupper(substr(slug_uret($ad), 0, 3)) . (int) $gramaj, $kisa, $kisa, $gramaj, 'Teneke / kova', null, $desi, 0, $sira++]);
    $gorselEkle->execute([(int) vt()->lastInsertId(), gorsel_isle(kavanoz_ciz($ic, $kp, $zm), 'urun'), 0]);
}
echo 'demo: ' . count($urunler) . ' perakende + ' . count($horeca) . " HORECA ürünü yüklendi\n";
