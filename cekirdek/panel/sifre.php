<?php
declare(strict_types=1);

require_once __DIR__ . '/iskelet.php';
panel_koru();

$hata = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $s = vt()->prepare('SELECT parola_ozeti FROM yoneticiler WHERE id = ?');
    $s->execute([$_SESSION['yonetici_id']]);
    $ozet = (string) $s->fetchColumn();
    $yeni = (string) ($_POST['yeni'] ?? '');
    if (!password_verify((string) ($_POST['mevcut'] ?? ''), $ozet)) {
        $hata = 'Mevcut şifre yanlış.';
    } elseif (mb_strlen($yeni) < 8) {
        $hata = 'Yeni şifre en az 8 karakter olmalı.';
    } elseif ($yeni !== (string) ($_POST['yeni2'] ?? '')) {
        $hata = 'Yeni şifreler birbiriyle aynı değil.';
    } else {
        $yeniOzet = password_hash($yeni, PASSWORD_DEFAULT);
        vt()->prepare('UPDATE yoneticiler SET parola_ozeti = ? WHERE id = ?')
            ->execute([$yeniOzet, $_SESSION['yonetici_id']]);
        $_SESSION['parola_izi'] = parola_izi($yeniOzet);
        session_regenerate_id(true);
        bildirim('Şifreniz değiştirildi.');
        yonlendir('/yonetim/sifre');
    }
}
panel_ust('Şifre');
?>
<h1>Şifre değiştir</h1>
<?php if ($hata !== ''): ?><p class="bildirim bildirim-hata" role="alert"><?= e($hata) ?></p><?php endif; ?>
<form method="post" class="form">
  <?= csrf_alan() ?>
  <div class="alan"><label for="mevcut">Mevcut şifre</label><input id="mevcut" type="password" name="mevcut" autocomplete="current-password" required></div>
  <div class="alan"><label for="yeni">Yeni şifre</label><input id="yeni" type="password" name="yeni" autocomplete="new-password" minlength="8" required><p class="yardim">En az 8 karakter.</p></div>
  <div class="alan"><label for="yeni2">Yeni şifre (tekrar)</label><input id="yeni2" type="password" name="yeni2" autocomplete="new-password" minlength="8" required></div>
  <div class="form-dugmeler"><button class="dugme dugme-birincil" type="submit">Kaydet</button></div>
</form>
<?php
panel_alt();
