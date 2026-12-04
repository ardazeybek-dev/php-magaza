<?php
declare(strict_types=1);

// Kampanya görselleri: ana sayfada ilk ekranın altında ve ürünler sayfasının üstünde slayt olarak döner.

require_once __DIR__ . '/iskelet.php';
panel_koru();
// Oturumu açık kalan panelde de video sütunları kurulsun (yayından sonra yeniden giriş beklenmesin).
sema_guncelle();

/**
 * Seçilen dosya: fotoğrafsa [görsel, null], MP4 ise [kapak resmi ya da null, video]. Dosya yoksa null.
 * Kapak, panel.js'in videonun ilk karesinden ürettiği resimdir.
 */
function kampanya_medya_yukle(string $alan, string $onayar): ?array
{
    if (empty($_FILES[$alan]) || (int) $_FILES[$alan]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!video_mu($_FILES[$alan])) {
        return [gorsel_yukle($_FILES[$alan], $onayar), null];
    }
    $video = video_yukle($_FILES[$alan]);
    try {
        $kapak = yuklenen_gorsel($alan . '_kapak', $onayar);
    } catch (GorselHatasi) {
        $kapak = null;
    }
    return [$kapak, $video];
}

const KAMPANYA_YERLERI = [
    'ana' => ['Ana sayfa', 'Ana sayfada, ilk ekranın hemen altında'],
    'urunler' => ['Ürünler sayfası', 'Ürünler sayfasında, ürün listesinin üstünde'],
];

$baslikYazi = panel_etiket('kampanyalar', 'Kampanya görselleri');
$gorunum = adres_metni('g');
$id = (int) ($_GET['id'] ?? 0);
$kayit = ['yer' => in_array(adres_metni('yer'), ['ana', 'urunler'], true) ? adres_metni('yer') : 'ana', 'baslik' => '', 'dugme' => '', 'baglanti' => '',
    'gorsel' => null, 'gorsel_mobil' => null, 'video' => null, 'video_mobil' => null, 'baslangic' => null, 'bitis' => null, 'aktif' => 1];
if ($id > 0) {
    $s = vt()->prepare('SELECT * FROM kampanyalar WHERE id = ?');
    $s->execute([$id]);
    $kayit = $s->fetch();
    if ($kayit === false) {
        yonlendir('/yonetim/kampanyalar');
    }
}
$formda = $id > 0 || $gorunum === 'yeni';
$hata = '';

// Bağlantı seçenekleri: ürünler ve kategoriler listeden seçilir, adres kopyalamak gerekmez.
$secenekler = ['' => 'Hiçbir yere gitmesin', '/urunler' => 'Bütün ürünler'];
$kategoriSec = [];
foreach (kategori_agaci() as $k) {
    $kategoriSec['/urunler?k=' . rawurlencode($k['slug'])] = $k['ad'];
    foreach ($k['altlar'] as $a) {
        $kategoriSec['/urunler?k=' . rawurlencode($a['slug'])] = $k['ad'] . ' / ' . $a['ad'];
    }
}
$urunSec = [];
foreach (vt()->query('SELECT ad, slug FROM urunler WHERE aktif = 1 ORDER BY ad')->fetchAll() as $u) {
    $urunSec['/urun/' . rawurlencode($u['slug'])] = $u['ad'];
}
$bilinen = $secenekler + $kategoriSec + $urunSec;

