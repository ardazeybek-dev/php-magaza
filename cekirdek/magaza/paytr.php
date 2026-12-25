<?php
declare(strict_types=1);

// PayTR iFrame API. Belge: dev.paytr.com/iframe-api. Anahtarlar SITE_KOK/ayar.php içindedir.

function paytr_ayar(): array
{
    $a = AYAR['paytr'] ?? [];
    return [
        'merchant_id' => (string) ($a['merchant_id'] ?? ''),
        'key'         => (string) ($a['key'] ?? ''),
        'salt'        => (string) ($a['salt'] ?? ''),
        'test'        => (bool) ($a['test'] ?? true),
    ];
}

function paytr_acik(): bool
{
    $a = paytr_ayar();
    return $a['merchant_id'] !== '' && $a['key'] !== '' && $a['salt'] !== '';
}

function siparis_sonuc_adresi(array $siparis): string
{
    return site_adresi() . '/odeme/sonuc?no=' . rawurlencode($siparis['no']) . '&e=' . $siparis['erisim'];
}

/** Sipariş için ödeme çerçevesi jetonu ister. Başarısızsa açıklamalı RuntimeException. */
function paytr_jeton(array $siparis): string
{
    $a = paytr_ayar();
    $sepet = [];
    foreach (siparis_kalemleri((int) $siparis['id']) as $k) {
        $sepet[] = [mb_substr($k['ad'], 0, 100), number_format((float) $k['birim_fiyat'], 2, '.', ''), (int) $k['adet']];
    }
    if ((float) $siparis['kargo'] > 0) {
        $sepet[] = ['Kargo', number_format((float) $siparis['kargo'], 2, '.', ''), 1];
    }
    $alan = [
        'merchant_id'     => $a['merchant_id'],
        'user_ip'         => substr(istemci_ip(), 0, 39),
        'merchant_oid'    => $siparis['no'],
        'email'           => $siparis['eposta'],
        'payment_amount'  => (string) (int) round((float) $siparis['toplam'] * 100),
        'currency'        => 'TL',
        'user_basket'     => base64_encode(json_encode($sepet, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
        'no_installment'  => '0',
        'max_installment' => '0',
        'test_mode'       => $a['test'] ? '1' : '0',
    ];
    $iz = $alan['merchant_id'] . $alan['user_ip'] . $alan['merchant_oid'] . $alan['email'] . $alan['payment_amount']
        . $alan['user_basket'] . $alan['no_installment'] . $alan['max_installment'] . $alan['currency'] . $alan['test_mode'];
    $sonuc = siparis_sonuc_adresi($siparis);
    $alan += [
        'paytr_token'       => base64_encode(hash_hmac('sha256', $iz . $a['salt'], $a['key'], true)),
        'user_name'         => mb_substr($siparis['ad_soyad'], 0, 60),
        'user_address'      => mb_substr($siparis['adres'] . ' ' . $siparis['ilce'] . '/' . $siparis['il'], 0, 400),
        'user_phone'        => substr($siparis['telefon'], 0, 20),
        'merchant_ok_url'   => $sonuc,
        'merchant_fail_url' => $sonuc . '&d=hata',
        'debug_on'          => $a['test'] ? '1' : '0',
        'timeout_limit'     => '30',
        'lang'              => 'tr',
    ];
    $c = curl_init('https://www.paytr.com/odeme/api/get-token');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $alan,
        CURLOPT_FRESH_CONNECT => true, CURLOPT_TIMEOUT => 20]);
    $yanit = curl_exec($c);
    $hata = curl_error($c);
    curl_close($c);
    if ($yanit === false) {
        throw new RuntimeException('Ödeme sistemine bağlanılamadı: ' . $hata);
    }
    $veri = json_decode((string) $yanit, true);
    if (($veri['status'] ?? '') !== 'success' || empty($veri['token'])) {
        olay_yaz('paytr', 'Jeton alınamadı ' . $siparis['no'] . ': ' . mb_substr((string) ($veri['reason'] ?? $yanit), 0, 300));
        throw new RuntimeException((string) ($veri['reason'] ?? 'Ödeme başlatılamadı'));
    }
    return (string) $veri['token'];
}

