<?php
declare(strict_types=1);

// Çekirdek yayında sitenin yanına kopyalanır, depoda bir üst klasörde durur.
define('SITE_KOK', __DIR__);
define('SITE_KOD', 'demo');
define('CEKIRDEK', is_dir(__DIR__ . '/cekirdek') ? __DIR__ . '/cekirdek' : dirname(__DIR__) . '/cekirdek');
require CEKIRDEK . '/baslat.php';
require CEKIRDEK . '/magaza/magaza.php';
