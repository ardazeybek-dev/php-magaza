<?php
declare(strict_types=1);

function e(?string $metin): string
{
    return htmlspecialchars($metin ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 275 → "275 TL", 1250 → "1.250 TL", 12.5 → "12,50 TL" */
function fiyat_yaz($fiyat): string
{
    if ($fiyat === null || $fiyat === '') {
        return '';
    }
    $sayi = (float) $fiyat;
    $kurus = abs($sayi - round($sayi)) >= 0.005;
    return number_format($sayi, $kurus ? 2 : 0, ',', '.') . ' TL';
}

/** Fiyat kutusunda gösterilecek biçim: 275 ya da 12,50 */
function fiyat_girdi($fiyat): string
{
    if ($fiyat === null || $fiyat === '') {
        return '';
    }
    $sayi = (float) $fiyat;
    return abs($sayi - round($sayi)) >= 0.005 ? number_format($sayi, 2, ',', '') : (string) (int) round($sayi);
}

/** "1.250,50", "1250.5", "275" → float; geçersizse null */
function fiyat_oku(string $girdi): ?float
{
    $temiz = trim(str_ireplace(['tl', '₺', ' '], '', $girdi));
    if ($temiz === '') {
        return null;
    }
    if (str_contains($temiz, ',')) {
        $temiz = str_replace(['.', ','], ['', '.'], $temiz);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $temiz)) {
        $temiz = str_replace('.', '', $temiz);
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $temiz)) {
        return null;
    }
    return (float) $temiz;
}

function slug_uret(string $metin): string
{
    $metin = strtr($metin, ['ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u']);
    $metin = strtolower($metin);
    $metin = (string) preg_replace('/[^a-z0-9]+/', '-', $metin);
    $metin = trim($metin, '-');
    return $metin === '' ? 'kayit' : $metin;
}

function slug_benzersiz(string $tablo, string $metin, int $haricId = 0): string
{
    if (!in_array($tablo, ['kategoriler', 'urunler', 'istirakler', 'faaliyetler'], true)) {
        throw new InvalidArgumentException('Geçersiz tablo');
    }
    $temel = slug_uret($metin);
    $aday = $temel;
    $sira = 2;
    $sorgu = vt()->prepare("SELECT 1 FROM {$tablo} WHERE slug = ? AND id <> ?");
    while (true) {
        $sorgu->execute([$aday, $haricId]);
        if ($sorgu->fetchColumn() === false) {
            return $aday;
        }
        $aday = $temel . '-' . $sira++;
    }
}

/** Ayarlar tablosundan değer okur; tablo boşsa varsayılanı döner. */
function ayar(string $anahtar, string $varsayilan = ''): string
{
    static $hepsi = null;
    if ($hepsi === null) {
        $hepsi = vt()->query('SELECT anahtar, deger FROM ayarlar')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $deger = $hepsi[$anahtar] ?? '';
    return $deger === '' ? $varsayilan : (string) $deger;
}

function ayar_yaz(string $anahtar, string $deger): void
{
    vt()->prepare('INSERT INTO ayarlar (anahtar, deger) VALUES (?, ?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)')
        ->execute([$anahtar, $deger]);
}

function https_mi(): bool
{
    return ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
}

function site_adresi(): string
{
    if (AYAR['site_url'] !== '') {
        return rtrim(AYAR['site_url'], '/');
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) {
        $host = 'localhost';
    }
    return (https_mi() ? 'https://' : 'http://') . $host;
}

function yonlendir(string $yol, int $kod = 303): never
{
    header('Location: ' . $yol, true, $kod);
    exit;
}

/** Tarayıcıyı hemen yönlendirir, yavaş işi (e-posta, SMS) bağlantı kapandıktan sonra yapar. */
function yanit_bitir_sonra(string $yol, callable $is): never
{
    header('Location: ' . $yol, true, 303);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }
    ignore_user_abort(true);
    try {
        $is();
    } catch (Throwable $h) {
        error_log('Yanıt sonrası iş: ' . $h->getMessage());
    }
    exit;
}

/** Adresteki metin parametresi; ?ad[]=x gibi dizi gelirse boş sayılır. */
function adres_metni(string $ad): string
{
    $deger = $_GET[$ad] ?? '';
    return is_string($deger) ? $deger : '';
}

/** "0 212 555 00 00", "212 555 00 00", "0090 212 555 00 00" → "+902125550000"; başka ülke kodu olduğu gibi kalır. */
function tel_baglanti(string $telefon): string
{
    $rakam = (string) preg_replace('/\D+/', '', $telefon);
    if (str_starts_with($rakam, '00')) {
        $rakam = substr($rakam, 2);
    } elseif (str_starts_with($rakam, '0')) {
        $rakam = '90' . substr($rakam, 1);
    } elseif (strlen($rakam) === 10) {
        $rakam = '90' . $rakam;
    }
    return '+' . $rakam;
}

