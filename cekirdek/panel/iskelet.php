<?php
declare(strict_types=1);

function panel_ayar(): array
{
    static $ayar = null;
    return $ayar ??= require SITE_KOK . '/panel-ayar.php';
}

const PANEL_SIMGELER = [
    'urun'     => '<path d="M5 3v8a3 3 0 0 0 3 3v7M8 3v6M11 3v8a3 3 0 0 1-3 3M18 21v-7h-3V7a4 4 0 0 1 3-4z"/>',
    'kategori' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
    'banner'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="15.5" cy="9.5" r="1.5"/>',
    'sayfa'    => '<path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h7M9 8h3"/>',
    'ayar'     => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
    'istirak'  => '<path d="M4 21V9l8-6 8 6v12"/><path d="M9 21v-7h6v7"/>',
    'kilit'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'ev'       => '<path d="M3 11.5 12 4l9 7.5"/><path d="M6 10v10h12V10"/>',
    'acilis'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 13h18"/>',
    'yardim'   => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.6 2.2c-.7.4-1.1 1-1.1 1.8M12 17h.01"/>',
    'dis'      => '<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
    'sepet'    => '<path d="M3 4h2l2.4 11h11.2L21 8H6.2"/><circle cx="9" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/>',
    'uye'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'kargo'    => '<path d="M3 7h11v10H3zM14 10h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.5"/><circle cx="17" cy="18" r="1.5"/>',
    'yenile'   => '<path d="M20 11a8 8 0 0 0-14.6-4.5L4 8M4 4v4h4M4 13a8 8 0 0 0 14.6 4.5L20 16M20 20v-4h-4"/>',
];

function panel_simge(string $ad): string
{
    return '<svg class="simge" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . (PANEL_SIMGELER[$ad] ?? '') . '</svg>';
}

/** Menüdeki ekran adı: başlıklar menüyle aynı kalsın */
function panel_etiket(string $kod, string $yedek): string
{
    foreach (panel_ayar()['menu'] as $m) {
        if ($m['kod'] === $kod) {
            return $m['etiket'];
        }
    }
    return $yedek;
}

/** Panel sitenin kendi yazı tipiyle açılır: assets/yazi içinde hangisi varsa. */
function panel_yazi(): string
{
    foreach (['hanken', 'instrument', 'figtree'] as $ad) {
        if (is_file(WEB_KOK . '/assets/yazi/' . $ad . '-latin.woff2')) {
            return $ad;
        }
    }
    return '';
}

function panel_ust(string $baslik, string $aktif = ''): void
{
    $ayar = panel_ayar();
    $b = bildirim_al();
    $siteYol = '/';
    foreach ($ayar['menu'] as $m) {
        if ($m['kod'] === $aktif && isset($m['site'])) {
            $siteYol = $m['site'];
        }
    }
    ?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="/assets/simge.png" type="image/png">
<title><?= e($baslik) ?> | <?= e($ayar['marka']) ?> Paneli</title>
<link rel="stylesheet" href="/yonetim/varlik?d=panel.css&amp;s=<?= (int) filemtime(CEKIRDEK . '/varlik/panel.css') ?>">
<script src="/yonetim/varlik?d=panel.js&amp;s=<?= (int) filemtime(CEKIRDEK . '/varlik/panel.js') ?>" defer></script>
</head>
<body class="panel" data-tema="<?= e($ayar['tema'] ?? '') ?>" data-yazi="<?= e(panel_yazi()) ?>" data-site="<?= e($siteYol) ?>">
<header class="ust">
  <a class="ust-marka" href="/yonetim/"><img src="/assets/logo-isaret.png" alt=""><span><?= e($ayar['marka']) ?></span></a>
  <div class="ust-sag">
    <a class="ust-site ust-yardim" href="/yonetim/yardim"<?= $aktif === 'yardim' ? ' aria-current="page"' : '' ?>><?= panel_simge('yardim') ?><span>Yardım</span></a>
    <a class="ust-site" href="/" target="_blank" rel="noopener"><?= panel_simge('dis') ?><span>Siteyi Gör</span></a>
  </div>
</header>
<nav class="gezinti" aria-label="Panel menüsü">
  <a href="/yonetim/"<?= $aktif === 'ana' ? ' aria-current="page"' : '' ?>><?= panel_simge('ev') ?><span>Ana ekran</span></a>
<?php foreach ($ayar['menu'] as $m): if (($m['gezinti'] ?? true) === false) { continue; } ?>
  <a href="<?= e($m['yol']) ?>"<?= $m['kod'] === $aktif ? ' aria-current="page"' : '' ?>><?= panel_simge($m['simge']) ?><span class="gez-uzun"><?= e($m['etiket']) ?></span><span class="gez-kisa"><?= e($m['kisa'] ?? $m['etiket']) ?></span></a>
<?php endforeach; ?>
</nav>
<main class="icerik" id="panel-govde">
<div class="bildirim-alan" aria-live="polite"><?php if ($b !== null): ?><p class="bildirim bildirim-<?= e($b['tur']) ?>"><?= e($b['mesaj']) ?><?php if ($b['tur'] === 'tamam'): ?> <a href="<?= e($siteYol) ?>" target="_blank" rel="noopener">Sitede gör</a><?php endif; ?></p><?php endif; ?></div>
<?php
}