$tarih = static function (string $g): ?string {
    $g = trim($g);
    $t = DateTimeImmutable::createFromFormat('!Y-m-d', $g);
    return $t !== false && $t->format('Y-m-d') === $g ? $g : null;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? 'kaydet');
    if ($islem !== 'kaydet') {
        $hedef = (int) ($_POST['id'] ?? 0);
        $s = vt()->prepare('SELECT * FROM kampanyalar WHERE id = ?');
        $s->execute([$hedef]);
        $k = $s->fetch();
        if ($k !== false) {
            switch ($islem) {
                case 'gorunum':
                    vt()->prepare('UPDATE kampanyalar SET aktif = 1 - aktif WHERE id = ?')->execute([$hedef]);
                    bildirim($k['aktif'] ? 'Gizlendi, sitede görünmüyor.' : 'Sitede görünüyor.');
                    break;
                case 'yukari':
                case 'asagi':
                    sira_tasi('kampanyalar', $hedef, $islem, 'yer = ?', [$k['yer']]);
                    bildirim('Sıra değişti.');
                    break;
                case 'sil':
                    vt()->prepare('DELETE FROM kampanyalar WHERE id = ?')->execute([$hedef]);
                    foreach (['gorsel', 'gorsel_mobil', 'video', 'video_mobil'] as $s) {
                        gorsel_sil($k[$s] ?? null);
                    }
                    bildirim('Kampanya görseli silindi.');
                    break;
            }
        }
        yonlendir('/yonetim/kampanyalar');
    }

    $kayit['yer'] = in_array($_POST['yer'] ?? '', ['ana', 'urunler'], true) ? (string) $_POST['yer'] : 'ana';
    $kayit['baslik'] = mb_substr(trim((string) ($_POST['baslik'] ?? '')), 0, 160);
    $kayit['dugme'] = mb_substr(trim((string) ($_POST['dugme'] ?? '')), 0, 40);
    $kayit['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    $kayit['baslangic'] = $tarih((string) ($_POST['baslangic'] ?? ''));
    $kayit['bitis'] = $tarih((string) ($_POST['bitis'] ?? ''));
    $baska = trim((string) ($_POST['baglanti_baska'] ?? ''));
    $secilen = (string) ($_POST['baglanti'] ?? '');
    $baglanti = $baska !== '' ? guvenli_baglanti($baska) : (array_key_exists($secilen, $bilinen) ? $secilen : '');
    // Kendi sitesinin tam adresi yazıldıysa site içi yola çevrilir.
    if (is_string($baglanti) && str_starts_with($baglanti, site_adresi() . '/')) {
        $baglanti = substr($baglanti, strlen(site_adresi()));
    }

    if ($kayit['baslik'] === '') {
        $hata = 'Kampanyaya bir ad yazın (ör. "Kış indirimi").';
    } elseif ($baglanti === null) {
        $hata = 'Adres "https://" ile başlamalı. Sitenizdeki bir sayfa için yukarıdaki listeden seçmeniz yeterli.';
    } elseif ($kayit['baslangic'] !== null && $kayit['bitis'] !== null && $kayit['bitis'] < $kayit['baslangic']) {
        $hata = 'Bitiş tarihi başlangıçtan önce olamaz.';
    } else {
        $kayit['baglanti'] = $baglanti;
        // Yeni dosyalar önce üretilir; eskiler ancak kayıt yazıldıktan sonra silinir.
        $yeniDosyalar = [];
        $eskiDosyalar = [];
        try {
            $gorsel = $kayit['gorsel'];
            $video = $kayit['video'] ?? null;
            $mobil = $kayit['gorsel_mobil'];
            $videoM = $kayit['video_mobil'] ?? null;
            $yeni = kampanya_medya_yukle('gorsel', 'kampanya');
            if ($yeni !== null) {
                array_push($yeniDosyalar, ...$yeni);
                array_push($eskiDosyalar, $gorsel, $video);
                [$gorsel, $video] = $yeni;
            }
            if ($gorsel === null && $video === null) {
                throw new GorselHatasi('Lütfen kampanya görselini ya da videosunu seçin.');
            }
            $yeniM = kampanya_medya_yukle('gorsel_mobil', 'kampanya_mobil');
            if ($yeniM !== null) {
                array_push($yeniDosyalar, ...$yeniM);
                array_push($eskiDosyalar, $mobil, $videoM);
                [$mobil, $videoM] = $yeniM;
            } elseif (!empty($_POST['gorsel_mobil_kaldir'])) {
                array_push($eskiDosyalar, $mobil, $videoM);
                $mobil = null;
                $videoM = null;
            }
            if ($id > 0) {
                // Yeri değiştiyse yeni yerin sonuna geçer.
                $s = vt()->prepare('SELECT yer FROM kampanyalar WHERE id = ?');
                $s->execute([$id]);
                if ((string) $s->fetchColumn() !== $kayit['yer']) {
                    $s = vt()->prepare('UPDATE kampanyalar SET sira = (SELECT s FROM (SELECT COALESCE(MAX(sira), 0) + 1 AS s FROM kampanyalar WHERE yer = ?) t) WHERE id = ?');
                    $s->execute([$kayit['yer'], $id]);
                }
                vt()->prepare('UPDATE kampanyalar SET yer=?, baslik=?, dugme=?, baglanti=?, gorsel=?, gorsel_mobil=?, video=?, video_mobil=?, baslangic=?, bitis=?, aktif=? WHERE id=?')
                    ->execute([$kayit['yer'], $kayit['baslik'], $kayit['dugme'], $kayit['baglanti'], $gorsel, $mobil, $video, $videoM, $kayit['baslangic'], $kayit['bitis'], $kayit['aktif'], $id]);
            } else {
                $s = vt()->prepare('SELECT COALESCE(MAX(sira), 0) + 1 FROM kampanyalar WHERE yer = ?');
                $s->execute([$kayit['yer']]);
                vt()->prepare('INSERT INTO kampanyalar (yer, baslik, dugme, baglanti, gorsel, gorsel_mobil, video, video_mobil, baslangic, bitis, aktif, sira) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$kayit['yer'], $kayit['baslik'], $kayit['dugme'], $kayit['baglanti'], $gorsel, $mobil, $video, $videoM, $kayit['baslangic'], $kayit['bitis'], $kayit['aktif'], (int) $s->fetchColumn()]);
            }
        } catch (Throwable $h) {
            foreach ($yeniDosyalar as $d) {
                gorsel_sil($d);
            }
            if (!$h instanceof GorselHatasi) {
                throw $h;
            }
            $hata = $h->getMessage();
        }
        if ($hata === '') {
            foreach ($eskiDosyalar as $d) {
                gorsel_sil($d);
            }
            $yerAdi = KAMPANYA_YERLERI[$kayit['yer']][0];
            // Küçük görsel kabul edilir ama söylenir: geniş ekranda bulanık görünür.
            $uyari = '';
            foreach ([[$gorsel, 1600, 'Kampanya görseli', '1920 × 640'], [$mobil, 900, 'Telefon görseli', '1080 × 1080']] as [$dosya, $enAz, $neresi, $oneri]) {
                $o = $dosya !== null && is_file(yuklenen_klasor() . "/{$dosya}.jpg") ? getimagesize(yuklenen_klasor() . "/{$dosya}.jpg") : false;
                if ($o && $dosya === $gorsel && $o[1] > $o[0]) {
                    $uyari .= ' Kampanya görseli dikey (' . (int) $o[0] . ' × ' . (int) $o[1] . ' piksel); bilgisayarda yatay görünmesi için yatay bir görsel seçin. Dikey ya da kare olanı "Telefon için ayrı görsel" alanına koyun.';
                } elseif ($o && $o[0] < $enAz) {
                    $uyari .= ' ' . $neresi . ' küçük (' . (int) $o[0] . ' × ' . (int) $o[1] . ' piksel), sitede bulanık görünebilir; en az ' . $oneri . ' piksel yükleyin.';
                }
            }
            bildirim(($kayit['aktif'] ? 'Kaydedildi. Kampanya görseli ' . $yerAdi . ' bölümünde.' : 'Kaydedildi. "Sitede göster" işaretli olmadığı için şimdilik gizli.') . $uyari, $uyari !== '' ? 'uyari' : 'tamam');
            yonlendir('/yonetim/kampanyalar');
        }
    }
}

/** Listede durum etiketi: yayında, gizli, başlamadı, bitti */
function kampanya_durum(array $k): array
{
    $bugun = date('Y-m-d');
    if (!$k['aktif']) {
        return ['Gizli', 'etiket-pasif'];
    }
    if ($k['baslangic'] !== null && $k['baslangic'] > $bugun) {
        return [date('d.m.Y', strtotime($k['baslangic'])) . ' tarihinde başlayacak', 'etiket-ornek'];
    }
    if ($k['bitis'] !== null && $k['bitis'] < $bugun) {
        return ['Süresi bitti, sitede görünmüyor', 'etiket-pasif'];
    }
    return ['Sitede görünüyor' . ($k['bitis'] !== null ? ', ' . date('d.m.Y', strtotime($k['bitis'])) . ' akşamına kadar' : ''), 'etiket-tamam'];
}

panel_ust($baslikYazi, 'kampanyalar');
if ($formda):
    $secili = (string) $kayit['baglanti'];
    $baskaDeger = array_key_exists($secili, $bilinen) ? '' : $secili; ?>
<p><a class="geri" href="/yonetim/kampanyalar">← <?= e($baslikYazi) ?></a></p>
<h1><?= $id > 0 ? 'Kampanya görselini düzenle' : 'Yeni kampanya görseli' ?></h1>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form" data-yukleme>
  <?= csrf_alan() ?>
  <input type="hidden" name="islem" value="kaydet">
  <fieldset class="alan">
    <legend>Nerede görünsün?</legend>
    <?php foreach (KAMPANYA_YERLERI as $yk => [$yAd, $yAciklama]): ?>
    <label class="onay-satir"><input type="radio" name="yer" value="<?= e($yk) ?>"<?= $kayit['yer'] === $yk ? ' checked' : '' ?>> <span><strong><?= e($yAd) ?></strong>: <?= e($yAciklama) ?></span></label>
    <?php endforeach; ?>
  </fieldset>
  <div class="alan"><label for="baslik">Kampanyanın adı</label><input id="baslik" name="baslik" required maxlength="160" value="<?= e($kayit['baslik']) ?>" placeholder="Ör. Bal ürünlerinde %20 indirim"><p class="yardim">Sitede yazı olarak görünmez; görme engelli ziyaretçiler ve Google bu adı okur. Listede de bu adla görürsünüz.</p></div>
  <?= gorsel_alani('gorsel', 'Kampanya görseli ya da videosu', $kayit['gorsel'], 'Resim ya da Canva\'dan indirdiğiniz MP4 video seçin. Yatay olsun, en az 1920 × 640 piksel. Kırpılmaz, üstündeki yazılar olduğu gibi görünür. Video en fazla 15 MB olabilir, sitede sessiz oynar ve kendi kendine döner.', false, 2880, true, $kayit['video'] ?? null) ?>
  <?= gorsel_alani('gorsel_mobil', 'Telefon için ayrı görsel ya da video (isteğe bağlı)', $kayit['gorsel_mobil'], 'Yukarıdakinin yazıları telefonda küçük kalıyorsa buraya kare bir resim ya da video koyun, en az 1080 × 1080 piksel. Boş bırakırsanız telefonda da yukarıdaki görünür.', true, 2000, true, $kayit['video_mobil'] ?? null) ?>
  <div class="alan">
    <label for="baglanti">Tıklanınca nereye gitsin?</label>
    <select id="baglanti" name="baglanti">
      <?php foreach ($secenekler as $d => $ad): ?><option value="<?= e($d) ?>"<?= $baskaDeger === '' && $secili === $d ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      <?php if ($kategoriSec !== []): ?><optgroup label="Kategori">
        <?php foreach ($kategoriSec as $d => $ad): ?><option value="<?= e($d) ?>"<?= $secili === $d ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </optgroup><?php endif; ?>
      <?php if ($urunSec !== []): ?><optgroup label="Ürün">
        <?php foreach ($urunSec as $d => $ad): ?><option value="<?= e($d) ?>"<?= $secili === $d ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </optgroup><?php endif; ?>
    </select>
    <p class="yardim">İndirime giren ürünü ya da kategoriyi seçin; görsele tıklayan o sayfaya gider.</p>
  </div>
  <div class="alan"><label for="baglanti_baska">Ya da başka bir adres (isteğe bağlı)</label><input id="baglanti_baska" name="baglanti_baska" maxlength="255" inputmode="url" value="<?= e($baskaDeger) ?>" placeholder="https://"><p class="yardim">Yalnız listede olmayan bir yere gidecekse doldurun, ör. Instagram gönderisi. Doluysa yukarıdaki seçimin yerine bu kullanılır.</p></div>
  <div class="alan"><label for="dugme">Görselin üstündeki düğme yazısı (isteğe bağlı)</label><input id="dugme" name="dugme" maxlength="40" value="<?= e($kayit['dugme']) ?>" placeholder="Ör. İndirimi gör"><p class="yardim">Yazarsanız görselin köşesinde küçük bir düğme çıkar. Görselin üstünde zaten yazı varsa boş bırakın.</p></div>
  <div class="alan alan-ikili">
    <div><label for="baslangic">Başlangıç tarihi (isteğe bağlı)</label><input id="baslangic" name="baslangic" type="date" value="<?= e((string) $kayit['baslangic']) ?>"></div>
    <div><label for="bitis">Bitiş tarihi (isteğe bağlı)</label><input id="bitis" name="bitis" type="date" value="<?= e((string) $kayit['bitis']) ?>"></div>
  </div>
  <p class="yardim">Tarih verirseniz görsel o gün kendiliğinden çıkar, bitiş gününün sonunda kendiliğinden kalkar. Boş bırakırsanız siz gizleyene kadar görünür.</p>
  <label class="onay-satir"><input type="checkbox" name="aktif" value="1"<?= $kayit['aktif'] ? ' checked' : '' ?>> Sitede göster</label>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" type="submit">Kaydet</button></div>
</form>
<?php else:
    $liste = vt()->query('SELECT * FROM kampanyalar ORDER BY yer, sira, id')->fetchAll(); ?>
<h1><?= e($baslikYazi) ?></h1>
<p class="aciklama">Kampanya ve indirimleri görselle ya da kısa videoyla (MP4) duyurursunuz. Bir yere birden çok görsel eklerseniz slayt olarak sırayla döner. Hiç görsel yoksa o bölüm sitede hiç görünmez.</p>
<?php foreach (KAMPANYA_YERLERI as $yk => [$yAd, $yAciklama]): $grup = array_values(array_filter($liste, static fn (array $k): bool => $k['yer'] === $yk)); ?>
<h2 class="foto-grup"><?= e($yAd) ?></h2>
<p class="aciklama"><?= e($yAciklama) ?>. <a href="<?= $yk === 'ana' ? '/' : '/urunler' ?>" target="_blank" rel="noopener">Sitede gör</a></p>
<p><a class="dugme dugme-birincil dugme-tam" href="/yonetim/kampanyalar?g=yeni&amp;yer=<?= e($yk) ?>">+ <?= e($yAd) ?> için görsel ekle</a></p>
<?php if ($grup === []): ?>
  <p class="bos">Henüz görsel yok, bu bölüm sitede görünmüyor.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($grup as $k): [$durum, $durumSinif] = kampanya_durum($k); ?>
  <li class="banner-satir">
    <div class="banner-gorsel"><?php if (!empty($k['video'])): ?><video src="/yuklenen/<?= e($k['video']) ?>.mp4"<?= $k['gorsel'] ? ' poster="/yuklenen/' . e($k['gorsel']) . '.jpg"' : '' ?> muted loop playsinline autoplay preload="metadata"></video><?php else: ?><?= gorsel_html($k['gorsel'], '', ['kucuk' => is_file(yuklenen_klasor() . "/{$k['gorsel']}-k.jpg")]) ?><?php endif; ?></div>
    <div class="satir-metin">
      <strong><?= e($k['baslik']) ?></strong>
      <span class="etiket <?= e($durumSinif) ?>"><?= e($durum) ?></span>
      <?php if ($k['baglanti'] !== ''): ?><small>Tıklanınca: <?= e($bilinen[$k['baglanti']] ?? $k['baglanti']) ?></small><?php endif; ?>
    </div>
    <div class="satir-dugmeler">
      <a class="dugme dugme-ikincil" href="/yonetim/kampanyalar?id=<?= (int) $k['id'] ?>">Düzenle</a>
      <form method="post"><?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
        <?php if (count($grup) > 1): ?>
        <button class="dugme dugme-ikincil dugme-kare" name="islem" value="yukari" type="submit" aria-label="<?= e($k['baslik']) ?> öne al">↑</button>
        <button class="dugme dugme-ikincil dugme-kare" name="islem" value="asagi" type="submit" aria-label="<?= e($k['baslik']) ?> arkaya al">↓</button>
        <?php endif; ?>
        <button class="dugme dugme-ikincil" name="islem" value="gorunum" type="submit"><?= $k['aktif'] ? 'Gizle' : 'Göster' ?></button>
      </form>
      <form method="post" data-sil="&quot;<?= e($k['baslik']) ?>&quot; silinsin mi?"><?= csrf_alan() ?>
        <input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><input type="hidden" name="islem" value="sil">
        <button class="dugme dugme-sessiz" type="submit">Sil</button>
      </form>
    </div>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php endforeach;
endif;
panel_alt();
