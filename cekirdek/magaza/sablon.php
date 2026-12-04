<?php
declare(strict_types=1);

// Vitrin iskeleti: her iki mağaza aynı HTML'i kullanır, görünüş sitenin assets/site.css dosyasından gelir.

function vitrin_ust(array $s): void
{
    $yol = $s['yol'] ?? '/';
    $adres = site_adresi() . $yol;
    $marka = (string) magaza('marka');
    $baslik = $s['baslik'] ?? $marka;
    $aciklama = $s['aciklama'] ?? '';
    $sepetAdet = sepet_urun_sayisi();
    $uye = uye();
    $b = bildirim_al();
    $menu = ['/urunler' => 'Ürünler'];
    if (horeca_acik()) {
        $menu['/horeca'] = 'HORECA';
    }
    $menu += ['/sayfa/hakkimizda' => 'Hakkımızda', '/iletisim' => 'İletişim'];
    if (!empty($s['noindex']) || str_starts_with($yol, '/odeme') || in_array($yol, ['/sepet', '/hesabim', '/giris', '/kayit'], true)) {
        header('X-Robots-Tag: noindex');
    }
    ?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($baslik) ?></title>
<?php if ($aciklama !== ''): ?><meta name="description" content="<?= e($aciklama) ?>"><?php endif; ?>
<link rel="canonical" href="<?= e($adres) ?>">
<?php if (!empty($s['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
<meta property="og:type" content="<?= e($s['og_tur'] ?? 'website') ?>">
<meta property="og:locale" content="tr_TR">
<meta property="og:site_name" content="<?= e($marka) ?>">
<meta property="og:title" content="<?= e($baslik) ?>">
<?php if ($aciklama !== ''): ?><meta property="og:description" content="<?= e($aciklama) ?>"><?php endif; ?>
<meta property="og:url" content="<?= e($adres) ?>">
<?php if (!empty($s['og_gorsel'])): ?><meta property="og:image" content="<?= e($s['og_gorsel']) ?>"><?php endif; ?>
<meta name="theme-color" content="<?= e((string) (magaza('tema_rengi') ?? '#ffffff')) ?>">
<link rel="icon" href="<?= e(varlik('assets/simge.png')) ?>" type="image/png">
<?= $s['bas_ek'] ?? '' ?>
<link rel="stylesheet" href="<?= e(varlik('assets/site.css')) ?>">
<script src="<?= e(vitrin_varlik('vitrin.js')) ?>" defer></script>
<?php if (is_file(WEB_KOK . '/assets/site.js')): ?><script src="<?= e(varlik('assets/site.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($s['sema'])): ?><script type="application/ld+json"><?= json_encode($s['sema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script><?php endif; ?>
</head>
<body class="<?= e($s['govde'] ?? '') ?>">
<a class="atla" href="#ana">İçeriğe geç</a>
<?php $serit = ayar('ust_serit'); // Kargo eşiği yalnız sepet ve ödemede yazılır; şerit yalnız panelden yazılırsa çıkar ?>
<?php if (is_file(SITE_KOK . '/sayfa/ust-cubuk.php')): require SITE_KOK . '/sayfa/ust-cubuk.php'; else: // Site kendi üst bölümünü verebilir ?>
<header class="cubuk">
  <a class="cubuk-marka" href="/" aria-label="<?= e($marka) ?> ana sayfa">
    <?php if (is_file(WEB_KOK . '/assets/logo.png')): ?><img src="<?= e(varlik('assets/logo.png')) ?>" alt="" width="<?= (int) (getimagesize(WEB_KOK . '/assets/logo.png')[0] ?? 160) ?>" height="<?= (int) (getimagesize(WEB_KOK . '/assets/logo.png')[1] ?? 60) ?>"><?php endif; ?>
    <span><?= e((string) magaza('kisa_ad')) ?></span>
  </a>
  <nav class="cubuk-menu" aria-label="Ana menü">
    <?php foreach ($menu as $h => $etiket): ?><a href="<?= e($h) ?>"<?= str_starts_with($yol, $h) ? ' aria-current="page"' : '' ?>><?= e($etiket) ?></a><?php endforeach; ?>
  </nav>
  <?php if ($serit !== ''): ?><p class="cubuk-not"><?= e($serit) ?></p><?php endif; ?>
  <div class="cubuk-sag">
    <a class="cubuk-hesap" href="<?= $uye ? '/hesabim' : '/giris' ?>"><?= $uye ? 'Hesabım' : 'Giriş' ?></a>
    <a class="cubuk-sepet" href="/sepet">Sepet<span class="sepet-adet" data-sepet-adet<?= $sepetAdet === 0 ? ' hidden' : '' ?>><?= $sepetAdet ?></span></a>
  </div>
</header>
<?php endif; ?>
<?php if ($b !== null): ?><p class="bildirim bildirim-<?= e($b['tur']) ?>" role="<?= $b['tur'] === 'hata' ? 'alert' : 'status' ?>"><?= e($b['mesaj']) ?></p><?php endif; ?>
<?php
}

function vitrin_alt(): void
{
    $telefon = firma_bilgisi('telefon');
    $whatsapp = ayar('whatsapp');
    // Site kendi kapanış bloğunu altlığın üstüne koyabilir (ör. büyük marka).
    if (is_file(SITE_KOK . '/sayfa/alt-ek.php')) {
        require SITE_KOK . '/sayfa/alt-ek.php';
    }
    ?>
<footer class="alt">
  <div class="alt-kolon">
    <?php if (is_file(WEB_KOK . '/assets/logo-alt.png')): ?><img class="alt-logo" src="<?= e(varlik('assets/logo-alt.png')) ?>" alt="" width="631" height="520" loading="lazy" decoding="async"><?php endif; ?>
    <p class="alt-marka"><?= e((string) magaza('marka')) ?></p>
    <address><?= e(firma_bilgisi('adres')) ?></address>
  </div>
  <div class="alt-kolon">
    <h2>Bize ulaşın</h2>
    <p><a href="tel:<?= e(tel_baglanti($telefon)) ?>"><?= e($telefon) ?></a></p>
    <?php if ($whatsapp !== ''): ?><p><a href="<?= e(whatsapp_baglanti($whatsapp)) ?>" target="_blank" rel="noopener">WhatsApp <?= e($whatsapp) ?></a></p><?php endif; ?>
    <p><a href="mailto:<?= e(firma_bilgisi('eposta')) ?>"><?= e(firma_bilgisi('eposta')) ?></a></p>
  </div>
  <nav class="alt-kolon" aria-label="Sözleşmeler">
    <h2>Sözleşmeler</h2>
    <?php foreach (YASAL_SAYFALAR as $slug => $ad): ?><a href="/sayfa/<?= e($slug) ?>"><?= e($ad) ?></a><?php endforeach; ?>
  </nav>
  <nav class="alt-kolon" aria-label="Alt menü">
    <h2>Mağaza</h2>
    <a href="/urunler">Ürünler</a>
    <?php if (horeca_acik()): ?><a href="/horeca">HORECA</a><?php endif; ?>
    <a href="/sayfa/hakkimizda">Hakkımızda</a>
    <a href="/hesabim">Hesabım</a>
    <a href="/iletisim">İletişim</a>
  </nav>
  <p class="alt-yasal">© <?= date('Y') ?> <?= e(firma_bilgisi('firma_unvan')) ?>. Kartla ödemeler PayTR güvencesiyle alınır, kart bilgileriniz bu sitede saklanmaz.</p>
</footer>
</body>
</html>
<?php
}

/** Çekirdekteki ortak vitrin dosyaları (/varlik/<ad>) */
function vitrin_varlik(string $ad): string
{
    $tam = CEKIRDEK . '/magaza/varlik/' . $ad;
    return '/varlik/' . $ad . (is_file($tam) ? '?s=' . filemtime($tam) : '');
}

/** Ürün görseli; yoksa kavanoz yer tutucusu. */
function urun_gorsel(?string $gorsel, string $alt, bool $kucuk = true, bool $oncelikli = false): string
{
    // Kartlarda 240 px küçük görsel tek başına verilirse geniş kartta ve yoğun ekranda bulanık görünür;
    // küçük + büyük birlikte verilir, tarayıcı kartın boyuna göre seçer.
    $secenek = $kucuk
        ? ['boy' => '(max-width: 700px) 50vw, 420px', 'g' => 240, 'y' => 240]
        : ['g' => 800, 'y' => 800];
    $h = gorsel_html($gorsel, $alt, $secenek + ['oncelikli' => $oncelikli]);
    if ($h !== '') {
        return $h;
    }
    // Fotoğrafı gelmemiş ürün: kavanoz çizimi. Rengi sitenin CSS'inde .ton-N ile verilir (currentColor).
    return '<span class="gorsel-yok"' . ($alt !== '' ? ' role="img" aria-label="' . e($alt) . '"' : '') . '>'
        . '<svg viewBox="0 0 120 160" aria-hidden="true" focusable="false">'
        . '<rect class="kavanoz-kapak" x="30" y="8" width="60" height="22" rx="3"/>'
        . '<path class="kavanoz-cam" d="M26 34h68c6 0 10 4 10 10v96c0 7-5 12-12 12H28c-7 0-12-5-12-12V44c0-6 4-10 10-10z"/>'
        . '<path class="kavanoz-ic" fill="currentColor" d="M22 70h76v68c0 5-4 8-8 8H30c-4 0-8-3-8-8z"/>'
        . '<rect class="kavanoz-etiket" x="34" y="92" width="52" height="30" rx="2"/>'
        . '</svg></span>';
}

function urun_adresi(array $u): string
{
    return '/urun/' . rawurlencode($u['slug']);
}

/** Fiyat satırı: indirim varsa eski fiyat üstü çizili. */
function fiyat_html(array $u): string
{
    if ($u['fiyat'] === null) {
        return '';
    }
    $h = '<span class="fiyat">' . e(fiyat_yaz($u['fiyat'])) . '</span>';
    if ($u['eski_fiyat'] !== null && (float) $u['eski_fiyat'] > (float) $u['fiyat']) {
        $h = '<s class="eski-fiyat">' . e(fiyat_yaz($u['eski_fiyat'])) . '</s> ' . $h;
    }
    return $h;
}

/**
 * Ürünün renk tonu: sitenin magaza-ayar 'tonlar' listesinde grubu varsa o;
 * 'kategori_tonlari' varsa ana kategorinin slug'ına göre; yoksa verilen sıra.
 */
function urun_tonu(array $u, int $yedek = 0): int
{
    $tonlar = magaza('tonlar') ?? [];
    if (isset($tonlar[$u['grup'] ?? ''])) {
        return (int) $tonlar[$u['grup']];
    }
    $katTonlari = magaza('kategori_tonlari');
    if ($katTonlari !== null && !empty($u['kategori_id'])) {
        $slug = ana_kategori_slug((int) $u['kategori_id']);
        if ($slug !== null && isset($katTonlari[$slug])) {
            return (int) $katTonlari[$slug];
        }
    }
    return $yedek;
}

/** Kategorinin en üstteki atasının slug'ı (tek sorgu, istek boyunca önbellekte). */
function ana_kategori_slug(int $kategoriId): ?string
{
    static $harita = null;
    if ($harita === null) {
        $harita = [];
        foreach (vt()->query('SELECT id, ust_id, slug FROM kategoriler')->fetchAll() as $k) {
            $harita[(int) $k['id']] = [$k['ust_id'] !== null ? (int) $k['ust_id'] : null, (string) $k['slug']];
        }
    }
    $id = $kategoriId;
    for ($adim = 0; $adim < 5 && isset($harita[$id]); $adim++) {
        if ($harita[$id][0] === null) {
            return $harita[$id][1];
        }
        $id = $harita[$id][0];
    }
    return null;
}

/** Katalog karosu. $ton: sitenin renk sırası için 0-3 (grup tonu varsa o kullanılır). */
function urun_karti(array $u, ?string $kapak, int $ton = 0): string
{
    $ton = urun_tonu($u, $ton);
    $tukendi = $u['stok'] !== null && (int) $u['stok'] <= 0;
    // Adında gramaj zaten yazıyorsa (XML ürünleri) alt satırda tekrarlanmaz.
    $gramaj = $u['gramaj'] !== '' && mb_stripos($u['ad'], $u['gramaj']) !== false ? '' : $u['gramaj'];
    $alt = trim($gramaj . ' ' . $u['ambalaj']);
    return '<article class="kart ton-' . $ton . '">'
        . '<a class="kart-gorsel" href="' . e(urun_adresi($u)) . '" tabindex="-1" aria-hidden="true">' . urun_gorsel($kapak, '') . '</a>'
        . '<h3 class="kart-ad"><a href="' . e(urun_adresi($u)) . '">' . e($u['ad']) . '</a></h3>'
        . ($alt !== '' ? '<p class="kart-bilgi">' . e($alt) . '</p>' : '')
        . '<p class="kart-fiyat">' . ($tukendi ? '<span class="tukendi">Tükendi</span>' : fiyat_html($u)) . '</p>'
        // Hızlı sepet (magaza-ayar 'hizli_sepet'): kartın altında tek dokunuşla sepete ekleme
        . (magaza('hizli_sepet') && !$tukendi && $u['fiyat'] !== null ? sepete_ekle_formu($u, false) : '')
        . '</article>';
}

/** Sepete ekle formu (tek ürün). */
function sepete_ekle_formu(array $u, bool $adetli = true): string
{
    if (!urun_satilabilir($u)) {
        return '<p class="tukendi">Şu anda satışta değil</p>';
    }
    $enFazla = $u['stok'] !== null ? min(SEPET_EN_FAZLA_ADET, (int) $u['stok']) : SEPET_EN_FAZLA_ADET;
    return '<form class="sepete-ekle" method="post" action="/sepet" data-sepete-ekle>' . csrf_alan()
        . '<input type="hidden" name="islem" value="ekle"><input type="hidden" name="urun" value="' . (int) $u['id'] . '">'
        . ($adetli ? '<label class="adet"><span>Adet</span><input type="number" name="adet" value="1" min="1" max="' . $enFazla . '" inputmode="numeric"></label>' : '<input type="hidden" name="adet" value="1">')
        . '<button class="dugme dugme-ana" type="submit">Sepete ekle</button></form>';
}

/** Bedava kargoya kalan tutar bandı. */
function kargo_bandi(float $araToplam): string
{
    $esik = magaza_tutar('kargo_esik');
    if ($esik <= 0) {
        return '';
    }
    $kalan = max(0, $esik - $araToplam);
    $oran = min(100, (int) round($araToplam / $esik * 100));
    $metin = $kalan > 0 ? fiyat_yaz($kalan) . ' daha ekleyin, kargo bedava olsun.' : 'Kargo bedava.';
    // Satır içi stil CSP'ye takılır; ilerleme çubuğu yerleşik öğeyle çizilir.
    return '<div class="kargo-bandi"><p>' . e($metin) . '</p><progress class="kargo-cubuk" max="100" value="' . $oran . '" aria-hidden="true"></progress></div>';
}

/** Yasal sayfa içeriği: başlıklar "##" ile başlar (boşluk isteğe bağlı), paragraflar boş satırla ayrılır. */
function yasal_html(string $metin): string
{
    $cikti = '';
    foreach (preg_split('/\R{2,}/u', trim(yasal_doldur($metin))) ?: [] as $p) {
        $p = trim($p);
        if ($p === '') {
            continue;
        }
        if (preg_match('/^#{2,}\h*(.+?)\h*(?:\R(.*))?$/su', $p, $m)) {
            // "##Soru" boşluksuz da başlıktır; başlığın hemen altındaki satırlar paragraf olur.
            $cikti .= '<h2>' . e($m[1]) . '</h2>';
            if (trim($m[2] ?? '') !== '') {
                $cikti .= '<p>' . nl2br(e(trim($m[2]))) . '</p>';
            }
        } else {
            $cikti .= '<p>' . nl2br(e($p)) . '</p>';
        }
    }
    return $cikti;
}

function iletisim_dugmeleri(string $konu = ''): string
{
    $whatsapp = ayar('whatsapp');
    $h = '<div class="iletisim-dugmeleri">';
    if ($whatsapp !== '') {
        $h .= '<a class="dugme dugme-ana" href="' . e(whatsapp_baglanti($whatsapp)) . ($konu !== '' ? '?text=' . rawurlencode($konu) : '') . '" target="_blank" rel="noopener">WhatsApp ile yazın</a>';
    }
    $h .= '<a class="dugme dugme-ikinci" href="mailto:' . e(firma_bilgisi('eposta')) . ($konu !== '' ? '?subject=' . rawurlencode($konu) : '') . '">E-posta gönderin</a>';
    return $h . '</div>';
}

/** Yayındaki kampanya görselleri; tablo henüz kurulmadıysa (panel girişinden önce) boş. */
function kampanya_listesi(string $yer): array
{
    try {
        $s = vt()->prepare('SELECT * FROM kampanyalar WHERE yer = ? AND aktif = 1
            AND (baslangic IS NULL OR baslangic <= CURDATE()) AND (bitis IS NULL OR bitis >= CURDATE()) ORDER BY sira, id');
        $s->execute([$yer]);
        return $s->fetchAll();
    } catch (PDOException) {
        return [];
    }
}

/** Kayıtlı görselin piksel ölçüsü (genişlik, yükseklik); okunamazsa yatay varsayılır. */
function kampanya_olcu(string $ad): array
{
    $o = is_file(yuklenen_klasor() . "/{$ad}.jpg") ? @getimagesize(yuklenen_klasor() . "/{$ad}.jpg") : false;
    return $o ? [(int) $o[0], (int) $o[1]] : [1920, 640];
}

/** Kampanya resmi: <picture>; $mobil verilirse dar ekranda o kullanılır. */
function kampanya_resim(string $ad, ?string $mobil, string $alt, string $yukleme, string $sinif = ''): string
{
    [$g, $y] = kampanya_olcu($ad);
    $h = '<picture' . ($sinif !== '' ? ' class="' . $sinif . '"' : '') . '>';
    if (!empty($mobil)) {
        $h .= '<source media="(max-width: 700px)" srcset="/yuklenen/' . e($mobil) . '.webp" type="image/webp">'
            . '<source media="(max-width: 700px)" srcset="/yuklenen/' . e($mobil) . '.jpg" type="image/jpeg">';
    }
    $kucuk = is_file(yuklenen_klasor() . "/{$ad}-k.webp") ? @getimagesize(yuklenen_klasor() . "/{$ad}-k.webp") : false;
    $kucukVar = $kucuk && $kucuk[0] < $g;
    return $h . '<source srcset="' . ($kucukVar ? '/yuklenen/' . e($ad) . '-k.webp ' . (int) $kucuk[0] . 'w, ' : '') . '/yuklenen/' . e($ad) . '.webp ' . $g . 'w" sizes="(max-width: 1440px) 100vw, 1440px" type="image/webp">'
        . '<img src="/yuklenen/' . e($ad) . '.jpg" alt="' . e($alt) . '" width="' . $g . '" height="' . $y . '" decoding="async"' . $yukleme . '>'
        . '</picture>';
}

/**
 * Hareketli kampanya görseli. Dosya adresi data-video'da durur; vitrin.js yalnız görünen ve sıradaki slaytın videosunu indirip oynatır.
 * Kapak resmi video gelene kadar (ve otomatik oynatma kapalı telefonlarda) görünür.
 */
function kampanya_video(string $video, ?string $kapak, string $alt, string $sinif = ''): string
{
    [$g, $y] = !empty($kapak) ? kampanya_olcu($kapak) : [1920, 640];
    return '<video class="afis-video' . ($sinif !== '' ? ' ' . $sinif : '') . '" data-video="/yuklenen/' . e($video) . '.mp4"'
        . (!empty($kapak) ? ' poster="/yuklenen/' . e($kapak) . '.jpg"' : '')
        . ' width="' . $g . '" height="' . $y . '" muted loop playsinline disablepictureinpicture preload="none" aria-label="' . e($alt) . '"></video>';
}

/** Bir slaydın içeriği: geniş ve dar ekran için resim ya da video. */
function kampanya_medya(array $k, string $yukleme): string
{
    $alt = (string) $k['baslik'];
    $v = $k['video'] ?? null;
    $vm = $k['video_mobil'] ?? null;
    if (empty($v) && empty($vm)) {
        return kampanya_resim((string) $k['gorsel'], $k['gorsel_mobil'], $alt, $yukleme);
    }
    if (empty($k['gorsel_mobil']) && empty($vm)) {
        return kampanya_video((string) $v, $k['gorsel'], $alt);
    }
    $genis = !empty($v) ? kampanya_video((string) $v, $k['gorsel'], $alt, 'afis-genis') : kampanya_resim((string) $k['gorsel'], null, $alt, $yukleme, 'afis-genis');
    $dar = !empty($vm) ? kampanya_video((string) $vm, $k['gorsel_mobil'], $alt, 'afis-dar') : kampanya_resim((string) $k['gorsel_mobil'], null, $alt, ' loading="lazy"', 'afis-dar');
    return $genis . $dar;
}

/**
 * Slaytlı kampanya alanı. Görsel kırpılmadan, kendi oranında gösterilir (üstündeki yazı kesilmesin).
 * Telefon görseli yüklendiyse dar ekranda o kullanılır. Hiç kayıt yoksa hiçbir şey basmaz.
 */
function kampanya_alani(string $yer, bool $oncelikli = false): string
{
    $liste = kampanya_listesi($yer);
    if ($liste === []) {
        return '';
    }
    $coklu = count($liste) > 1;
    $h = '<section class="afis afis-' . e($yer) . ($coklu ? ' afis-coklu' : '') . '" aria-roledescription="slayt gösterisi" aria-label="Kampanyalar" data-kampanya>';
    $h .= '<div class="afis-iz" data-kampanya-iz' . ($coklu ? ' tabindex="0"' : '') . '>';
    foreach ($liste as $i => $k) {
        $ilk = $i === 0;
        $yukleme = $ilk && $oncelikli ? ' fetchpriority="high"' : ($ilk ? '' : ' loading="lazy"');
        $resim = kampanya_medya($k, $yukleme);
        // Farklı oranlı slaytlar aynı boyda durur; kısa görselin arkasını kendi bulanık hâli doldurur (aynı dosya, yeniden inmez).
        if ($coklu && !empty($k['gorsel'])) {
            $resim = '<span class="afis-zemin" aria-hidden="true">' . kampanya_resim((string) $k['gorsel'], empty($k['video']) ? $k['gorsel_mobil'] : null, '', $ilk ? '' : ' loading="lazy"') . '</span>' . $resim;
        }
        $dugme = trim((string) $k['dugme']) !== '' ? '<span class="afis-dugme">' . e($k['dugme']) . '</span>' : '';
        $etiket = $coklu ? ' role="group" aria-roledescription="slayt" aria-label="' . ($i + 1) . ' / ' . count($liste) . '"' : '';
        $sinif = 'afis-kare' . ($ilk ? ' etkin' : '');
        if ((string) $k['baglanti'] !== '') {
            $dis = preg_match('~^https?://~i', (string) $k['baglanti']) === 1 && !str_starts_with((string) $k['baglanti'], site_adresi());
            $h .= '<a class="' . $sinif . '" href="' . e($k['baglanti']) . '"' . ($dis ? ' target="_blank" rel="noopener"' : '') . $etiket . ' data-kare>' . $resim . $dugme . '</a>';
        } else {
            $h .= '<div class="' . $sinif . '"' . $etiket . ' data-kare>' . $resim . $dugme . '</div>';
        }
    }
    $h .= '</div>';
    if ($coklu) {
        $h .= '<div class="afis-kontrol">'
            . '<button class="afis-ok" type="button" data-kampanya-geri aria-label="Önceki kampanya"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>'
            . '<div class="afis-noktalar">';
        foreach ($liste as $i => $k) {
            $h .= '<button type="button" data-kampanya-nokta="' . $i . '" aria-label="' . e(($i + 1) . '. kampanya: ' . $k['baslik']) . '"' . ($i === 0 ? ' aria-current="true"' : '') . '></button>';
        }
        $h .= '</div>'
            . '<button class="afis-ok" type="button" data-kampanya-ileri aria-label="Sonraki kampanya"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>'
            . '</div>';
    }
    return $h . '</section>';
}
