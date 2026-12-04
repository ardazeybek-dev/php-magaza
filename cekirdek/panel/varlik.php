<?php
declare(strict_types=1);

// Panelin ortak CSS ve JS dosyalarını çekirdekten verir.
$dosyalar = ['panel.css' => 'text/css; charset=utf-8', 'panel.js' => 'text/javascript; charset=utf-8'];
// Bu dosya uygulamayı yüklemeden çalışır, ortak yardımcılar burada yoktur.
$ad = is_string($_GET['d'] ?? null) ? $_GET['d'] : '';
if (!isset($dosyalar[$ad])) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $dosyalar[$ad]);
header('Cache-Control: public, max-age=31536000, immutable');
readfile(CEKIRDEK . '/varlik/' . $ad);
