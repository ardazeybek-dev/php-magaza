<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$idMetin = adres_metni('id');
$id = (int) $idMetin;
if ($idMetin === 'ilk') {
    $id = (int) vt()->query('SELECT id FROM urunler ORDER BY sira, id LIMIT 1')->fetchColumn();
}
$yeni = $idMetin === 'yeni';
$kategoriler = vt()->query('SELECT k.id, k.ad, u.ad AS ust FROM kategoriler k LEFT JOIN kategoriler u ON u.id = k.ust_id ORDER BY COALESCE(u.sira, k.sira), k.ust_id IS NOT NULL, k.sira, k.id')->fetchAll();
$kayit = null;
if ($id > 0) {
    $s = vt()->prepare('SELECT * FROM urunler WHERE id = ?');
    $s->execute([$id]);
    $kayit = $s->fetch() ?: null;
    if ($kayit === null) {
        yonlendir('/yonetim/urunler');
    }
} elseif ($yeni) {
    $kayit = ['id' => 0, 'kategori_id' => null, 'satis' => 'perakende', 'ad' => '', 'grup' => '', 'kod' => '', 'barkod' => '', 'kisa' => '', 'aciklama' => '',
        'gramaj' => '', 'ambalaj' => '', 'fiyat' => null, 'eski_fiyat' => null, 'desi' => '1', 'stok' => null, 'one_cikan' => 0, 'aktif' => 1, 'xml_kaynak' => 0];
}

