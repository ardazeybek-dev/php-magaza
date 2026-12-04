<?php
declare(strict_types=1);

// Üyelik. ?tur=horeca: kurumsal kayıt, yönetici onayından sonra HORECA kataloğu açılır.
if (uye() !== null) {
    yonlendir('/hesabim');
}
$horeca = horeca_acik() && adres_metni('tur') === 'horeca';
$alanlar = ['ad_soyad', 'eposta', 'telefon', 'firma_unvan', 'firma_turu', 'vergi_dairesi', 'vergi_no', 'il', 'ilce', 'adres'];
$v = array_fill_keys($alanlar, '');
$hatalar = [];
const FIRMA_TURLERI = ['Otel', 'Restoran', 'Kafe', 'Pastane / fırın', 'Catering', 'Market / şarküteri', 'Diğer'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    vitrin_post_kontrol('/kayit' . ($horeca ? '?tur=horeca' : ''));
    foreach ($alanlar as $a) {
        $v[$a] = trim((string) ($_POST[$a] ?? ''));
    }
    $v['eposta'] = mb_strtolower($v['eposta']);
    $v['telefon'] = telefon_temiz($v['telefon']);
    $parola = (string) ($_POST['parola'] ?? '');
    if (mb_strlen($v['ad_soyad']) < 3 || mb_strlen($v['ad_soyad']) > 120) { $hatalar['ad_soyad'] = 'Adınızı ve soyadınızı yazın.'; }
    if (!eposta_gecerli($v['eposta'])) { $hatalar['eposta'] = 'Geçerli bir e-posta adresi yazın.'; }
    if (!telefon_gecerli($v['telefon'])) { $hatalar['telefon'] = 'Telefonu 05xx xxx xx xx biçiminde yazın.'; }
    if (mb_strlen($parola) < 8 || mb_strlen($parola) > 200) { $hatalar['parola'] = 'Şifre en az 8 karakter olmalı.'; }
    if ($horeca) {
        if (mb_strlen($v['firma_unvan']) < 2 || mb_strlen($v['firma_unvan']) > 200) { $hatalar['firma_unvan'] = 'Firma unvanını yazın.'; }
        if (!in_array($v['firma_turu'], FIRMA_TURLERI, true)) { $hatalar['firma_turu'] = 'İşletme türünü seçin.'; }
        if ($v['vergi_dairesi'] === '' || mb_strlen($v['vergi_dairesi']) > 120) { $hatalar['vergi_dairesi'] = 'Vergi dairesini yazın.'; }
        if (!vergi_no_gecerli($v['vergi_no'])) { $hatalar['vergi_no'] = 'Vergi numarası 10 haneli olmalı.'; }
        if (!in_array($v['il'], ILLER, true)) { $hatalar['il'] = 'İl seçin.'; }
        if ($v['ilce'] === '' || mb_strlen($v['ilce']) > 60) { $hatalar['ilce'] = 'İlçe yazın.'; }
        if (mb_strlen($v['adres']) < 10 || mb_strlen($v['adres']) > 500) { $hatalar['adres'] = 'İşletmenin açık adresini yazın.'; }
    } else {
        foreach (['firma_unvan', 'firma_turu', 'vergi_dairesi', 'vergi_no', 'il', 'ilce', 'adres'] as $a) {
            $v[$a] = '';
        }
    }
    if (empty($_POST['kvkk'])) { $hatalar['kvkk'] = 'Devam etmek için aydınlatma metnini okuduğunuzu onaylayın.'; }
    if (!isset($hatalar['eposta'])) {
        $s = vt()->prepare('SELECT 1 FROM uyeler WHERE eposta = ?');
        $s->execute([$v['eposta']]);
        if ($s->fetchColumn()) {
            $hatalar['eposta'] = 'Bu e-postayla zaten üyelik var. Giriş yapmayı deneyin.';
        }
    }
    if ($hatalar === []) {
        vt()->prepare('INSERT INTO uyeler (tur, ad_soyad, eposta, telefon, parola_ozeti, firma_unvan, firma_turu, vergi_dairesi, vergi_no, il, ilce, adres, horeca, ileti_izni)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
            $horeca ? 'kurumsal' : 'bireysel', $v['ad_soyad'], $v['eposta'], $v['telefon'], password_hash($parola, PASSWORD_DEFAULT),
            $v['firma_unvan'], $v['firma_turu'], $v['vergi_dairesi'], $v['vergi_no'], $v['il'], $v['ilce'], $v['adres'],
            $horeca ? 'bekliyor' : 'yok', empty($_POST['ileti']) ? 0 : 1,
        ]);
        $id = (int) vt()->lastInsertId();
        olay_yaz('uye', ($horeca ? 'HORECA başvurusu: ' . $v['firma_unvan'] : 'Yeni üye') . ' #' . $id);
        if ($horeca) {
            eposta_gonder((string) firma_bilgisi('eposta'), 'Yeni HORECA başvurusu: ' . $v['firma_unvan'],
                "Yeni bir işletme HORECA kataloğu için başvurdu, onayınızı bekliyor.

Firma: {$v['firma_unvan']} ({$v['firma_turu']})
Yetkili: {$v['ad_soyad']}
Telefon: {$v['telefon']}
E-posta: {$v['eposta']}
Adres: {$v['adres']}, {$v['ilce']} / {$v['il']}
Vergi: {$v['vergi_dairesi']} {$v['vergi_no']}

Onaylamak için: " . site_adresi() . '/yonetim/uyeler?id=' . $id,
                $v['eposta']);
        }
        $s = vt()->prepare('SELECT * FROM uyeler WHERE id = ?');
        $s->execute([$id]);
        uye_oturum_ac($s->fetch());
        bildirim($horeca ? 'Başvurunuz alındı. Onaylandığında HORECA kataloğu hesabınızda açılır.' : 'Üyeliğiniz oluşturuldu.');
        yonlendir($horeca ? '/horeca' : '/hesabim');
    }
}
$hata = static fn (string $a): string => isset($hatalar[$a]) ? '<p class="alan-hata" id="' . $a . '-hata">' . e($hatalar[$a]) . '</p>' : '';
$hataIz = static fn (string $a): string => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="' . $a . '-hata"' : '';
vitrin_ust(['baslik' => ($horeca ? 'HORECA üyeliği' : 'Üye ol') . ' | ' . magaza('marka'), 'yol' => '/kayit', 'noindex' => true, 'govde' => 'sayfa-kayit']);
?>
<main id="ana" class="tek-kolon form-sayfa">
  <h1><?= $horeca ? 'HORECA üyeliği' : 'Üye olun' ?></h1>
  <?php if ($horeca): ?><p>Otel, restoran, kafe ve pastaneler için teneke ve kova ambalajlarımız. Başvurunuzu onayladığımızda ürün bilgileri hesabınızda açılır.</p><?php endif; ?>
  <?php if ($hatalar !== []): ?><p class="bildirim bildirim-hata" role="alert">Lütfen işaretli alanları düzeltin.</p><?php endif; ?>
  <form method="post" action="/kayit<?= $horeca ? '?tur=horeca' : '' ?>" class="form" novalidate>
    <?= csrf_alan() ?>
    <?php if ($horeca): ?>
    <fieldset>
      <legend>İşletme</legend>
      <div class="alan"><label for="firma_unvan">Firma unvanı</label><input id="firma_unvan" name="firma_unvan" maxlength="200" required autocomplete="organization" value="<?= e($v['firma_unvan']) ?>"<?= $hataIz('firma_unvan') ?>><?= $hata('firma_unvan') ?></div>
      <div class="alan"><label for="firma_turu">İşletme türü</label><select id="firma_turu" name="firma_turu" required<?= $hataIz('firma_turu') ?>><option value="">Seçin</option><?php foreach (FIRMA_TURLERI as $t): ?><option<?= $t === $v['firma_turu'] ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select><?= $hata('firma_turu') ?></div>
      <div class="alan-ikili">
        <div class="alan"><label for="vergi_dairesi">Vergi dairesi</label><input id="vergi_dairesi" name="vergi_dairesi" maxlength="120" required value="<?= e($v['vergi_dairesi']) ?>"<?= $hataIz('vergi_dairesi') ?>><?= $hata('vergi_dairesi') ?></div>
        <div class="alan"><label for="vergi_no">Vergi no</label><input id="vergi_no" name="vergi_no" inputmode="numeric" maxlength="11" required value="<?= e($v['vergi_no']) ?>"<?= $hataIz('vergi_no') ?>><?= $hata('vergi_no') ?></div>
      </div>
      <div class="alan-ikili">
        <div class="alan"><label for="il">İl</label><select id="il" name="il" required<?= $hataIz('il') ?>><option value="">Seçin</option><?php foreach (ILLER as $il): ?><option<?= $il === $v['il'] ? ' selected' : '' ?>><?= e($il) ?></option><?php endforeach; ?></select><?= $hata('il') ?></div>
        <div class="alan"><label for="ilce">İlçe</label><input id="ilce" name="ilce" maxlength="60" required value="<?= e($v['ilce']) ?>"<?= $hataIz('ilce') ?>><?= $hata('ilce') ?></div>
      </div>
      <div class="alan"><label for="adres">Açık adres</label><textarea id="adres" name="adres" rows="3" maxlength="500" required<?= $hataIz('adres') ?>><?= e($v['adres']) ?></textarea><?= $hata('adres') ?></div>
    </fieldset>
    <?php endif; ?>
    <fieldset>
      <legend><?= $horeca ? 'Yetkili kişi' : 'Bilgileriniz' ?></legend>
      <div class="alan"><label for="ad_soyad">Ad soyad</label><input id="ad_soyad" name="ad_soyad" maxlength="120" required autocomplete="name" value="<?= e($v['ad_soyad']) ?>"<?= $hataIz('ad_soyad') ?>><?= $hata('ad_soyad') ?></div>
      <div class="alan-ikili">
        <div class="alan"><label for="eposta">E-posta</label><input id="eposta" name="eposta" type="email" maxlength="190" required autocomplete="email" value="<?= e($v['eposta']) ?>"<?= $hataIz('eposta') ?>><?= $hata('eposta') ?></div>
        <div class="alan"><label for="telefon">Cep telefonu</label><input id="telefon" name="telefon" type="tel" maxlength="20" required autocomplete="tel" placeholder="05xx xxx xx xx" value="<?= e($v['telefon']) ?>"<?= $hataIz('telefon') ?>><?= $hata('telefon') ?></div>
      </div>
      <div class="alan"><label for="parola">Şifre</label><input id="parola" name="parola" type="password" minlength="8" maxlength="200" required autocomplete="new-password"<?= $hataIz('parola') ?>><?= $hata('parola') ?><p class="yardim">En az 8 karakter.</p></div>
    </fieldset>
    <label class="onay-satir<?= isset($hatalar['kvkk']) ? ' onay-hata' : '' ?>"><input type="checkbox" name="kvkk" value="1" required<?= $hataIz('kvkk') ?>> <span><a href="/sayfa/kvkk-aydinlatma-metni" target="_blank">KVKK aydınlatma metnini</a> okudum.</span></label>
    <?= $hata('kvkk') ?>
    <label class="onay-satir"><input type="checkbox" name="ileti" value="1"> Kampanya ve yeni ürün haberlerini e-posta ve SMS ile almak istiyorum.</label>
    <button class="dugme dugme-ana dugme-tam" type="submit"><?= $horeca ? 'Başvuruyu gönder' : 'Üye ol' ?></button>
  </form>
  <p>Zaten üye misiniz? <a href="/giris">Giriş yapın</a></p>
</main>
<?php
vitrin_alt();
