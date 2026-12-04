<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$desiMi = magaza('kargo') === 'desi';
$hata = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? '');
    if ($islem === 'genel') {
        $alanlar = ['kargo_esik' => 'Bedava kargo sınırı', 'kargo_ucret' => $desiMi ? 'Kademe yokken kargo ücreti' : 'Kargo ücreti'];
        if ($desiMi) {
            $alanlar['kargo_ek_desi'] = 'Son kademeden sonra desi başına ek ücret';
        }
        $yeni = [];
        foreach ($alanlar as $a => $etiket) {
            $metin = trim((string) ($_POST[$a] ?? ''));
            $deger = $metin === '' ? 0.0 : fiyat_oku($metin);
            if ($deger === null) {
                $hata = $etiket . ': tutarı 150 ya da 12,50 gibi yazın.';
                break;
            }
            $yeni[$a] = (string) $deger;
        }
        if ($hata === '') {
            foreach ($yeni as $a => $d) {
                ayar_yaz($a, $d);
            }
            bildirim('Kaydedildi.');
            yonlendir('/yonetim/kargo');
        }
    }
    if ($islem === 'kademe_ekle' || $islem === 'kademe_kaydet') {
        $ust = str_replace(',', '.', trim((string) ($_POST['desi_ust'] ?? '')));
        $ucret = fiyat_oku((string) ($_POST['ucret'] ?? ''));
        if (!is_numeric($ust) || (float) $ust <= 0 || (float) $ust > 9999) {
            $hata = 'Desi sınırını 5 ya da 10 gibi yazın.';
        } elseif ($ucret === null) {
            $hata = 'Ücreti 150 ya da 12,50 gibi yazın.';
        } else {
            try {
                if ($islem === 'kademe_ekle') {
                    vt()->prepare('INSERT INTO kargo_kademeleri (desi_ust, ucret) VALUES (?, ?)')->execute([round((float) $ust, 2), $ucret]);
                } else {
                    vt()->prepare('UPDATE kargo_kademeleri SET desi_ust = ?, ucret = ? WHERE id = ?')->execute([round((float) $ust, 2), $ucret, (int) ($_POST['id'] ?? 0)]);
                }
                bildirim('Kaydedildi.');
                yonlendir('/yonetim/kargo');
            } catch (PDOException $h) {
                if ($h->getCode() !== '23000') {
                    throw $h;
                }
                $hata = 'Bu desi sınırı zaten var.';
            }
        }
    }
    if ($islem === 'kademe_sil') {
        vt()->prepare('DELETE FROM kargo_kademeleri WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        bildirim('Kademe silindi.');
        yonlendir('/yonetim/kargo');
    }
}
$kademeler = kargo_kademeleri();
panel_ust(panel_etiket('kargo', 'Kargo'), 'kargo');
?>
<h1><?= e(panel_etiket('kargo', 'Kargo')) ?></h1>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" class="form">
  <?= csrf_alan() ?>
  <fieldset>
    <legend>Kargo ücreti</legend>
    <div class="alan"><label for="kargo_esik">Bedava kargo sınırı (TL)</label><input id="kargo_esik" name="kargo_esik" inputmode="decimal" maxlength="12" value="<?= e(fiyat_girdi(magaza_tutar('kargo_esik'))) ?>"><p class="yardim">Sepet bu tutara ulaşınca kargo bedava olur. 0 yazarsanız her siparişte kargo alınır.</p></div>
    <div class="alan"><label for="kargo_ucret"><?= $desiMi ? 'Kademe tanımlı değilken kargo ücreti (TL)' : 'Kargo ücreti (TL)' ?></label><input id="kargo_ucret" name="kargo_ucret" inputmode="decimal" maxlength="12" value="<?= e(fiyat_girdi(magaza_tutar('kargo_ucret'))) ?>"><p class="yardim"><?= $desiMi ? 'Aşağıya kademe eklediğinizde kademeler geçerli olur.' : 'Bedava kargo sınırının altındaki siparişlerden alınır.' ?></p></div>
    <?php if ($desiMi): ?><div class="alan"><label for="kargo_ek_desi">Son kademeden sonra her desi için ek (TL)</label><input id="kargo_ek_desi" name="kargo_ek_desi" inputmode="decimal" maxlength="12" value="<?= e(fiyat_girdi(magaza_tutar('kargo_ek_desi'))) ?>"></div><?php endif; ?>
  </fieldset>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" name="islem" value="genel" type="submit">Kaydet</button></div>
</form>
<?php if ($desiMi): ?>
<h2>Desi kademeleri</h2>
<p class="aciklama">Sepetteki ürünlerin toplam desisi hangi sınırın altında kalıyorsa o ücret alınır. Örnek: 5 desiye kadar 120 TL, 10 desiye kadar 160 TL.</p>
<ul class="liste">
<?php $alt = 0; foreach ($kademeler as $k): ?>
  <li class="satir">
    <form method="post" class="satir-metin satir-form">
      <?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
      <span><?= e(rtrim(rtrim(str_replace('.', ',', (string) $alt), '0'), ',') ?: '0') ?> – </span>
      <label class="gizli" for="d<?= (int) $k['id'] ?>">Desi sınırı</label><input id="d<?= (int) $k['id'] ?>" name="desi_ust" inputmode="decimal" size="5" value="<?= e(rtrim(rtrim(str_replace('.', ',', (string) $k['desi_ust']), '0'), ',')) ?>"><span>desi:</span>
      <label class="gizli" for="c<?= (int) $k['id'] ?>">Ücret</label><input id="c<?= (int) $k['id'] ?>" name="ucret" inputmode="decimal" size="7" value="<?= e(fiyat_girdi($k['ucret'])) ?>"><span>TL</span>
      <button class="dugme dugme-ikincil" name="islem" value="kademe_kaydet" type="submit">Kaydet</button>
    </form>
    <form method="post" data-sil="Bu kademe silinsin mi?"><?= csrf_alan() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button class="dugme dugme-tehlike" name="islem" value="kademe_sil" type="submit">Sil</button></form>
  </li>
<?php $alt = (float) $k['desi_ust']; endforeach; ?>
</ul>
<form method="post" class="form form-satir">
  <?= csrf_alan() ?>
  <div class="alan"><label for="desi_ust">Yeni kademe: desi sınırı</label><input id="desi_ust" name="desi_ust" inputmode="decimal" maxlength="8" required placeholder="5"></div>
  <div class="alan"><label for="ucret">Ücret (TL)</label><input id="ucret" name="ucret" inputmode="decimal" maxlength="12" required placeholder="120"></div>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" name="islem" value="kademe_ekle" type="submit">Kademe ekle</button></div>
</form>
<?php endif; ?>
<?php
panel_alt();