$hata = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? 'kaydet');
    $hedef = (int) ($_POST['id'] ?? 0);
    if ($islem === 'fiyat') {
        // Listeden hızlı fiyat değişikliği (panel.js, JSON)
        $fiyat = fiyat_oku((string) ($_POST['fiyat'] ?? ''));
        $s = vt()->prepare('SELECT ad, satis FROM urunler WHERE id = ?');
        $s->execute([$hedef]);
        $u = $s->fetch();
        if (!$u || $fiyat === null || $fiyat <= 0) {
            json_yanit(['ok' => false, 'mesaj' => 'Fiyatı 375 ya da 12,50 gibi yazın.'], 422);
        }
        vt()->prepare('UPDATE urunler SET fiyat = ? WHERE id = ?')->execute([$fiyat, $hedef]);
        json_yanit(['ok' => true, 'deger' => fiyat_girdi($fiyat), 'ad' => $u['ad'], 'fiyat' => fiyat_yaz($fiyat)]);
    }
    if ($islem === 'yukari' || $islem === 'asagi') {
        sira_tasi('urunler', $hedef, $islem);
        bildirim('Sıra değişti.');
        yonlendir('/yonetim/urunler');
    }
    if ($islem === 'gorunum') {
        vt()->prepare('UPDATE urunler SET aktif = 1 - aktif WHERE id = ?')->execute([$hedef]);
        bildirim('Kaydedildi.');
        yonlendir('/yonetim/urunler');
    }
    if ($islem === 'sil' && $kayit !== null && !$yeni) {
        foreach (urun_gorselleri($id) as $g) {
            gorsel_sil($g);
        }
        vt()->prepare('DELETE FROM urunler WHERE id = ?')->execute([$id]);
        bildirim('Ürün silindi.');
        yonlendir('/yonetim/urunler');
    }
    if (in_array($islem, ['gorsel_sil', 'gorsel_one'], true) && $kayit !== null && !$yeni) {
        $g = (string) ($_POST['gorsel'] ?? '');
        if ($islem === 'gorsel_sil') {
            $s = vt()->prepare('DELETE FROM urun_gorselleri WHERE urun_id = ? AND gorsel = ?');
            $s->execute([$id, $g]);
            if ($s->rowCount() > 0) {
                gorsel_sil($g);
            }
        } else {
            vt()->prepare('UPDATE urun_gorselleri SET sira = sira + 1 WHERE urun_id = ?')->execute([$id]);
            vt()->prepare('UPDATE urun_gorselleri SET sira = 0 WHERE urun_id = ? AND gorsel = ?')->execute([$id, $g]);
        }
        bildirim('Kaydedildi.');
        yonlendir('/yonetim/urunler?id=' . $id . '#gorseller');
    }
    if ($islem === 'kopyala' && $kayit !== null && !$yeni) {
        // Bütün bilgiler ve fotoğraflar kopyalanır; kopya gizli açılır, stok kodu ve barkod boş gelir (her üründe ayrı olmalı).
        // Fotoğraf dosyaları da çoğaltılır: birinden silinen fotoğraf ötekini bozmasın.
        $ad = mb_substr($kayit['ad'], 0, 190) . ' (kopya)';
        $sira = (int) vt()->query('SELECT COALESCE(MAX(sira), 0) + 1 FROM urunler')->fetchColumn();
        vt()->prepare('INSERT INTO urunler (kategori_id, satis, ad, grup, kod, barkod, kisa, aciklama, gramaj, ambalaj, fiyat, eski_fiyat, desi, stok, one_cikan, aktif, slug, sira)
            VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)')->execute([
            $kayit['kategori_id'], $kayit['satis'], $ad, $kayit['grup'], '', $kayit['kisa'], $kayit['aciklama'], $kayit['gramaj'], $kayit['ambalaj'],
            $kayit['fiyat'], $kayit['eski_fiyat'], $kayit['desi'], $kayit['stok'], slug_benzersiz('urunler', $ad), $sira,
        ]);
        $kopyaId = (int) vt()->lastInsertId();
        $klasor = yuklenen_klasor();
        $ekle = vt()->prepare('INSERT INTO urun_gorselleri (urun_id, gorsel, sira) VALUES (?, ?, ?)');
        foreach (urun_gorselleri($id) as $n => $g) {
            if (!preg_match('/^[a-f0-9]{24}$/', $g) || !is_file("{$klasor}/{$g}.jpg")) {
                continue;
            }
            $yeniAd = bin2hex(random_bytes(12));
            foreach (['.jpg', '.webp', '-k.jpg', '-k.webp'] as $son) {
                if (is_file("{$klasor}/{$g}{$son}")) {
                    copy("{$klasor}/{$g}{$son}", "{$klasor}/{$yeniAd}{$son}");
                }
            }
            $ekle->execute([$kopyaId, $yeniAd, $n]);
        }
        bildirim('Kopya oluşturuldu. Sitede gizli: değişen yerleri düzeltin, "Sitede göster"i işaretleyip kaydedin.');
        yonlendir('/yonetim/urunler?id=' . $kopyaId);
    }
    if ($islem === 'gorsel_degistir' && $kayit !== null && !$yeni) {
        // Fotoğrafın yeri (kapak, 2. fotoğraf...) korunur, yalnız resmi değişir.
        $g = (string) ($_POST['gorsel'] ?? '');
        if (in_array($g, urun_gorselleri($id), true)) {
            try {
                $yeniGorsel = yuklenen_gorsel('yeni_gorsel', 'urun');
                if ($yeniGorsel !== null) {
                    vt()->prepare('UPDATE urun_gorselleri SET gorsel = ? WHERE urun_id = ? AND gorsel = ?')->execute([$yeniGorsel, $id, $g]);
                    gorsel_sil($g);
                    bildirim('Fotoğraf değiştirildi.');
                }
            } catch (GorselHatasi $h) {
                bildirim($h->getMessage(), 'hata');
            }
        }
        yonlendir('/yonetim/urunler?id=' . $id . '#gorseller');
    }
    if ($islem === 'kaydet' && $kayit !== null) {
        $v = [];
        foreach (['ad', 'grup', 'kod', 'barkod', 'kisa', 'aciklama', 'gramaj', 'ambalaj'] as $a) {
            $v[$a] = trim((string) ($_POST[$a] ?? ''));
        }
        $v['satis'] = horeca_acik() && ($_POST['satis'] ?? '') === 'horeca' ? 'horeca' : 'perakende';
        $kat = (int) ($_POST['kategori_id'] ?? 0);
        $v['kategori_id'] = in_array($kat, array_map('intval', array_column($kategoriler, 'id')), true) ? $kat : null;
        $fiyatMetin = trim((string) ($_POST['fiyat'] ?? ''));
        $eskiMetin = trim((string) ($_POST['eski_fiyat'] ?? ''));
        $stokMetin = trim((string) ($_POST['stok'] ?? ''));
        $v['fiyat'] = $fiyatMetin === '' ? null : fiyat_oku($fiyatMetin);
        $v['eski_fiyat'] = $eskiMetin === '' ? null : fiyat_oku($eskiMetin);
        $desi = str_replace(',', '.', trim((string) ($_POST['desi'] ?? '1')));
        $v['one_cikan'] = empty($_POST['one_cikan']) ? 0 : 1;
        $v['aktif'] = empty($_POST['aktif']) ? 0 : 1;
        if ($v['ad'] === '' || mb_strlen($v['ad']) > 200) {
            $hata = 'Ürün adını yazın.';
        } elseif ($v['satis'] === 'perakende' && ($fiyatMetin === '' || $v['fiyat'] === null || $v['fiyat'] <= 0)) {
            $hata = 'Satış fiyatını 375 ya da 12,50 gibi yazın.';
        } elseif ($eskiMetin !== '' && $v['eski_fiyat'] === null) {
            $hata = 'Eski fiyatı 450 gibi yazın ya da boş bırakın.';
        } elseif (!is_numeric($desi) || (float) $desi <= 0 || (float) $desi > 9999) {
            $hata = 'Desiyi 1 ya da 2,5 gibi yazın.';
        } elseif ($stokMetin !== '' && !preg_match('/^\d{1,7}$/', $stokMetin)) {
            $hata = 'Stoğu tam sayı yazın ya da sınırsız için boş bırakın.';
        } elseif (mb_strlen($v['kisa']) > 2000 || mb_strlen($v['grup']) > 120 || mb_strlen($v['gramaj']) > 60 || mb_strlen($v['ambalaj']) > 120 || mb_strlen($v['kod']) > 60 || mb_strlen($v['barkod']) > 40) {
            $hata = 'Bazı alanlar çok uzun, lütfen kısaltın.';
        }
        if ($v['satis'] === 'horeca') {
            $v['fiyat'] = null;
            $v['eski_fiyat'] = null;
        }
        if ($hata === '' && $v['kod'] !== '') {
            $s = vt()->prepare('SELECT 1 FROM urunler WHERE kod = ? AND id <> ?');
            $s->execute([$v['kod'], (int) $kayit['id']]);
            if ($s->fetchColumn()) {
                $hata = 'Bu stok kodu başka bir üründe kullanılıyor.';
            }
        }
        if ($hata === '') {
            try {
                $gorsel = yuklenen_gorsel('gorsel', 'urun');
                $deger = [$v['kategori_id'], $v['satis'], $v['ad'], $v['grup'], $v['kod'] !== '' ? $v['kod'] : null, $v['barkod'], $v['kisa'], $v['aciklama'],
                    $v['gramaj'], $v['ambalaj'], $v['fiyat'], $v['eski_fiyat'], round((float) $desi, 2), $stokMetin === '' ? null : (int) $stokMetin, $v['one_cikan'], $v['aktif']];
                if ($yeni) {
                    $sira = (int) vt()->query('SELECT COALESCE(MAX(sira), 0) + 1 FROM urunler')->fetchColumn();
                    vt()->prepare('INSERT INTO urunler (kategori_id, satis, ad, grup, kod, barkod, kisa, aciklama, gramaj, ambalaj, fiyat, eski_fiyat, desi, stok, one_cikan, aktif, slug, sira)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute(array_merge($deger, [slug_benzersiz('urunler', $v['ad']), $sira]));
                    $id = (int) vt()->lastInsertId();
                } else {
                    // Adres sabit kalır: ad değişince eski bağlantılar ve Google kaydı kırılmasın.
                    vt()->prepare('UPDATE urunler SET kategori_id=?, satis=?, ad=?, grup=?, kod=?, barkod=?, kisa=?, aciklama=?, gramaj=?, ambalaj=?, fiyat=?, eski_fiyat=?, desi=?, stok=?, one_cikan=?, aktif=? WHERE id=?')
                        ->execute(array_merge($deger, [$id]));
                    // Kopyadan açılan ürün: ad değişince adres de yeni addan kurulur, "-kopya" adreste kalmaz.
                    $eskiSlug = (string) vt()->query('SELECT slug FROM urunler WHERE id = ' . $id)->fetchColumn();
                    if (preg_match('/-kopya(-\d+)?$/', $eskiSlug) && !str_ends_with($v['ad'], '(kopya)')) {
                        vt()->prepare('UPDATE urunler SET slug = ? WHERE id = ?')->execute([slug_benzersiz('urunler', $v['ad'], $id), $id]);
                    }
                }
                if ($gorsel !== null) {
                    $sira = (int) vt()->query('SELECT COALESCE(MAX(sira), 0) + 1 FROM urun_gorselleri WHERE urun_id = ' . $id)->fetchColumn();
                    vt()->prepare('INSERT INTO urun_gorselleri (urun_id, gorsel, sira) VALUES (?, ?, ?)')->execute([$id, $gorsel, $sira]);
                }
                bildirim('Kaydedildi.');
                yonlendir('/yonetim/urunler?id=' . $id);
            } catch (GorselHatasi $h) {
                $hata = $h->getMessage();
            }
        }
        $kayit = array_merge($kayit, $v, ['desi' => $desi, 'stok' => $stokMetin === '' ? null : $stokMetin, 'fiyat' => $fiyatMetin, 'eski_fiyat' => $eskiMetin]);
    }
}

