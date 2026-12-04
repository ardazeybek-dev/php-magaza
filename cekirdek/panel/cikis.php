<?php
declare(strict_types=1);

panel_koru();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => https_mi()]);
    yonlendir('/yonetim/giris');
}
yonlendir('/yonetim/');
