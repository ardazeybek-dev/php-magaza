<?php
// Veritabanı tablolarını oluşturur. Kullanım: php araclar/kur.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/demo/uygulama.php';

$semalar = [CEKIRDEK . '/sema-ortak.sql', CEKIRDEK . '/magaza/sema.sql', SITE_KOK . '/veritabani/sema.sql'];
foreach ($semalar as $dosya) {
    foreach (array_filter(array_map('trim', explode(';', (string) file_get_contents($dosya)))) as $komut) {
        vt()->exec($komut);
    }
}

echo "demo: tablolar hazır\n";
