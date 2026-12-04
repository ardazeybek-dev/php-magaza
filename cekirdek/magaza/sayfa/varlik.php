<?php
declare(strict_types=1);

// Çekirdekteki ortak vitrin JS/CSS dosyaları. Ad yönlendiricide süzüldü.
$tam = CEKIRDEK . '/magaza/varlik/' . $parca[1];
if (!is_file($tam)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . (str_ends_with($tam, '.css') ? 'text/css' : 'text/javascript') . '; charset=utf-8');
header('Cache-Control: public, max-age=31536000, immutable');
readfile($tam);
