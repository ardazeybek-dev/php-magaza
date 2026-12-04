<?php
declare(strict_types=1);

final class GorselHatasi extends RuntimeException
{
}

const GORSEL_ONAYARLAR = [
    'urun'            => ['g' => 800, 'y' => 800, 'kirp' => false, 'kucuk' => 240],
    'banner_masaustu' => ['g' => 1920, 'y' => 800, 'kirp' => true, 'kucuk' => 0],
    'banner_mobil'    => ['g' => 1000, 'y' => 1250, 'kirp' => true, 'kucuk' => 800],
    'alan'            => ['g' => 1920, 'y' => 1440, 'kirp' => false, 'kucuk' => 800],
    // Kampanya görselinde yazı olur: kırpılmaz, olduğu oranda kalır.
    // Tam genişlikte retina ekranda net kalsın diye 2880; telefona ve normal ekrana 1440'lık kopya iner.
    'kampanya'        => ['g' => 2880, 'y' => 2880, 'kirp' => false, 'kucuk' => 1440],
    'kampanya_mobil'  => ['g' => 1600, 'y' => 2000, 'kirp' => false, 'kucuk' => 0],
    'sayfa'           => ['g' => 1600, 'y' => 1200, 'kirp' => false, 'kucuk' => 800],
];
// Panel fotoğrafı tarayıcıda küçültür; bu sınırlar küçültme çalışmazsa gelen ham telefon fotoğrafı için.
const GORSEL_EN_BUYUK_BAYT = 52428800;
const GORSEL_EN_BUYUK_PIKSEL = 64000000;

function yuklenen_klasor(): string
{
    return WEB_KOK . '/yuklenen';
}

/** $_FILES girdisini doğrular, işler; kayıt adını döner. Hata mesajları kullanıcıya gösterilir. */
function gorsel_yukle(array $dosya, string $onayar): string
{
    $hata = (int) ($dosya['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($hata === UPLOAD_ERR_INI_SIZE || $hata === UPLOAD_ERR_FORM_SIZE) {
        throw new GorselHatasi('Dosya çok büyük. Lütfen daha küçük bir fotoğraf seçin.');
    }
    if ($hata !== UPLOAD_ERR_OK || !is_uploaded_file((string) $dosya['tmp_name'])) {
        throw new GorselHatasi('Fotoğraf yüklenemedi. Lütfen yeniden deneyin.');
    }
    if (preg_match('/\.(heic|heif)$/i', (string) ($dosya['name'] ?? ''))) {
        throw new GorselHatasi('Bu fotoğraf biçimi desteklenmiyor, lütfen JPG olarak yükleyin.');
    }
    return gorsel_isle((string) $dosya['tmp_name'], $onayar);
}

/**
 * Dosyayı içeriğine bakarak doğrular, yeniden kodlar, rastgele adla kaydeder.
 * $damga verilirse görselin üstüne yazılır (yalnızca örnek içerik aracı kullanır).
 */
function gorsel_isle(string $yol, string $onayar, ?string $damga = null): string
{
    if (!isset(GORSEL_ONAYARLAR[$onayar])) {
        throw new InvalidArgumentException('Bilinmeyen görsel ayarı');
    }
    if (filesize($yol) > GORSEL_EN_BUYUK_BAYT) {
        throw new GorselHatasi('Dosya çok büyük. Lütfen daha küçük bir fotoğraf seçin.');
    }
    $tur = (string) (new finfo(FILEINFO_MIME_TYPE))->file($yol);
    if (in_array($tur, ['image/heic', 'image/heif'], true)) {
        throw new GorselHatasi('Bu fotoğraf biçimi desteklenmiyor, lütfen JPG olarak yükleyin.');
    }
    if (!in_array($tur, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new GorselHatasi('Bu dosya bir fotoğraf değil. Lütfen JPG, PNG veya WebP seçin.');
    }
    $olcu = @getimagesize($yol);
    if ($olcu === false || $olcu[0] < 1 || $olcu[1] < 1) {
        throw new GorselHatasi('Fotoğraf okunamadı, dosya bozuk olabilir. Lütfen başka bir fotoğraf deneyin.');
    }
    if ($olcu[0] * $olcu[1] > GORSEL_EN_BUYUK_PIKSEL) {
        throw new GorselHatasi('Fotoğrafın çözünürlüğü çok yüksek. Lütfen daha küçük bir fotoğraf seçin.');
    }
    // 64 MP açık hâlde ~256 MB tutar; sunucunun varsayılan belleği yetmez.
    if (ini_boyut((string) ini_get('memory_limit')) < 1073741824 && (int) ini_get('memory_limit') !== -1) {
        @ini_set('memory_limit', '1024M');
    }
    $kaynak = match ($tur) {
        'image/jpeg' => @imagecreatefromjpeg($yol),
        'image/png'  => @imagecreatefrompng($yol),
        'image/webp' => @imagecreatefromwebp($yol),
    };
    if ($kaynak === false) {
        throw new GorselHatasi('Fotoğraf okunamadı, dosya bozuk olabilir. Lütfen başka bir fotoğraf deneyin.');
    }
    if ($tur === 'image/jpeg') {
        $kaynak = gorsel_dogrult($kaynak, $yol);
    }

    $ayar = GORSEL_ONAYARLAR[$onayar];
    $tuval = gorsel_olcekle($kaynak, $ayar['g'], $ayar['y'], $ayar['kirp']);
    if ($damga !== null) {
        gorsel_damgala($tuval, $damga);
    }
    $ad = bin2hex(random_bytes(12));
    gorsel_kaydet($tuval, $ad);
    if ($ayar['kucuk'] > 0) {
        gorsel_kaydet(gorsel_olcekle($tuval, $ayar['kucuk'], $ayar['kucuk'], false), $ad . '-k');
    }
    return $ad;
}

function gorsel_dogrult(GdImage $resim, string $yol): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $resim;
    }
    $exif = @exif_read_data($yol);
    $aci = match ((int) ($exif['Orientation'] ?? 1)) {
        3 => 180,
        6 => -90,
        8 => 90,
        default => 0,
    };
    if ($aci === 0) {
        return $resim;
    }
    $donuk = imagerotate($resim, $aci, 0);
    return $donuk === false ? $resim : $donuk;
}