panel_ust(panel_etiket('urunler', 'Ürünler'), 'urunler');
if ($kayit !== null):
    $gorseller = $yeni ? [] : urun_gorselleri($id);
    $fiyatDeger = is_string($kayit['fiyat']) && !is_numeric($kayit['fiyat']) ? $kayit['fiyat'] : fiyat_girdi($kayit['fiyat']);
    $eskiDeger = is_string($kayit['eski_fiyat']) && !is_numeric($kayit['eski_fiyat']) ? $kayit['eski_fiyat'] : fiyat_girdi($kayit['eski_fiyat']);
    ?>
<p><a class="geri" href="/yonetim/urunler">← <?= e(panel_etiket('urunler', 'Ürünler')) ?></a></p>
<h1><?= $yeni ? 'Yeni ürün' : e($kayit['ad']) ?></h1>
<?php if (!$yeni): ?><div class="urun-ust-dugmeler"><p class="aciklama"><a href="/urun/<?= e(vt()->query('SELECT slug FROM urunler WHERE id = ' . $id)->fetchColumn()) ?>" target="_blank" rel="noopener">Sitede gör</a></p>
<form method="post"><?= csrf_alan() ?><button class="dugme dugme-ikincil" name="islem" value="kopyala" type="submit">Kopyala</button></form>
<p class="yardim">Benzer bir ürün eklerken: Kopyala'ya basın, açılan kopyada yalnız değişen yerleri düzeltin.</p></div><?php endif; ?>
<?php if (!empty($kayit['xml_kaynak'])): ?><p class="ornek-uyari">Bu ürün XML ile geliyor. Ad, fiyat, stok ve açıklama her güncellemede kaynaktan yeniden yazılır; kalıcı değişikliği kaynak sitede yapın.</p><?php endif; ?>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form" data-yukleme>
  <?= csrf_alan() ?>
  <input type="hidden" name="islem" value="kaydet">
  <div class="alan"><label for="ad">Ürün adı</label><input id="ad" name="ad" required maxlength="200" value="<?= e($kayit['ad']) ?>"></div>
  <?php if (horeca_acik()): ?>
  <div class="alan"><label for="satis">Satış türü</label>
    <select id="satis" name="satis"><option value="perakende"<?= $kayit['satis'] === 'perakende' ? ' selected' : '' ?>>Perakende (sepet ve kartla ödeme)</option><option value="horeca"<?= $kayit['satis'] === 'horeca' ? ' selected' : '' ?>>HORECA (fiyatsız, onaylı işletmelere)</option></select>
  </div>
  <?php endif; ?>
  <div class="alan"><label for="kategori_id">Kategori</label>
    <select id="kategori_id" name="kategori_id"><option value="">Kategorisiz</option><?php foreach ($kategoriler as $k): ?><option value="<?= (int) $k['id'] ?>"<?= (int) $kayit['kategori_id'] === (int) $k['id'] ? ' selected' : '' ?>><?= e(($k['ust'] ? $k['ust'] . ' › ' : '') . $k['ad']) ?></option><?php endforeach; ?></select>
  </div>
  <div class="alan"><label for="fiyat">Satış fiyatı (TL, KDV dahil)</label><input id="fiyat" name="fiyat" inputmode="decimal" maxlength="12" value="<?= e($fiyatDeger) ?>"><p class="yardim">HORECA ürünlerinde boş bırakın.</p></div>
  <div class="alan"><label for="eski_fiyat">İndirimden önceki fiyat</label><input id="eski_fiyat" name="eski_fiyat" inputmode="decimal" maxlength="12" value="<?= e($eskiDeger) ?>"><p class="yardim">İsteğe bağlı. Yazarsanız sitede üstü çizili görünür.</p></div>
  <div class="alan"><label for="stok">Stok adedi</label><input id="stok" name="stok" inputmode="numeric" maxlength="7" value="<?= e((string) ($kayit['stok'] ?? '')) ?>"><p class="yardim">Boş bırakırsanız stok takibi yapılmaz. 0 yazarsanız "Tükendi" görünür.</p></div>
  <div class="alan"><label for="gramaj">Gramaj</label><input id="gramaj" name="gramaj" maxlength="60" value="<?= e($kayit['gramaj']) ?>" placeholder="360 gr"></div>
  <div class="alan"><label for="ambalaj">Ambalaj</label><input id="ambalaj" name="ambalaj" maxlength="120" value="<?= e($kayit['ambalaj']) ?>" placeholder="Cam kavanoz"></div>
  <div class="alan"><label for="grup">Ürün ailesi</label><input id="grup" name="grup" maxlength="120" value="<?= e($kayit['grup']) ?>" placeholder="Süt Reçeli"><p class="yardim">Aynı ürünün farklı gramajlarına aynı adı yazın; ürün sayfasında gramaj seçeneği olarak yan yana çıkar.</p></div>
  <div class="alan"><label for="desi">Desi</label><input id="desi" name="desi" inputmode="decimal" maxlength="8" value="<?= e(rtrim(rtrim(str_replace('.', ',', (string) $kayit['desi']), '0'), ',')) ?>"><p class="yardim">Kargo ücretini hesaplamak için. Bilmiyorsanız 1 bırakın.</p></div>
  <div class="alan"><label for="kisa">Kısa tanıtım</label><textarea id="kisa" name="kisa" rows="3" maxlength="2000"><?= e($kayit['kisa']) ?></textarea><p class="yardim">Ürün sayfasında fiyatın altında görünür.</p></div>
  <div class="alan"><label for="aciklama">Açıklama</label><textarea id="aciklama" name="aciklama" rows="10"><?= e($kayit['aciklama']) ?></textarea><p class="yardim">Paragrafları boş bir satırla ayırın.</p></div>
  <div class="alan"><label for="kod">Stok kodu</label><input id="kod" name="kod" maxlength="60" value="<?= e((string) $kayit['kod']) ?>"></div>
  <div class="alan"><label for="barkod">Barkod</label><input id="barkod" name="barkod" inputmode="numeric" maxlength="40" value="<?= e($kayit['barkod']) ?>"></div>
  <?= gorsel_alani('gorsel', $gorseller === [] ? 'Fotoğraf' : 'Fotoğraf ekle', null, 'Kare ya da dik çekilmiş, düz zeminli bir fotoğraf en iyi sonucu verir. Her kayıtta bir fotoğraf eklenir.') ?>
  <label class="onay-satir"><input type="checkbox" name="one_cikan" value="1"<?= $kayit['one_cikan'] ? ' checked' : '' ?>> Ana sayfada öne çıkar</label>
  <label class="onay-satir"><input type="checkbox" name="aktif" value="1"<?= $kayit['aktif'] ? ' checked' : '' ?>> Sitede göster</label>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" type="submit">Kaydet</button></div>
