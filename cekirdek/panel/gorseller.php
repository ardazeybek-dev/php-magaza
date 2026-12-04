<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$gruplar = (panel_ayar()['gorsel_alanlari'])();
$alanlar = array_merge(...array_values($gruplar));

// 'sayfa' anahtarı olan alanın fotoğrafı, Yazılar ekranındaki o sayfanın fotoğrafıdır; ikisi aynı kaydı değiştirir.
function alan_gorseli(string $anahtar, array $alan): string
{
    if (!isset($alan['sayfa'])) {
        return ayar('foto_' . $anahtar);
    }
    $s = vt()->prepare('SELECT gorsel FROM sayfalar WHERE slug = ?');
    $s->execute([$alan['sayfa']]);
    return (string) $s->fetchColumn();
}

function alan_gorseli_yaz(string $anahtar, array $alan, string $ad): void
{
    if (!isset($alan['sayfa'])) {
        ayar_yaz('foto_' . $anahtar, $ad);
        return;
    }
    vt()->prepare('UPDATE sayfalar SET gorsel = ? WHERE slug = ?')->execute([$ad !== '' ? $ad : null, $alan['sayfa']]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $anahtar = (string) ($_POST['alan'] ?? '');
    $alan = $alanlar[$anahtar] ?? null;
    if ($alan === null) {
        bildirim('Bu alan bulunamadı.', 'hata');
        yonlendir('/yonetim/gorseller');
    }
    $eski = alan_gorseli($anahtar, $alan);
    switch ((string) ($_POST['islem'] ?? '')) {
        case 'yukle':
            try {
                $yeni = yuklenen_gorsel('foto', $alan['onayar']);
                if ($yeni === null) {
                    bildirim('Lütfen bir fotoğraf seçin.', 'hata');
                    break;
                }
                alan_gorseli_yaz($anahtar, $alan, $yeni);
                gorsel_sil($eski !== '' ? $eski : null);
                // Küçük ya da çok ince fotoğraf sitede bulanık veya kırpık görünür: kabul et ama söyle.
                $olcu = is_file(yuklenen_klasor() . "/{$yeni}.webp") ? getimagesize(yuklenen_klasor() . "/{$yeni}.webp") : false;
                $uyari = '';
                if ($olcu && ($olcu[0] < $alan['g'] / 2 || $olcu[1] < $alan['y'] / 2)) {
                    $uyari = ' Bu fotoğraf küçük (' . (int) $olcu[0] . ' × ' . (int) $olcu[1] . ' piksel), sitede bulanık veya kırpık görünebilir. Daha büyük bir fotoğraf yükleyebilirsiniz (en az ' . (int) $alan['g'] . ' × ' . (int) $alan['y'] . ' piksel).';
                }
                bildirim('Kaydedildi: ' . $alan['ad'] . ' fotoğrafı sitede yayında.' . $uyari);
            } catch (GorselHatasi $h) {
                bildirim($h->getMessage(), 'hata');
            }
            break;
        case 'geri':
            alan_gorseli_yaz($anahtar, $alan, '');
            gorsel_sil($eski !== '' ? $eski : null);
            bildirim('Hazır görsele dönüldü.');
            break;
        case 'yazi':
            if (isset($alan['yazi'])) {
                ayar_yaz('yazi_' . $anahtar, mb_substr(trim((string) ($_POST['yazi'] ?? '')), 0, 60));
                bildirim('Kaydedildi.');
            }
            break;
    }
    yonlendir('/yonetim/gorseller');
}

$baslik = 'Fotoğraflar';
foreach (panel_ayar()['menu'] as $m) {
    if ($m['kod'] === 'gorseller') {
        $baslik = $m['etiket'];
    }
}
panel_ust($baslik, 'gorseller');
?>
<h1><?= e($baslik) ?></h1>
<p class="aciklama">Sitedeki fotoğrafları buradan değiştirirsiniz. Değiştirmek istediğiniz fotoğrafı bulun, "Fotoğrafı değiştir"e dokunun. Seçtiğiniz fotoğraf hemen sitede görünür, kaydetmeniz gerekmez.</p>
<?php if (array_filter(panel_ayar()['menu'], static fn (array $m): bool => $m['kod'] === 'bannerlar') !== []): ?>
<?php $acilisVar = true; ?>
<?php endif; ?>
<nav class="foto-atla" aria-label="Fotoğraf grupları">
  <?php if (!empty($acilisVar)): ?><a href="/yonetim/bannerlar">Ana sayfanın en üstü</a><?php endif; ?>
  <?php $gn = 0; foreach ($gruplar as $grup => $liste): $gn++; ?><a href="#grup-<?= $gn ?>"><?= e($grup) ?></a><?php endforeach; ?>
</nav>
<?php $gn = 0; ?>
<?php foreach ($gruplar as $grup => $liste): ?>
<?php $gn++; ?><h2 id="grup-<?= $gn ?>" class="foto-grup"><?= e($grup) ?></h2>
<div class="foto-kartlar">
<?php foreach ($liste as $anahtar => $alan):
    $yuklu = isset($alan['sayfa']) ? alan_gorseli($anahtar, $alan) : site_foto_adi($anahtar); ?>
  <article class="foto-kart" id="alan-<?= e($anahtar) ?>">
    <div class="foto-kart-gorsel"><?= isset($alan['sayfa']) ? foto_sec($yuklu !== '' ? $yuklu : null, $alan['yedek'], $alan['ad'], ['kucuk' => true]) : site_foto($anahtar, $alan['yedek'], $alan['ad']) ?></div>
    <div class="foto-kart-metin">
      <strong><?= e($alan['ad']) ?></strong>
      <?php if ($yuklu === ''): ?><span class="etiket etiket-ornek">Hazır görsel</span><?php else: ?><span class="etiket etiket-tamam">Sizin fotoğrafınız</span><?php endif; ?>
      <small><?= e($alan['yer']) ?></small>
      <small class="olcu">Olduğu gibi yükleyin; en az <?= (int) $alan['g'] ?> × <?= (int) $alan['y'] ?> piksel net görünür, büyüğünü sistem küçültür.</small>
    </div>
    <form method="post" action="/yonetim/gorseller" enctype="multipart/form-data" data-yukleme data-otomatik data-capa="alan-<?= e($anahtar) ?>">
      <?= csrf_alan() ?>
      <input type="hidden" name="islem" value="yukle">
      <input type="hidden" name="alan" value="<?= e($anahtar) ?>">
      <label class="dugme dugme-birincil dugme-dosya">Fotoğrafı değiştir
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp,.heic,.heif" data-kucult aria-label="<?= e($alan['ad']) ?> fotoğrafını değiştir">
      </label>
    </form>
    <?php if (isset($alan['yazi'])): ?>
    <form method="post" action="/yonetim/gorseller" class="foto-yazi">
      <?= csrf_alan() ?>
      <input type="hidden" name="islem" value="yazi">
      <input type="hidden" name="alan" value="<?= e($anahtar) ?>">
      <label for="yazi-<?= e($anahtar) ?>">Fotoğrafın altındaki yazı</label>
      <div>
        <input id="yazi-<?= e($anahtar) ?>" name="yazi" maxlength="60" value="<?= e(site_foto_yazi($anahtar, $alan['yazi'])) ?>">
        <button class="dugme dugme-ikincil" type="submit">Kaydet</button>
      </div>
    </form>
    <?php endif; ?>
    <?php if ($yuklu !== ''): ?>
    <form method="post" action="/yonetim/gorseller" data-sil="<?= e($alan['ad']) ?> için hazır görsele dönülsün mü?" data-sil-dugme="Evet, dön">
      <?= csrf_alan() ?>
      <input type="hidden" name="islem" value="geri">
      <input type="hidden" name="alan" value="<?= e($anahtar) ?>">
      <button class="dugme dugme-sessiz" type="submit">Hazır görsele dön</button>
    </form>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
<?php endforeach;
panel_alt();