/** Şeffaf alanları beyaza oturtur; büyütmez. */
function gorsel_olcekle(GdImage $kaynak, int $hedefG, int $hedefY, bool $kirp): GdImage
{
    $g = imagesx($kaynak);
    $y = imagesy($kaynak);
    $kx = 0;
    $ky = 0;
    $kg = $g;
    $ky2 = $y;
    if ($kirp) {
        $oran = $hedefG / $hedefY;
        if ($g / $y > $oran) {
            $kg = (int) round($y * $oran);
            $kx = (int) (($g - $kg) / 2);
        } else {
            $ky2 = (int) round($g / $oran);
            $ky = (int) (($y - $ky2) / 2);
        }
        $carpan = min(1, $hedefG / $kg);
    } else {
        $carpan = min(1, $hedefG / $g, $hedefY / $y);
    }
    $yeniG = max(1, (int) round($kg * $carpan));
    $yeniY = max(1, (int) round($ky2 * $carpan));
    $tuval = imagecreatetruecolor($yeniG, $yeniY);
    imagefill($tuval, 0, 0, (int) imagecolorallocate($tuval, 255, 255, 255));
    imagecopyresampled($tuval, $kaynak, 0, 0, $kx, $ky, $yeniG, $yeniY, $kg, $ky2);
    return $tuval;
}

function gorsel_damgala(GdImage $tuval, string $metin): void
{
    $yazi = CEKIRDEK . '/varlik/damga.ttf';
    $g = imagesx($tuval);
    $boyut = max(11, (int) round($g * 0.022));
    $kutu = imagettfbbox($boyut, 0, $yazi, $metin);
    $metinG = (int) abs($kutu[2] - $kutu[0]);
    $metinY = (int) abs($kutu[7] - $kutu[1]);
    $bosluk = (int) round($boyut * 0.7);
    // Kırpılan görsellerde de okunsun: yatayda ortada, üstten biraz aşağıda.
    $x = (int) (($g - $metinG) / 2);
    $y = (int) round(imagesy($tuval) * 0.14);
    $zemin = (int) imagecolorallocatealpha($tuval, 8, 48, 56, 25);
    imagefilledrectangle($tuval, $x - $bosluk, $y - $bosluk, $x + $metinG + $bosluk, $y + $metinY + $bosluk, $zemin);
    imagettftext($tuval, $boyut, 0, $x, $y + $metinY, (int) imagecolorallocate($tuval, 255, 255, 255), $yazi, $metin);
}