</form>
<?php if ($gorseller !== []): ?>
<section id="gorseller" aria-labelledby="gorsel-baslik">
  <h2 id="gorsel-baslik">Fotoğraflar</h2>
  <p class="aciklama">İlk fotoğraf listede ve ürün sayfasında kapak olur. Bir fotoğrafı yenisiyle değiştirmek için yanındaki "Değiştir" düğmesine basın; sırası aynı kalır.</p>
  <ul class="liste">
  <?php foreach ($gorseller as $n => $g): ?>
    <li class="satir">
      <div class="satir-gorsel"><?= gorsel_html($g, '', ['kucuk' => true]) ?></div>
      <div class="satir-metin"><strong><?= $n === 0 ? 'Kapak' : ($n + 1) . '. fotoğraf' ?></strong></div>
      <div class="satir-dugmeler">
        <form method="post" enctype="multipart/form-data" data-yukleme data-otomatik data-capa="gorseller"><?= csrf_alan() ?><input type="hidden" name="islem" value="gorsel_degistir"><input type="hidden" name="gorsel" value="<?= e($g) ?>"><label class="dugme dugme-birincil dugme-dosya dugme-dosya-kisa">Değiştir<input type="file" name="yeni_gorsel" accept="image/jpeg,image/png,image/webp,.heic,.heif" data-kucult aria-label="<?= $n === 0 ? 'Kapak' : ($n + 1) . '.' ?> fotoğrafı değiştir"></label></form>
        <?php if ($n > 0): ?><form method="post"><?= csrf_alan() ?><input type="hidden" name="gorsel" value="<?= e($g) ?>"><button class="dugme dugme-ikincil" name="islem" value="gorsel_one" type="submit">Kapak yap</button></form><?php endif; ?>
        <form method="post" data-sil="Bu fotoğraf silinsin mi?"><?= csrf_alan() ?><input type="hidden" name="gorsel" value="<?= e($g) ?>"><button class="dugme dugme-tehlike" name="islem" value="gorsel_sil" type="submit">Sil</button></form>
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<?php if (!$yeni): ?>
<form method="post" class="sil-form" data-sil="<?= e($kayit['ad']) ?> silinsin mi? Geçmiş siparişlerdeki kaydı durur, ürün siteden kalkar." data-sil-dugme="Evet, ürünü sil">
  <?= csrf_alan() ?><button class="dugme dugme-tehlike" name="islem" value="sil" type="submit">Ürünü sil</button>
