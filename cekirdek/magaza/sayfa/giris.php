<?php
declare(strict_types=1);

$hedef = adres_metni('donus');
if (!preg_match('~^/(?!/)[a-z0-9/\-]*$~i', $hedef)) {
    $hedef = '/hesabim';
}
if (uye() !== null) {
    yonlendir($hedef);
}
$hata = '';
$eposta = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    vitrin_post_kontrol('/giris');
    $eposta = mb_strtolower(trim((string) ($_POST['eposta'] ?? '')));
    if (giris_engelli_mi(istemci_ip())) {
        $hata = 'Çok fazla hatalı deneme yapıldı. Lütfen 15 dakika sonra yeniden deneyin.';
    } elseif (uye_giris($eposta, (string) ($_POST['parola'] ?? '')) === null) {
        $hata = 'E-posta ya da şifre hatalı.';
    } else {
        bildirim('Hoş geldiniz.');
        yonlendir($hedef);
    }
}
vitrin_ust(['baslik' => 'Giriş | ' . magaza('marka'), 'yol' => '/giris', 'noindex' => true, 'govde' => 'sayfa-giris']);
?>
<main id="ana" class="tek-kolon form-sayfa">
  <h1>Giriş yapın</h1>
  <?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
  <form method="post" action="/giris?donus=<?= e(rawurlencode($hedef)) ?>" class="form">
    <?= csrf_alan() ?>
    <div class="alan"><label for="eposta">E-posta</label><input id="eposta" name="eposta" type="email" autocomplete="email" required maxlength="190" value="<?= e($eposta) ?>"></div>
    <div class="alan"><label for="parola">Şifre</label><input id="parola" name="parola" type="password" autocomplete="current-password" required maxlength="200"></div>
    <button class="dugme dugme-ana dugme-tam" type="submit">Giriş yap</button>
  </form>
  <p>Hesabınız yok mu? <a href="/kayit">Üye olun</a><?php if (horeca_acik()): ?> · İşletmeler için <a href="/kayit?tur=horeca">HORECA üyeliği</a><?php endif; ?></p>
  <p class="yardim">Şifrenizi unuttuysanız <a href="mailto:<?= e(firma_bilgisi('eposta')) ?>?subject=<?= rawurlencode('Şifre sıfırlama') ?>">bize yazın</a>, hesabınızı doğrulayıp yenisini iletelim.</p>
</main>
<?php
vitrin_alt();
