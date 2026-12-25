<?php
declare(strict_types=1);

const GIRIS_HATA_SINIRI = 5;
const GIRIS_HATA_PENCERE_DK = 15;
const OTURUM_OMRU_SN = 28800;

function guvenlik_basliklari(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    guvenlik_csp();
    header_remove('X-Powered-By');
}

/**
 * CSP başlığını yazar; sonradan çağrılırsa öncekinin yerine geçer.
 * $ek: ['frame' => [...], 'script' => [...], 'ust' => [...] (bu sayfayı çerçeveleyebilecek kaynaklar)]
 */
function guvenlik_csp(array $ek = []): void
{
    $kaynak = static fn (string $tur, string $temel): string => trim($temel . ' ' . implode(' ', $ek[$tur] ?? []));
    header('Content-Security-Policy: ' . implode('; ', [
        // media-src blob: panelde seçilen videonun ilk karesini kapak yapmak için.
        "default-src 'self'", "img-src 'self' data: blob:", "media-src 'self' blob:", "style-src 'self'",
        'script-src ' . $kaynak('script', "'self'"), "font-src 'self'",
        'frame-src ' . $kaynak('frame', 'https://www.google.com'), "object-src 'none'", "base-uri 'self'",
        'form-action ' . $kaynak('form', "'self'"), 'frame-ancestors ' . $kaynak('ust', "'self'"),
    ]));
    if (!empty($ek['ust'])) {
        header_remove('X-Frame-Options');
    }
}

function oturum_baslat(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('sb_' . SITE_KOD);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => https_mi(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    // Ortak sunucuda paylaşılan klasör oturumları erken siler; panel kendi klasörünü kullanır.
    $klasor = SITE_KOK . '/gunluk/oturum';
    if ((is_dir($klasor) || @mkdir($klasor, 0700, true)) && is_writable($klasor)) {
        session_save_path($klasor);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }
    ini_set('session.gc_maxlifetime', (string) OTURUM_OMRU_SN);
    session_start();
}

function csrf_token(): string
{
    oturum_baslat();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_alan(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_gecerli(): bool
{
    oturum_baslat();
    $gelen = (string) ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''));
    return $gelen !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $gelen);
}

/** Sınırı aşan istekte PHP gövdeyi atar; bu durum CSRF hatası sanılmamalı. */
function istek_cok_buyuk_mu(): bool
{
    $uzunluk = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    return $uzunluk > 0 && $_POST === [] && $_FILES === [] && $uzunluk > ini_boyut((string) ini_get('post_max_size'));
}

function ini_boyut(string $deger): int
{
    $sayi = (int) $deger;
    return match (strtolower(substr(trim($deger), -1))) {
        'g' => $sayi * 1073741824,
        'm' => $sayi * 1048576,
        'k' => $sayi * 1024,
        default => $sayi,
    };
}