function panel_alt(): void
{
    ?>
</main>
<dialog class="onay" id="onay-kutusu">
  <p id="onay-metni"></p>
  <div class="onay-dugmeler">
    <button type="button" class="dugme dugme-ikincil" data-onay-vazgec>Vazgeç</button>
    <button type="button" class="dugme dugme-tehlike" data-onay-evet>Evet, sil</button>
  </div>
</dialog>
<script type="application/json" id="tur-adimlari"><?= json_encode(panel_ayar()['tur'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>
<?php
}

/** Düzenlenen kayıt örnek içerikse işaret kutusu gösterir. */
function ornek_kutusu(array $kayit): string
{
    if (empty($kayit['ornek'])) {
        return '';
    }
    return '<div class="ornek-uyari"><strong>Bu bilgi şimdilik örnek.</strong> Gerçeğini girince aşağıdaki kutuyu işaretleyin, "Örnek" etiketi kalkar.'
        . '<label class="onay-satir"><input type="checkbox" name="ornek_kaldir" value="1"> Bu bilgi artık gerçek</label></div>';
}

/** Görsel alanı: mevcut görsel, seçim, önizleme. */
/**
 * Görsel alanı: mevcut görsel, seçim, önizleme.
 * $videoOlur: MP4 de seçilebilir; panel.js videonun ilk karesini "{$ad}_kapak" alanına kapak resmi olarak koyar.
 */
function gorsel_alani(string $ad, string $etiket, ?string $mevcut, string $yardim = '', bool $kaldirilabilir = true, int $enBuyuk = 0, bool $videoOlur = false, ?string $mevcutVideo = null): string
{
    $h = '<div class="alan gorsel-alan"><label for="' . e($ad) . '">' . e($etiket) . '</label>';
    if ($mevcutVideo) {
        $h .= '<div class="gorsel-mevcut"><video src="/yuklenen/' . e($mevcutVideo) . '.mp4"' . ($mevcut ? ' poster="/yuklenen/' . e($mevcut) . '.jpg"' : '') . ' muted loop playsinline autoplay preload="metadata"></video></div>';
    } elseif ($mevcut) {
        $h .= '<div class="gorsel-mevcut">' . gorsel_html($mevcut, '', ['kucuk' => is_file(yuklenen_klasor() . "/{$mevcut}-k.jpg")]) . '</div>';
    }
    $h .= '<input type="file" id="' . e($ad) . '" name="' . e($ad) . '" accept="image/jpeg,image/png,image/webp,.heic,.heif' . ($videoOlur ? ',video/mp4,.mp4' : '') . '" data-kucult' . ($enBuyuk > 0 ? '="' . $enBuyuk . '"' : '') . '>';
    if ($videoOlur) {
        $h .= '<input type="file" name="' . e($ad) . '_kapak" accept="image/jpeg" hidden data-kapak>';
    }
    $h .= '<img class="onizleme" alt="Seçilen fotoğrafın önizlemesi" hidden>';
    if ($videoOlur) {
        $h .= '<p class="secim-bilgi" role="status" hidden></p>';
    }
    if ($yardim !== '') {
        $h .= '<p class="yardim">' . e($yardim) . '</p>';
    }
    if (($mevcut || $mevcutVideo) && $kaldirilabilir) {
        $h .= '<label class="onay-satir"><input type="checkbox" name="' . e($ad) . '_kaldir" value="1"> ' . ($mevcutVideo ? 'Videoyu kaldır' : 'Fotoğrafı kaldır') . '</label>';
    }
    return $h . '</div>';
}

/** Yüklenen dosya varsa işler; yoksa null. */
function yuklenen_gorsel(string $alan, string $onayar): ?string
{
    if (empty($_FILES[$alan]) || (int) $_FILES[$alan]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return gorsel_yukle($_FILES[$alan], $onayar);
}

/** Yalnızca site içi yol ya da http(s) adresi kabul eder. */
function guvenli_baglanti(string $girdi): ?string
{
    $g = trim($girdi);
    if ($g === '') {
        return '';
    }
    if (preg_match('~^/(?!/)~', $g) || preg_match('~^https?://[^\s]+$~i', $g)) {
        return $g;
    }
    return null;
}

/** Yukarı/aşağı taşıma: sırayı yeniden numaralar. */
function sira_tasi(string $tablo, int $id, string $yon, string $kosul = '1=1', array $deger = []): void
{
    if (!in_array($tablo, ['kategoriler', 'urunler', 'bannerlar', 'kampanyalar', 'istirakler', 'faaliyetler', 'galeri'], true)) {
        throw new InvalidArgumentException('Geçersiz tablo');
    }
    $s = vt()->prepare("SELECT id FROM {$tablo} WHERE {$kosul} ORDER BY sira, id");
    $s->execute($deger);
    $idler = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    $yer = array_search($id, $idler, true);
    if ($yer === false) {
        return;
    }
    $hedef = $yon === 'yukari' ? $yer - 1 : $yer + 1;
    if (!isset($idler[$hedef])) {
        return;
    }
    [$idler[$yer], $idler[$hedef]] = [$idler[$hedef], $idler[$yer]];
    $g = vt()->prepare("UPDATE {$tablo} SET sira = ? WHERE id = ?");
    foreach ($idler as $i => $kayit) {
        $g->execute([$i + 1, $kayit]);
    }
}