/** "0 555 000 00 00" → "https://wa.me/905550000000" */
function whatsapp_baglanti(string $telefon): string
{
    return 'https://wa.me/' . ltrim(tel_baglanti($telefon), '+');
}

/** Tema görseli: public/assets/foto/<ad>.webp */
/**
 * Bu istekte atıf isteyen lisanslı bir hazır fotoğraf basıldı mı? Basıldıysa sayfa sonunda
 * "Görsel kaynakları" bağlantısı çıkar; müşteri kendi fotoğraflarını yükledikçe kendiliğinden kaybolur.
 */
function lisansli_foto_var(?string $ad = null): bool
{
    static $kaynaklar = null, $basildi = false;
    if ($ad !== null) {
        $kaynaklar ??= require CEKIRDEK . '/foto-kaynaklari.php';
        if (isset($kaynaklar[$ad]) && $kaynaklar[$ad][2] !== 'CC0') {
            $basildi = true;
        }
    }
    return $basildi;
}

function foto_img(string $ad, string $alt = '', bool $oncelikli = false, string $ek = ''): string
{
    lisansli_foto_var($ad);
    $dosya = WEB_KOK . '/assets/foto/' . $ad . '.webp';
    $o = is_file($dosya) ? (getimagesize($dosya) ?: [1600, 1000]) : [1600, 1000];
    $liste = [];
    foreach ([640, 1024] as $g) {
        if (is_file(WEB_KOK . '/assets/foto/' . $ad . '-' . $g . '.webp')) {
            $liste[] = '/assets/foto/' . e($ad) . '-' . $g . '.webp ' . $g . 'w';
        }
    }
    $boylar = '';
    if ($liste !== []) {
        $liste[] = '/assets/foto/' . e($ad) . '.webp ' . (int) $o[0] . 'w';
        $boylar = ' srcset="' . implode(', ', $liste) . '" sizes="' . foto_boyu($oncelikli) . '"';
    }
    return '<img src="/assets/foto/' . e($ad) . '.webp"' . $boylar . ' alt="' . e($alt) . '" width="' . (int) $o[0] . '" height="' . (int) $o[1] . '"'
        . ($oncelikli ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . ($ek !== '' ? ' ' . $ek : '') . '>';
}

/** Sayfanın ilk görünen fotoğrafını tarayıcıya erkenden bildirir */
function foto_onyukle(?string $yuklu, string $yedek): string
{
    $yuklu = (string) $yuklu;
    if ($yuklu !== '') {
        if (!preg_match('/^[a-f0-9]{24}$/', $yuklu) || !is_file(yuklenen_klasor() . "/{$yuklu}.webp")) {
            return '';
        }
        $ana = '/yuklenen/' . $yuklu . '.webp';
        $k = is_file(yuklenen_klasor() . "/{$yuklu}-k.webp") ? getimagesize(yuklenen_klasor() . "/{$yuklu}-k.webp") : false;
        $b = getimagesize(yuklenen_klasor() . "/{$yuklu}.webp");
        $liste = $k && $b && $k[0] < $b[0] ? '/yuklenen/' . $yuklu . '-k.webp ' . (int) $k[0] . 'w, ' . $ana . ' ' . (int) $b[0] . 'w' : '';
    } else {
        $dosya = WEB_KOK . '/assets/foto/' . $yedek . '.webp';
        if (!is_file($dosya)) {
            return '';
        }
        $ana = '/assets/foto/' . $yedek . '.webp';
        $parca = [];
        foreach ([640, 1024] as $g) {
            if (is_file(WEB_KOK . '/assets/foto/' . $yedek . '-' . $g . '.webp')) {
                $parca[] = '/assets/foto/' . $yedek . '-' . $g . '.webp ' . $g . 'w';
            }
        }
        $o = getimagesize($dosya);
        $liste = $parca !== [] && $o ? implode(', ', $parca) . ', ' . $ana . ' ' . (int) $o[0] . 'w' : '';
    }
    return '<link rel="preload" as="image" href="' . e($ana) . '"' . ($liste !== '' ? ' imagesrcset="' . e($liste) . '" imagesizes="' . foto_boyu(true) . '"' : '') . ' fetchpriority="high">';
}

/** Açılış fotoğrafı tam genişlik, diğerleri masaüstünde en fazla ekranın üçte ikisi kadar yer kaplar */
function foto_boyu(bool $oncelikli): string
{
    return $oncelikli ? '(max-width: 900px) 70vw, 100vw' : '(max-width: 900px) 50vw, 66vw';
}

/** Panelden yüklenen görsel varsa onu, yoksa tema görselini verir */
function foto_sec(?string $gorsel, string $yedek, string $alt = '', array $secenek = []): string
{
    $h = gorsel_html($gorsel, $alt, $secenek);
    return $h !== '' ? $h : foto_img($yedek, $alt, !empty($secenek['oncelikli']));
}

/** Panelden o alana yüklenmiş görselin adı; yoksa boş. */
function site_foto_adi(string $alan): string
{
    $ad = ayar('foto_' . $alan);
    return preg_match('/^[a-f0-9]{24}$/', $ad) === 1 && is_file(yuklenen_klasor() . "/{$ad}.jpg") ? $ad : '';
}

/** Görseller ekranından değiştirilebilen fotoğraf. foto_img ile aynı yapıyı üretir, tasarım değişmez. */
function site_foto(string $alan, string $yedek, string $alt = '', bool $oncelikli = false, string $ek = ''): string
{
    $ad = site_foto_adi($alan);
    if ($ad === '') {
        return foto_img($yedek, $alt, $oncelikli, $ek);
    }
    $son = is_file(yuklenen_klasor() . "/{$ad}.webp") ? 'webp' : 'jpg';
    $o = getimagesize(yuklenen_klasor() . "/{$ad}.{$son}") ?: [1600, 1200];
    $boylar = '';
    $kucuk = yuklenen_klasor() . "/{$ad}-k.{$son}";
    $ko = is_file($kucuk) ? getimagesize($kucuk) : false;
    if ($ko && $ko[0] < $o[0]) {
        $boylar = ' srcset="/yuklenen/' . $ad . '-k.' . $son . ' ' . (int) $ko[0] . 'w, /yuklenen/' . $ad . '.' . $son . ' ' . (int) $o[0] . 'w" sizes="' . foto_boyu($oncelikli) . '"';
    }
    return '<img src="/yuklenen/' . $ad . '.' . $son . '"' . $boylar . ' alt="' . e($alt) . '" width="' . (int) $o[0] . '" height="' . (int) $o[1] . '"'
        . ($oncelikli ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . ($ek !== '' ? ' ' . $ek : '') . '>';
}

/**
 * Şablona doğrudan adresle yazılan tema fotoğrafı (assets/foto/<ad>.webp). Panelde aynı adla
 * (boy ekisiz: uretim-640 → uretim) fotoğraf yüklendiyse onun adresini verir.
 */
function degisir_foto_url(string $ad): string
{
    $yuklu = site_foto_adi((string) preg_replace('/-(640|1024)$/', '', $ad));
    if ($yuklu !== '') {
        return varlik('yuklenen/' . $yuklu . (is_file(yuklenen_klasor() . "/{$yuklu}.webp") ? '.webp' : '.jpg'));
    }
    return varlik('assets/foto/' . $ad . '.webp');
}

function site_foto_yazi(string $alan, string $varsayilan): string
{
    return ayar('yazi_' . $alan, $varsayilan);
}

/** Değiştirilen dosyanın önbellekten çıkması için sürüm ekli varlık adresi */
function varlik(string $yol): string
{
    $tam = WEB_KOK . '/' . ltrim($yol, '/');
    return '/' . ltrim($yol, '/') . (is_file($tam) ? '?s=' . filemtime($tam) : '');
}

/** Boş satırla ayrılmış metni kaçırılmış paragraflara çevirir. */
function paragraflar(string $metin): string
{
    $parcalar = preg_split('/\R{2,}/u', trim($metin)) ?: [];
    $cikti = '';
    foreach ($parcalar as $p) {
        if (trim($p) !== '') {
            $cikti .= '<p>' . nl2br(e(trim($p))) . '</p>';
        }
    }
    return $cikti;
}

function hata_sayfasi(int $kod, string $baslik, string $metin): never
{
    http_response_code($kod);
    header('Content-Type: text/html; charset=utf-8');
    $panel = str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/yonetim');
    $stil = $panel ? '<link rel="stylesheet" href="/yonetim/varlik?d=panel.css">' : '';
    $govde = $panel
        ? '<body class="panel giris-sayfa"><main class="giris-kutu"><h1>' . e($baslik) . '</h1><p>' . e($metin) . '</p><p><a class="dugme dugme-birincil dugme-tam" href="/yonetim/">Panele dön</a></p></main></body>'
        : '<body><h1>' . e($baslik) . '</h1><p>' . e($metin) . '</p><p><a href="/">Ana sayfaya dön</a></p></body>';
    echo '<!doctype html><html lang="tr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>' . e($baslik) . '</title>' . $stil . $govde . '</html>';
    exit;
}