function json_istegi_mi(): bool
{
    return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

function json_yanit(array $veri, int $kod = 200): never
{
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

/** Paneldeki formların hiçbiri dizi alan göndermez; gelirse el yapımı istektir. */
function post_duz_mu(): bool
{
    foreach ($_POST as $deger) {
        if (is_array($deger)) {
            return false;
        }
    }
    return true;
}

/** Her panel POST'unun ilk satırı. */
function post_kontrol(): void
{
    oturum_baslat();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    if (istek_cok_buyuk_mu()) {
        $mesaj = 'Dosya çok büyük. Fotoğraf için daha küçük bir dosya, video için en fazla 15 MB seçin.';
        if (json_istegi_mi()) {
            json_yanit(['ok' => false, 'mesaj' => $mesaj], 413);
        }
        bildirim($mesaj, 'hata');
        yonlendir((string) strtok((string) ($_SERVER['REQUEST_URI'] ?? '/yonetim/'), '?'));
    }
    if (!post_duz_mu()) {
        if (json_istegi_mi()) {
            json_yanit(['ok' => false, 'mesaj' => 'Geçersiz istek.'], 400);
        }
        hata_sayfasi(400, 'Geçersiz istek', 'Bu istek işlenemedi. Sayfayı yenileyip yeniden deneyin.');
    }
    if (!csrf_gecerli()) {
        $oturumYok = empty($_SESSION['yonetici_id']);
        $mesaj = $oturumYok ? 'Oturumunuz kapanmış. Lütfen yeniden giriş yapın.' : 'Sayfanın süresi dolmuş. Sayfayı yenileyip yeniden deneyin.';
        if (json_istegi_mi()) {
            json_yanit(['ok' => false, 'mesaj' => $mesaj], 403);
        }
        if ($oturumYok) {
            bildirim($mesaj, 'hata');
            yonlendir('/yonetim/giris');
        }
        hata_sayfasi(403, 'Sayfanın süresi doldu', $mesaj);
    }
}

function bildirim(string $mesaj, string $tur = 'tamam'): void
{
    oturum_baslat();
    $_SESSION['bildirim'] = ['mesaj' => $mesaj, 'tur' => $tur];
}

function bildirim_al(): ?array
{
    $b = $_SESSION['bildirim'] ?? null;
    unset($_SESSION['bildirim']);
    return $b;
}

function istemci_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function giris_engelli_mi(string $ip): bool
{
    $s = vt()->prepare('SELECT COUNT(*) FROM giris_denemeleri WHERE ip = ? AND zaman > NOW() - INTERVAL ? MINUTE');
    $s->execute([$ip, GIRIS_HATA_PENCERE_DK]);
    return (int) $s->fetchColumn() >= GIRIS_HATA_SINIRI;
}

function giris_hatasi_kaydet(string $ip): void
{
    vt()->prepare('INSERT INTO giris_denemeleri (ip, zaman) VALUES (?, NOW())')->execute([$ip]);
    vt()->exec('DELETE FROM giris_denemeleri WHERE zaman < NOW() - INTERVAL 1 DAY');
}

/** Hiçbir parolayla eşleşmeyen özet. Maliyeti PASSWORD_DEFAULT ile aynıdır (PHP 8.4'te 10'dan 12'ye çıktı). */
function bos_parola_ozeti(): string
{
    return '$2y$' . (PHP_VERSION_ID >= 80400 ? '12' : '10') . '$' . str_repeat('.', 53);
}

/** Başarılıysa true. Kullanıcı yoksa da aynı süreyi harcar. */
function giris_yap(string $kullanici, string $parola): bool
{
    $s = vt()->prepare('SELECT id, parola_ozeti FROM yoneticiler WHERE kullanici_adi = ?');
    $s->execute([$kullanici]);
    $y = $s->fetch();
    $ozet = $y['parola_ozeti'] ?? bos_parola_ozeti();
    $dogru = password_verify($parola, $ozet);
    if ($y === false || !$dogru) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['yonetici_id'] = (int) $y['id'];
    $_SESSION['parola_izi'] = parola_izi((string) $y['parola_ozeti']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    vt()->prepare('UPDATE yoneticiler SET son_giris = NOW() WHERE id = ?')->execute([$y['id']]);
    vt()->prepare('DELETE FROM giris_denemeleri WHERE ip = ?')->execute([istemci_ip()]);
    return true;
}

/** Oturuma yazılan iz: şifre değişince eşleşmez, o şifreyle açılmış diğer oturumlar düşer. */
function parola_izi(string $ozet): string
{
    return hash('sha256', $ozet);
}

/** Oturum açıksa ve açıldığı şifre hâlâ geçerliyse true; değilse oturumdaki girişi siler. */
function oturum_gecerli_mi(): bool
{
    if (empty($_SESSION['yonetici_id'])) {
        return false;
    }
    $s = vt()->prepare('SELECT parola_ozeti FROM yoneticiler WHERE id = ?');
    $s->execute([$_SESSION['yonetici_id']]);
    $ozet = $s->fetchColumn();
    if ($ozet !== false && hash_equals(parola_izi((string) $ozet), (string) ($_SESSION['parola_izi'] ?? ''))) {
        return true;
    }
    unset($_SESSION['yonetici_id'], $_SESSION['parola_izi']);
    return false;
}

/** Tüm korumalı panel sayfalarının ilk satırı. */
function panel_koru(): void
{
    oturum_baslat();
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if (!oturum_gecerli_mi()) {
        if (json_istegi_mi()) {
            json_yanit(['ok' => false, 'mesaj' => 'Oturumunuz kapanmış. Lütfen yeniden giriş yapın.'], 401);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            bildirim('Oturumunuz kapanmış. Lütfen yeniden giriş yapın.', 'hata');
        }
        yonlendir('/yonetim/giris');
    }
    sema_guncelle();
    post_kontrol();
}
