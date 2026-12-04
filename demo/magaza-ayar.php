<?php
declare(strict_types=1);

// Demo mağaza: perakende + HORECA (fiyatsız, onaylı kurumsal üye kataloğu). Tutarlar panelden değişir.
return [
    'marka'         => 'Kavanoz Dükkânı',
    'kisa_ad'       => 'Kavanoz',
    'siparis_on_ek' => 'KD',
    'horeca'        => true,
    'kargo'         => 'desi',
    'xml'           => null,
    // Ürün kartının renk tonu: site.css .ton-0..3
    'tonlar'        => [
        'Çiçek Balı'          => 1, 'Kestane Balı'  => 1,
        'Çilek Reçeli'        => 3, 'Kayısı Reçeli' => 3, 'Vişne Reçeli' => 3,
        'Üzüm Pekmezi'        => 2, 'Keçiboynuzu Pekmezi' => 2,
        'Bozkır Tahini'       => 0, 'Kepekli Tahin' => 0,
    ],
    'varsayilan'    => [
        'kargo_esik'    => 1500,
        'kargo_ucret'   => 125,
        'kargo_ek_desi' => 0,
    ],
];