function gorsel_kaydet(GdImage $tuval, string $ad): void
{
    $klasor = yuklenen_klasor();
    if (!is_dir($klasor)) {
        // Yayın paketi yuklenen/ klasörünü taşımaz; ilk yüklemede açılır.
        @mkdir($klasor, 0755, true);
    }
    $tamam = @imagejpeg($tuval, "{$klasor}/{$ad}.jpg", 84);
    if ($tamam && function_exists('imagewebp')) {
        $tamam = @imagewebp($tuval, "{$klasor}/{$ad}.webp", 80);
    }
    if (!$tamam) {
        // Disk dolu veya klasör yazılamıyor: eski fotoğrafı silip "kaydedildi" demek yerine dur.
        @unlink("{$klasor}/{$ad}.jpg");
        @unlink("{$klasor}/{$ad}.webp");
        throw new GorselHatasi('Fotoğraf sunucuya kaydedilemedi. Eski fotoğraf yerinde duruyor, lütfen biraz sonra yeniden deneyin.');
    }
}

// Sunucunun upload_max_filesize sınırı 16M; hareketli kampanya görseli bunun altında kalmalı.
const VIDEO_EN_BUYUK_BAYT = 15728640;

/** Yüklenen dosya video mu (adına, türüne ya da içeriğine bakarak). */
function video_mu(array $dosya): bool
{
    if (preg_match('/\.(mp4|m4v|mov)$/i', (string) ($dosya['name'] ?? '')) || str_starts_with((string) ($dosya['type'] ?? ''), 'video/')) {
        return true;
    }
    $yol = (string) ($dosya['tmp_name'] ?? '');
    return $yol !== '' && is_file($yol) && str_starts_with((string) (new finfo(FILEINFO_MIME_TYPE))->file($yol), 'video/');
}

/**
 * MP4'teki izlerin kodlayıcı adları (avc1, hvc1, mp4a…): üst düzey kutular arasında moov bulunur,
 * içindeki her stsd kutusunun ilk girdisinin türü okunur. Video verisi (mdat) okunmaz.
 */
function mp4_kodlayicilar(string $yol): array
{
    $d = @fopen($yol, 'rb');
    if ($d === false) {
        return [];
    }
    $boy = (int) filesize($yol);
    $moov = '';
    $yer = 0;
    while ($yer + 8 <= $boy) {
        fseek($d, $yer);
        $bas = (string) fread($d, 16);
        if (strlen($bas) < 8) {
            break;
        }
        $kutu = (int) unpack('N', substr($bas, 0, 4))[1];
        $tur = substr($bas, 4, 4);
        $ust = 8;
        if ($kutu === 1 && strlen($bas) === 16) {
            $u = unpack('Nyuksek/Ndusuk', substr($bas, 8, 8));
            $kutu = (int) $u['yuksek'] * 4294967296 + (int) $u['dusuk'];
            $ust = 16;
        } elseif ($kutu === 0) {
            $kutu = $boy - $yer;
        }
        if ($kutu < $ust) {
            break;
        }
        if ($tur === 'moov') {
            fseek($d, $yer + $ust);
            $moov = (string) fread($d, min($kutu - $ust, 8388608));
            break;
        }
        $yer += $kutu;
    }
    fclose($d);
    $kodlar = [];
    $ara = 0;
    while (($p = strpos($moov, 'stsd', $ara)) !== false) {
        $kodlar[] = substr($moov, $p + 16, 4);
        $ara = $p + 4;
    }
    return array_values(array_unique($kodlar));
}

