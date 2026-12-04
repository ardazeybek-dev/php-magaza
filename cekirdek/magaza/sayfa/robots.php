<?php
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: /yonetim/\nDisallow: /sepet\nDisallow: /odeme\nDisallow: /hesabim\nDisallow: /giris\nDisallow: /kayit\n\nSitemap: " . site_adresi() . "/sitemap.xml\n";
