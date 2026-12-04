<?php
declare(strict_types=1);
define('SITE_KOK', dirname(__DIR__, 2));
define('CEKIRDEK', is_dir(SITE_KOK . '/cekirdek') ? SITE_KOK . '/cekirdek' : dirname(SITE_KOK) . '/cekirdek');
require CEKIRDEK . '/panel/varlik.php';