/** MP4'ü olduğu gibi saklar (yeniden kodlanmaz); içeriğine bakarak doğrular. Kayıt adını döner. */
function video_yukle(array $dosya): string
{
    $hata = (int) ($dosya['error'] ?? UPLOAD_ERR_NO_FILE);
    $buyuk = 'Video çok büyük, en fazla 15 MB olabilir. Canva\'da indirirken kaliteyi 720p seçin ya da videoyu kısaltın.';
    if ($hata === UPLOAD_ERR_INI_SIZE || $hata === UPLOAD_ERR_FORM_SIZE) {
        throw new GorselHatasi($buyuk);
    }
    $yol = (string) ($dosya['tmp_name'] ?? '');
    if ($hata !== UPLOAD_ERR_OK || !is_uploaded_file($yol)) {
        throw new GorselHatasi('Video yüklenemedi. Lütfen yeniden deneyin.');
    }
    if (filesize($yol) > VIDEO_EN_BUYUK_BAYT) {
        throw new GorselHatasi($buyuk);
    }
    $bas = (string) file_get_contents($yol, false, null, 0, 12);
    if (substr($bas, 4, 4) !== 'ftyp') {
        throw new GorselHatasi('Bu dosya MP4 video değil. Canva\'da İndir > MP4 Video seçerek indirin.');
    }
    if (substr($bas, 8, 4) === 'qt  ') {
        throw new GorselHatasi('MOV videosu her tarayıcıda oynamaz. Lütfen MP4 olarak indirip yükleyin.');
    }
    // HEVC (iPhone kaydı) Firefox'ta ve birçok Android/Windows tarayıcısında oynamaz; Canva'nın H.264 MP4'ü her yerde oynar.
    $kodlar = mp4_kodlayicilar($yol);
    if (array_intersect($kodlar, ['hvc1', 'hev1']) !== []) {
        throw new GorselHatasi('Bu video her telefonda oynamayan bir biçimde (HEVC). Canva\'da Paylaş > İndir > MP4 Video seçip indirdiğiniz dosyayı yükleyin.');
    }
    if (!in_array('avc1', $kodlar, true) && !in_array('avc3', $kodlar, true)) {
        throw new GorselHatasi('Bu video her tarayıcıda oynamayabilir. Canva\'da Paylaş > İndir > MP4 Video seçip indirdiğiniz dosyayı yükleyin.');
    }
    $klasor = yuklenen_klasor();
    if (!is_dir($klasor)) {
        @mkdir($klasor, 0755, true);
    }
    $ad = bin2hex(random_bytes(12));
    if (!@move_uploaded_file($yol, "{$klasor}/{$ad}.mp4")) {
        throw new GorselHatasi('Video sunucuya kaydedilemedi. Lütfen biraz sonra yeniden deneyin.');
    }
    @chmod("{$klasor}/{$ad}.mp4", 0644);
    return $ad;
}

function gorsel_sil(?string $ad): void
{
    if ($ad === null || !preg_match('/^[a-f0-9]{24}$/', $ad)) {
        return;
    }
    foreach (["{$ad}.jpg", "{$ad}.webp", "{$ad}-k.jpg", "{$ad}-k.webp", "{$ad}.mp4"] as $dosya) {
        $tam = yuklenen_klasor() . '/' . $dosya;
        if (is_file($tam)) {
            unlink($tam);
        }
    }
}

/**
 * Kayıtlı görsel için <picture> üretir. Görsel yoksa boş döner; yer tutucu çağıranın işidir.
 * $kucuk: 400 px'lik kopyayı kullan (listeler için).
 */
function gorsel_html(?string $ad, string $alt, array $secenek = []): string
{
    if ($ad === null || $ad === '' || !preg_match('/^[a-f0-9]{24}$/', $ad)) {
        return '';
    }
    $son = !empty($secenek['kucuk']) ? '-k' : '';
    $sinif = isset($secenek['sinif']) ? ' class="' . e($secenek['sinif']) . '"' : '';
    $yukleme = !empty($secenek['oncelikli']) ? ' fetchpriority="high"' : ' loading="lazy"';
    $olcu = '';
    if (isset($secenek['g'], $secenek['y'])) {
        $olcu = ' width="' . (int) $secenek['g'] . '" height="' . (int) $secenek['y'] . '"';
    }
    $liste = '/yuklenen/' . $ad . $son . '.webp';
    $boylar = '';
    if ($son === '' && is_file(yuklenen_klasor() . "/{$ad}-k.webp") && is_file(yuklenen_klasor() . "/{$ad}.webp")) {
        $k = getimagesize(yuklenen_klasor() . "/{$ad}-k.webp");
        $b = getimagesize(yuklenen_klasor() . "/{$ad}.webp");
        if ($k && $b && $k[0] < $b[0]) {
            $liste = '/yuklenen/' . $ad . '-k.webp ' . (int) $k[0] . 'w, /yuklenen/' . $ad . '.webp ' . (int) $b[0] . 'w';
            $boylar = ' sizes="' . e($secenek['boy'] ?? foto_boyu(!empty($secenek['oncelikli']))) . '"';
        }
    }
    $webp = is_file(yuklenen_klasor() . "/{$ad}{$son}.webp")
        ? '<source srcset="' . $liste . '"' . $boylar . ' type="image/webp">' : '';
    return '<picture>' . $webp . '<img src="/yuklenen/' . $ad . $son . '.jpg" alt="' . e($alt) . '"' . $sinif . $olcu . ' decoding="async"' . $yukleme . '></picture>';
}
