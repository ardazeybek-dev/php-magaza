<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$gruplar = panel_ayar()['ayar_alanlari'];
$hata = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $yeni = [];
    foreach ($gruplar as $alanlar) {
        foreach ($alanlar as $anahtar => $alan) {
            $deger = trim((string) ($_POST[$anahtar] ?? ''));
            if (($alan['tur'] ?? '') === 'kutu') {
                $deger = isset($_POST[$anahtar]) ? '1' : '0';
            }
            if (($alan['tur'] ?? '') === 'adres' && guvenli_baglanti($deger) === null) {
                $hata = $alan['etiket'] . ': adres https:// ile başlamalı.';
            }
            if (($alan['tur'] ?? '') === 'saat' && $deger !== '' && !preg_match('/^([01]\d|2[0-3])[:.][0-5]\d$/', $deger)) {
                $hata = $alan['etiket'] . ': saati 08:00 biçiminde yazın.';
            }
            $yeni[$anahtar] = $deger;
        }
    }
    if ($hata === '') {
        foreach ($yeni as $anahtar => $deger) {
            ayar_yaz($anahtar, $deger);
        }
        bildirim('Kaydedildi.');
        yonlendir('/yonetim/ayarlar');
    }
}
panel_ust(panel_etiket('ayarlar', 'Ayarlar'), 'ayarlar');
?>
<h1><?= e(panel_etiket('ayarlar', 'Ayarlar')) ?></h1>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" class="form">
  <?= csrf_alan() ?>
<?php foreach ($gruplar as $grup => $alanlar): ?>
  <fieldset>
    <legend><?= e($grup) ?></legend>
<?php foreach ($alanlar as $anahtar => $alan):
    $deger = (string) ($_POST[$anahtar] ?? ayar($anahtar));
    $tur = $alan['tur'] ?? 'metin'; ?>
    <?php if ($tur === 'kutu'): ?>
      <label class="onay-satir"><input type="checkbox" name="<?= e($anahtar) ?>" value="1"<?= $deger === '1' ? ' checked' : '' ?>> <?= e($alan['etiket']) ?></label>
    <?php else: ?>
    <div class="alan">
      <label for="<?= e($anahtar) ?>"><?= e($alan['etiket']) ?></label>
      <?php if ($tur === 'uzun'): ?>
        <textarea id="<?= e($anahtar) ?>" name="<?= e($anahtar) ?>" rows="3" maxlength="5000"><?= e($deger) ?></textarea>
      <?php else: ?>
        <input id="<?= e($anahtar) ?>" name="<?= e($anahtar) ?>" maxlength="2000" value="<?= e($deger) ?>"<?= $tur === 'telefon' ? ' type="tel"' : '' ?><?= $tur === 'adres' ? ' type="url"' : '' ?><?= $tur === 'saat' ? ' inputmode="numeric" placeholder="08:00"' : '' ?>>
      <?php endif; ?>
      <?php if (!empty($alan['yardim'])): ?><p class="yardim"><?= e($alan['yardim']) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
<?php endforeach; ?>
  </fieldset>
<?php endforeach; ?>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" type="submit">Kaydet</button></div>
</form>
<?php
panel_alt();
