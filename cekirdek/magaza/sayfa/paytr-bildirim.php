<?php
declare(strict_types=1);

// PayTR sunucudan sunucuya bildirim (Bildirim URL). Oturum ve CSRF yok; imza paytr_bildirim_isle içinde denetlenir.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !post_duz_mu()) {
    http_response_code(405);
    exit('POST');
}
echo paytr_bildirim_isle($_POST);