/**
 * PayTR bildirimi. İmza ve tutar tutarsa siparişi ödendi yapar. İmza doğruysa her durumda "OK" döner,
 * yoksa PayTR aynı bildirimi tekrar tekrar yollar. Tekrar gelen bildirimde siparis_odendi bir şey değiştirmez.
 */
function paytr_bildirim_isle(array $p): string
{
    $a = paytr_ayar();
    $oid = (string) ($p['merchant_oid'] ?? '');
    $durum = (string) ($p['status'] ?? '');
    $tutar = (string) ($p['total_amount'] ?? '');
    $beklenen = base64_encode(hash_hmac('sha256', $oid . $a['salt'] . $durum . $tutar, $a['key'], true));
    if ($a['key'] === '' || !hash_equals($beklenen, (string) ($p['hash'] ?? ''))) {
        olay_yaz('paytr', 'Geçersiz imzalı bildirim: ' . mb_substr($oid, 0, 40));
        return 'PAYTR notification failed: bad hash';
    }
    $siparis = siparis_bul_no($oid);
    if ($siparis === null) {
        olay_yaz('paytr', 'Bilinmeyen sipariş bildirimi: ' . mb_substr($oid, 0, 40));
        return 'OK';
    }
    if ($durum !== 'success') {
        olay_yaz('paytr', $oid . ' ödeme başarısız: ' . mb_substr(($p['failed_reason_code'] ?? '') . ' ' . ($p['failed_reason_msg'] ?? ''), 0, 200));
        return 'OK';
    }
    $test = (string) ($p['test_mode'] ?? '0') === '1';
    if ($test && !$a['test']) {
        // Mağaza canlıdayken gelen test ödemesi: para yok, ürün kargolanmasın.
        magaza_uyar('PayTR test ödemesi geldi', $oid . ' numaralı siparişe PayTR test modunda ödeme bildirildi; gerçek para alınmadı, sipariş ödendi sayılmadı. PayTR Mağaza Paneli üzerinden mağazanın canlı modda olduğunu kontrol edin.');
        return 'OK';
    }
    // payment_amount siparişin tutarıdır; total_amount taksit farkıyla büyük olabilir.
    $odenen = (int) ($p['payment_amount'] ?? $tutar);
    $beklenenTutar = (int) round((float) $siparis['toplam'] * 100);
    if ($odenen !== $beklenenTutar && (int) $tutar !== $beklenenTutar) {
        magaza_uyar('Ödeme tutarı uyuşmuyor', $oid . ' numaralı siparişe ' . number_format($odenen / 100, 2, ',', '.') . ' TL ödendi, sipariş tutarı ' . fiyat_yaz($siparis['toplam']) . '. Sipariş ödendi sayılmadı, PayTR panelinden ödemeyi kontrol edip siparişi elle onaylayın.');
        return 'OK';
    }
    $islendi = siparis_odendi((int) $siparis['id'], 'PayTR ' . ($p['payment_type'] ?? 'card') . ($test ? ' test' : '') . ' tutar ' . $tutar);
    if (!$islendi) {
        // Aynı bildirim iki kez aynı anda gelmiş olabilir: durum yeniden okunur.
        $siparis = siparis_bul((int) $siparis['id']) ?? $siparis;
    }
    if (!$islendi && $siparis['durum'] !== 'odendi' && $siparis['durum'] !== 'hazirlaniyor' && $siparis['durum'] !== 'kargoda' && $siparis['durum'] !== 'teslim') {
        // Örneğin panelden iptal edilmiş siparişe sonradan ödeme geldi: para alındı, kimse görmezse kaybolur.
        magaza_uyar('İptal edilmiş siparişe ödeme geldi', $oid . ' numaralı sipariş "' . (SIPARIS_DURUMLARI[$siparis['durum']] ?? $siparis['durum']) . '" durumundayken ' . fiyat_yaz($siparis['toplam']) . ' ödendi. Siparişi kontrol edin; göndermeyecekseniz PayTR panelinden iade edin.');
    }
    return 'OK';
}
