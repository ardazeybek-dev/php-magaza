<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$slug = adres_metni('sayfa');
$kayit = null;
if ($slug !== '') {
    $s = vt()->prepare('SELECT * FROM sayfalar WHERE slug = ?');
    $s->execute([$slug]);
    $kayit = $s->fetch() ?: null;
    if ($kayit === null) {
        yonlendir('/yonetim/sayfalar');
    }
}

$hata = '';
if ($kayit !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $baslik = trim((string) ($_POST['baslik'] ?? ''));
    $icerik = trim((string) ($_POST['icerik'] ?? ''));
    $gorsel = $kayit['gorsel'];
    if ($baslik === '') {
        $hata = 'Başlık boş olamaz.';
    } else {
        try {
            $yeni = yuklenen_gorsel('gorsel', 'sayfa');
            if ($yeni !== null) {
                gorsel_sil($gorsel);
                $gorsel = $yeni;
            } elseif (!empty($_POST['gorsel_kaldir'])) {
                gorsel_sil($gorsel);
                $gorsel = null;
            }
            $ornek = !empty($_POST['ornek_kaldir']) ? 0 : (int) $kayit['ornek'];
            vt()->prepare('UPDATE sayfalar SET baslik = ?, icerik = ?, gorsel = ?, ornek = ? WHERE slug = ?')
                ->execute([$baslik, $icerik, $gorsel, $ornek, $slug]);
            bildirim('Kaydedildi.');
            yonlendir('/yonetim/sayfalar?sayfa=' . rawurlencode($slug));
        } catch (GorselHatasi $h) {
            $hata = $h->getMessage();
        }
    }
    $kayit['baslik'] = $baslik;
    $kayit['icerik'] = $icerik;
}

panel_ust(panel_etiket('sayfalar', 'Yazılar'), 'sayfalar');
if ($kayit === null):
    $sayfalar = vt()->query('SELECT slug, baslik, ornek, guncelleme FROM sayfalar ORDER BY baslik')->fetchAll();
    ?>
<h1><?= e(panel_etiket('sayfalar', 'Yazılar')) ?></h1>
<p class="aciklama">Değiştirmek istediğiniz yazıyı seçin.</p>
<ul class="liste">
<?php foreach ($sayfalar as $p): ?>
  <li class="satir">
    <div class="satir-metin">
      <strong><?= e($p['baslik']) ?></strong>
      <?php if ($p['ornek']): ?><span class="etiket etiket-ornek">Örnek</span><?php endif; ?>
      <?php if (isset(panel_ayar()['sayfa_yeri'][$p['slug']])): ?><small>Sitede: <?= e(panel_ayar()['sayfa_yeri'][$p['slug']][0]) ?></small><?php endif; ?>
    </div>
    <a class="dugme dugme-ikincil" href="/yonetim/sayfalar?sayfa=<?= e(rawurlencode($p['slug'])) ?>">Düzenle</a>
  </li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p><a class="geri" href="/yonetim/sayfalar">← <?= e(panel_etiket('sayfalar', 'Yazılar')) ?></a></p>
<h1><?= e($kayit['baslik']) ?></h1>
<?php if (isset(panel_ayar()['sayfa_yeri'][$kayit['slug']])): [$yerAd, $yerYol] = panel_ayar()['sayfa_yeri'][$kayit['slug']]; ?>
<p class="aciklama">Sitede: <?= e($yerAd) ?>. <a href="<?= e($yerYol) ?>" target="_blank" rel="noopener">Sitede gör</a></p>
<?php endif; ?>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form" data-yukleme>
  <?= csrf_alan() ?>
  <?= ornek_kutusu($kayit) ?>
  <div class="alan"><label for="baslik">Başlık</label><input id="baslik" name="baslik" required maxlength="160" value="<?= e($kayit['baslik']) ?>"></div>
  <div class="alan"><label for="icerik">Yazı</label><textarea id="icerik" name="icerik" rows="12"><?= e($kayit['icerik']) ?></textarea><p class="yardim">Paragrafları boş bir satırla ayırın.</p></div>
  <?= gorsel_alani('gorsel', 'Fotoğraf', $kayit['gorsel'], 'Yatay çekilmiş bir fotoğraf en iyi sonucu verir. Fotoğrafı olduğu gibi yükleyin, boyutunu sistem kendisi ayarlar.') ?>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" type="submit">Kaydet</button></div>
</form>
<?php endif;
panel_alt();
