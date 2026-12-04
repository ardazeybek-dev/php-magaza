<?php
// Yönetici hesabı oluşturur ya da parolasını sıfırlar (e-posta altyapısı gerektirmeyen kurtarma).
// Kullanım: php araclar/yonetici.php kullanici_adi yeni_parola
declare(strict_types=1);

[$betik, $kullanici, $parola] = array_pad($argv, 3, '');
if (PHP_SAPI !== 'cli' || $kullanici === '' || strlen($parola) < 8) {
    exit("Kullanım: php araclar/yonetici.php kullanici_adi parola (en az 8 karakter)\n");
}
require dirname(__DIR__) . '/demo/uygulama.php';

vt()->prepare('INSERT INTO yoneticiler (kullanici_adi, parola_ozeti) VALUES (?, ?) ON DUPLICATE KEY UPDATE parola_ozeti = VALUES(parola_ozeti)')
    ->execute([$kullanici, password_hash($parola, PASSWORD_DEFAULT)]);
echo "demo: yönetici hazır ({$kullanici})\n";
