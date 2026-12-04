<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$hata = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $ad = trim((string) ($_POST['ad'] ?? ''));
    $ust = (int) ($_POST['ust_id'] ?? 0);
    // Yalnız tek kademe alt kategori: üst seçilen, kendisi bir üst kategori olmalı.
    $ustGecerli = $ust > 0 && (bool) vt()->query('SELECT 1 FROM kategoriler WHERE ust_id IS NULL AND id = ' . $ust)->fetchColumn();
    if ($islem === 'ekle' || $islem === 'kaydet') {
        if ($ad === '' || mb_strlen($ad) > 120) {
            $hata = 'Kategori adını yazın.';
        } elseif ($islem === 'ekle') {
            $sira = (int) vt()->query('SELECT COALESCE(MAX(sira), 0) + 1 FROM kategoriler')->fetchColumn();
            vt()->prepare('INSERT INTO kategoriler (ust_id, ad, slug, sira) VALUES (?, ?, ?, ?)')->execute([$ustGecerli ? $ust : null, $ad, slug_benzersiz('kategoriler', $ad), $sira]);
            bildirim('Kategori eklendi.');
            yonlendir('/yonetim/kategoriler');
        } else {
            $altVar = (bool) vt()->query('SELECT 1 FROM kategoriler WHERE ust_id = ' . $id . ' LIMIT 1')->fetchColumn();
            $yeniUst = ($ustGecerli && $ust !== $id && !$altVar) ? $ust : null;
            vt()->prepare('UPDATE kategoriler SET ad = ?, ust_id = ? WHERE id = ?')->execute([$ad, $yeniUst, $id]);
            bildirim('Kaydedildi.');
            yonlendir('/yonetim/kategoriler');
        }
    }
    if ($islem === 'yukari' || $islem === 'asagi') {
        sira_tasi('kategoriler', $id, $islem);
        yonlendir('/yonetim/kategoriler');
    }
    if ($islem === 'gorunum') {
        vt()->prepare('UPDATE kategoriler SET aktif = 1 - aktif WHERE id = ?')->execute([$id]);
        bildirim('Kaydedildi.');
        yonlendir('/yonetim/kategoriler');
    }
    if ($islem === 'sil') {
        if (vt()->query('SELECT 1 FROM kategoriler WHERE ust_id = ' . $id . ' LIMIT 1')->fetchColumn()) {
            bildirim('Önce bu kategorinin alt kategorilerini silin ya da taşıyın.', 'hata');
        } else {
            vt()->prepare('DELETE FROM kategoriler WHERE id = ?')->execute([$id]);
            bildirim('Kategori silindi. İçindeki ürünler kategorisiz kaldı.');
        }
        yonlendir('/yonetim/kategoriler');
    }
}

$liste = vt()->query('SELECT k.*, (SELECT COUNT(*) FROM urunler u WHERE u.kategori_id = k.id) AS adet FROM kategoriler k ORDER BY k.sira, k.id')->fetchAll();
$ustler = array_values(array_filter($liste, static fn ($k) => $k['ust_id'] === null));
$sirali = [];
foreach ($ustler as $u) {
    $sirali[] = $u;
    foreach ($liste as $k) {
        if ((int) $k['ust_id'] === (int) $u['id']) {
            $sirali[] = $k;
        }
    }
}
$ustSecimi = static function (?int $secili, int $haric = 0) use ($ustler): string {
    $h = '<option value="">Ana kategori</option>';
    foreach ($ustler as $u) {
        if ((int) $u['id'] !== $haric) {
            $h .= '<option value="' . (int) $u['id'] . '"' . ($secili === (int) $u['id'] ? ' selected' : '') . '>' . e($u['ad']) . ' altında</option>';
        }
    }
    return $h;
};
panel_ust(panel_etiket('kategoriler', 'Kategoriler'), 'kategoriler');
?>
<h1><?= e(panel_etiket('kategoriler', 'Kategoriler')) ?></h1>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" class="form form-satir">
  <?= csrf_alan() ?>
  <div class="alan"><label for="yeni-ad">Yeni kategori</label><input id="yeni-ad" name="ad" maxlength="120" required></div>
  <div class="alan"><label for="yeni-ust">Yeri</label><select id="yeni-ust" name="ust_id"><?= $ustSecimi(null) ?></select></div>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" name="islem" value="ekle" type="submit">Ekle</button></div>
</form>
<?php if ($sirali === []): ?>
  <p class="bos">Henüz kategori yok.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($sirali as $k): ?>
  <li class="satir<?= $k['ust_id'] !== null ? ' satir-alt' : '' ?>">
    <form method="post" class="satir-metin satir-form">
      <?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
      <label class="gizli" for="k<?= (int) $k['id'] ?>">Kategori adı</label><input id="k<?= (int) $k['id'] ?>" name="ad" maxlength="120" value="<?= e($k['ad']) ?>">
      <label class="gizli" for="u<?= (int) $k['id'] ?>">Yeri</label><select id="u<?= (int) $k['id'] ?>" name="ust_id"><?= $ustSecimi($k['ust_id'] === null ? null : (int) $k['ust_id'], (int) $k['id']) ?></select>
      <button class="dugme dugme-ikincil" name="islem" value="kaydet" type="submit">Kaydet</button>
      <small><?= (int) $k['adet'] ?> ürün</small>
      <?php if (!$k['aktif']): ?><span class="etiket etiket-pasif">Gizli</span><?php endif; ?>
    </form>
    <div class="satir-dugmeler">
      <form method="post"><?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
        <button class="dugme dugme-ikincil dugme-kare" name="islem" value="yukari" type="submit" aria-label="<?= e($k['ad']) ?> yukarı taşı">↑</button>
        <button class="dugme dugme-ikincil dugme-kare" name="islem" value="asagi" type="submit" aria-label="<?= e($k['ad']) ?> aşağı taşı">↓</button>
        <button class="dugme dugme-ikincil" name="islem" value="gorunum" type="submit"><?= $k['aktif'] ? 'Gizle' : 'Göster' ?></button>
      </form>
      <form method="post" data-sil="<?= e($k['ad']) ?> kategorisi silinsin mi? İçindeki ürünler silinmez, kategorisiz kalır."><?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button class="dugme dugme-tehlike" name="islem" value="sil" type="submit">Sil</button></form>
    </div>
  </li>
<?php endforeach; ?>
</ul>
<?php endif;
panel_alt();