</form>
<?php endif; ?>
<?php else:
    $liste = vt()->query('SELECT u.*, k.ad AS kategori FROM urunler u LEFT JOIN kategoriler k ON k.id = u.kategori_id ORDER BY u.satis, u.sira, u.id')->fetchAll();
    $kapak = kapak_gorselleri(array_column($liste, 'id'));
    ?>
<div class="karsilama"><h1><?= e(panel_etiket('urunler', 'Ürünler')) ?></h1><a class="dugme dugme-birincil" href="/yonetim/urunler?id=yeni">Yeni ürün</a></div>
<div class="arac-cubugu">
  <label class="gizli" for="urun-ara">Ürün ara</label><input id="urun-ara" type="search" placeholder="Ürün ara">
  <?php if ($kategoriler !== []): ?><label class="gizli" for="urun-kategori">Kategori</label><select id="urun-kategori"><option value="">Tüm kategoriler</option><?php foreach ($kategoriler as $k): ?><option value="<?= (int) $k['id'] ?>"><?= e($k['ad']) ?></option><?php endforeach; ?></select><?php endif; ?>
</div>
<p class="aciklama">Fiyatı listeden değiştirip Kaydet'e dokunabilirsiniz. Diğer bilgiler için Düzenle.</p>
<p id="urun-bos" class="bos" hidden>Aramanıza uyan ürün yok.</p>
<ul class="liste">
<?php $oncekiSatis = ''; foreach ($liste as $u): ?>
  <?php if (horeca_acik() && $u['satis'] !== $oncekiSatis): $oncekiSatis = $u['satis']; ?><li class="grup-baslik" data-grup><?= $u['satis'] === 'horeca' ? 'HORECA (fiyatsız)' : 'Perakende' ?></li><?php endif; ?>
  <li class="satir" data-urun data-ad="<?= e(mb_strtolower($u['ad'] . ' ' . $u['kod'])) ?>" data-kategori="<?= (int) $u['kategori_id'] ?>">
    <div class="satir-gorsel"><?= isset($kapak[(int) $u['id']]) ? gorsel_html($kapak[(int) $u['id']], '', ['kucuk' => true]) : '' ?></div>
    <div class="satir-metin">
      <strong><?= e($u['ad']) ?></strong>
      <?php if (!$u['aktif']): ?><span class="etiket etiket-pasif">Gizli</span><?php endif; ?>
      <?php if ($u['stok'] !== null && (int) $u['stok'] <= 0): ?><span class="etiket etiket-ornek">Tükendi</span><?php endif; ?>
      <?php if (!isset($kapak[(int) $u['id']])): ?><span class="etiket etiket-ornek">Fotoğraf bekleniyor</span><?php endif; ?>
      <small><?= e(trim(($u['kategori'] ?? '') . ($u['stok'] !== null ? ' · stok ' . $u['stok'] : ''), ' ·')) ?></small>
    </div>
    <div class="satir-dugmeler">
      <?php if ($u['satis'] === 'perakende'): ?>
      <form method="post" class="fiyat-form" action="/yonetim/urunler"><?= csrf_alan() ?><input type="hidden" name="islem" value="fiyat"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <label class="gizli" for="f<?= (int) $u['id'] ?>"><?= e($u['ad']) ?> fiyatı</label><input id="f<?= (int) $u['id'] ?>" name="fiyat" inputmode="decimal" value="<?= e(fiyat_girdi($u['fiyat'])) ?>" size="7"><button class="dugme dugme-ikincil" type="submit">Kaydet</button>
      </form>
      <?php endif; ?>
      <a class="dugme dugme-ikincil" href="/yonetim/urunler?id=<?= (int) $u['id'] ?>">Düzenle</a>
      <form method="post"><?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <button class="dugme dugme-ikincil dugme-kare" name="islem" value="yukari" type="submit" aria-label="<?= e($u['ad']) ?> yukarı taşı">↑</button>
        <button class="dugme dugme-ikincil dugme-kare" name="islem" value="asagi" type="submit" aria-label="<?= e($u['ad']) ?> aşağı taşı">↓</button>
        <button class="dugme dugme-ikincil" name="islem" value="gorunum" type="submit"><?= $u['aktif'] ? 'Gizle' : 'Göster' ?></button>
      </form>
    </div>
  </li>
<?php endforeach; ?>
</ul>
<?php endif;
panel_alt();
