<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    vitrin_post_kontrol('/hesabim');
    uye_cikis();
    bildirim('Çıkış yaptınız.');
}
yonlendir('/');
