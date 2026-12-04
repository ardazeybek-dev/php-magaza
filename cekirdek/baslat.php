<?php
declare(strict_types=1);

// Web kökü: alt alan adında public, ana alan adında public_html.
define('WEB_KOK', is_dir(SITE_KOK . '/public') ? SITE_KOK . '/public' : SITE_KOK . '/public_html');
define('AYAR', require SITE_KOK . '/ayar.php');

error_reporting(E_ALL);
ini_set('display_errors', AYAR['hata_goster'] ? '1' : '0');
ini_set('log_errors', '1');
$gunluk = SITE_KOK . '/gunluk';
if (is_dir($gunluk) || @mkdir($gunluk, 0750, true)) {
    ini_set('error_log', $gunluk . '/hata.log');
}
unset($gunluk);
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

require __DIR__ . '/vt.php';
require __DIR__ . '/yardimci.php';
require __DIR__ . '/guvenlik.php';
require __DIR__ . '/gorsel.php';

if (PHP_SAPI !== 'cli') {
    // Tarayıcı satır sonunu sayarken 1, gönderirken 2 karakter (\r\n) sayar; uzunluk sınırları şaşmasın.
    array_walk_recursive($_POST, static function (mixed &$deger): void {
        if (is_string($deger)) {
            $deger = str_replace("\r\n", "\n", $deger);
        }
    });
    guvenlik_basliklari();
    set_exception_handler(static function (Throwable $hata): void {
        // Sütuna sığmayan metin kullanıcı hatasıdır: çıkmaz sayfa yerine aynı ekrana açıklamayla dön.
        $adres = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if ($hata instanceof PDOException && in_array((string) $hata->getCode(), ['22001', '22007'], true)
            && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && str_starts_with($adres, '/yonetim/') && !headers_sent()) {
            bildirim('Yazdığınız metin çok uzun, kaydedilmedi. Lütfen kısaltıp yeniden deneyin.', 'hata');
            yonlendir($adres);
        }
        error_log((string) $hata);
        if (AYAR['hata_goster']) {
            header('Content-Type: text/plain; charset=utf-8', true, 500);
            echo $hata;
            return;
        }
        hata_sayfasi(500, 'Bir sorun oluştu', 'Sayfa şu anda açılamadı. Lütfen biraz sonra yeniden deneyin.');
    });
}
