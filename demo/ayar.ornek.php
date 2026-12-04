<?php
// Bu dosyayı "ayar.php" adıyla kopyalayıp doldurun. ayar.php depoya girmez, web kökünün dışında durur.
declare(strict_types=1);

return [
    'vt' => [
        'host'      => '__HOST__',
        'ad'        => '__AD__',
        'kullanici' => '__KULLANICI__',
        'parola'    => '__PAROLA__',
    ],
    // Canlıda tam adres: https://ornek.com (sonunda / yok). Boşsa istek adresinden üretilir.
    'site_url'    => '',
    'hata_goster' => false,
    // PayTR mağaza bilgileri (PayTR paneli > Bilgi). Boşsa kartla ödeme kapalıdır.
    'paytr' => ['merchant_id' => '', 'key' => '', 'salt' => '', 'test' => true],
    // Yerel denemede true: e-postalar gönderilmez, gunluk/eposta.log dosyasına yazılır.
    'eposta_dosyaya' => false,
    // Sunucuda mail() kapalıysa: SMTP (465 = SSL, 587 = STARTTLS). Boş sunucu = mail().
    'smtp' => ['sunucu' => '', 'port' => 465, 'kullanici' => '', 'parola' => ''],
    // Geliver API anahtarı (app.geliver.io/apitokens). Boşsa gönderi elle oluşturulur.
    'geliver' => ['token' => '', 'test' => true],
    // Vatan SMS (panel > Ayarlar > Api Bilgilerimi Görüntüle). Boşsa SMS kapalı. magaza_tel: yeni sipariş bildirimi.
    'sms' => ['api_id' => '', 'api_key' => '', 'baslik' => 'KAVANOZ', 'magaza_tel' => '', 'dosyaya' => false],
];
