<?php
declare(strict_types=1);

// Sipariş e-postaları: müşteriye ve mağazaya. ayar.php 'smtp' doluysa SMTP ile, değilse mail() ile düz metin gönderilir.
// ayar.php 'eposta_dosyaya' => true ise gönderilmez, SITE_KOK/gunluk/eposta.log dosyasına yazılır (yerel deneme).

function eposta_gonder(string $alici, string $konu, string $metin, string $yanitla = ''): bool
{
    if (!eposta_gecerli($alici)) {
        return false;
    }
    $alanAdi = (string) (parse_url(site_adresi(), PHP_URL_HOST) ?: 'localhost');
    $alanAdi = preg_replace('/^www\./', '', $alanAdi);
    $gonderen = (string) (AYAR['eposta_gonderen'] ?? 'siparis@' . $alanAdi);
    $ad = '=?UTF-8?B?' . base64_encode((string) magaza('marka')) . '?=';
    $basliklar = [
        'From: ' . $ad . ' <' . $gonderen . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($yanitla !== '' && eposta_gecerli($yanitla)) {
        $basliklar[] = 'Reply-To: ' . $yanitla;
    }
    $konuKod = '=?UTF-8?B?' . base64_encode($konu) . '?=';
    if (!empty(AYAR['eposta_dosyaya'])) {
        @file_put_contents(SITE_KOK . '/gunluk/eposta.log', date('c') . "\nKime: {$alici}\nKonu: {$konu}\n" . implode("\n", $basliklar) . "\n\n{$metin}\n-----\n", FILE_APPEND);
        return true;
    }
    $smtp = AYAR['smtp'] ?? [];
    if (!empty($smtp['sunucu'])) {
        try {
            smtp_gonder($smtp, $gonderen, $alici, array_merge([
                'Date: ' . date('r'),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $alanAdi . '>',
                'To: <' . $alici . '>',
                'Subject: ' . $konuKod,
            ], $basliklar), $metin);
            return true;
        } catch (Throwable $h) {
            error_log('E-posta gönderilemedi (SMTP): ' . $alici . ' / ' . $konu . ' / ' . $h->getMessage());
            return false;
        }
    }
    if (!function_exists('mail')) {
        error_log('E-posta gönderilemedi: mail() kapalı, ayar.php smtp girilmeli. ' . $alici . ' / ' . $konu);
        return false;
    }
    $tamam = mail($alici, $konuKod, $metin, implode("\r\n", $basliklar), '-f' . $gonderen);
    if (!$tamam) {
        error_log('E-posta gönderilemedi: ' . $alici . ' / ' . $konu);
    }
    return $tamam;
}

/**
 * Basit SMTP istemcisi (AUTH LOGIN). $s: sunucu, port (465 = SSL, 587 = STARTTLS), kullanici, parola.
 * Hata olursa RuntimeException atar.
 */
function smtp_gonder(array $s, string $gonderen, string $alici, array $basliklar, string $metin): void
{
    $port = (int) ($s['port'] ?? 465);
    $hedef = ($port === 465 ? 'ssl://' : 'tcp://') . $s['sunucu'] . ':' . $port;
    $baglam = stream_context_create(['ssl' => ['peer_name' => (string) $s['sunucu']]]);
    $b = @stream_socket_client($hedef, $no, $hata, 15, STREAM_CLIENT_CONNECT, $baglam);
    if (!$b) {
        throw new RuntimeException("bağlanılamadı: {$hata} ({$no})");
    }
    stream_set_timeout($b, 20);
    $oku = function (int $beklenen) use ($b): string {
        $cevap = '';
        while (($satir = fgets($b, 1024)) !== false) {
            $cevap .= $satir;
            if (strlen($satir) < 4 || $satir[3] !== '-') {
                break;
            }
        }
        if ((int) substr($cevap, 0, 3) !== $beklenen) {
            throw new RuntimeException('SMTP beklenmeyen cevap: ' . trim($cevap));
        }
        return $cevap;
    };
    $yaz = function (string $komut, int $beklenen) use ($b, $oku): string {
        fwrite($b, $komut . "\r\n");
        return $oku($beklenen);
    };
    try {
        $oku(220);
        $ben = (string) (gethostname() ?: 'localhost');
        $yaz('EHLO ' . $ben, 250);
        if ($port !== 465) {
            $yaz('STARTTLS', 220);
            if (!@stream_socket_enable_crypto($b, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('STARTTLS kurulamadı');
            }
            $yaz('EHLO ' . $ben, 250);
        }
        $yaz('AUTH LOGIN', 334);
        $yaz(base64_encode((string) $s['kullanici']), 334);
        $yaz(base64_encode((string) $s['parola']), 235);
        $yaz('MAIL FROM:<' . $gonderen . '>', 250);
        $yaz('RCPT TO:<' . $alici . '>', 250);
        $yaz('DATA', 354);
        $govde = preg_replace('/\r?\n/', "\r\n", $metin);
        $govde = preg_replace('/^\./m', '..', $govde);
        $yaz(implode("\r\n", $basliklar) . "\r\n\r\n" . $govde . "\r\n.", 250);
        fwrite($b, "QUIT\r\n");
    } finally {
        fclose($b);
    }
}

/** $tur: 'alindi' (ödeme geldi), 'havale' (havale bekleniyor), 'kargoda' (etiket alındı) */
function siparis_epostasi(array $siparis, string $tur): void
{
    siparis_sms($siparis, $tur);
    try {
        $marka = (string) magaza('marka');
        $kalemler = siparis_kalemleri((int) $siparis['id']);
        $satirlar = [];
        foreach ($kalemler as $k) {
            $satirlar[] = (int) $k['adet'] . ' x ' . $k['ad'] . '  ' . fiyat_yaz((float) $k['birim_fiyat'] * (int) $k['adet']);
        }
        $ozet = implode("\n", $satirlar) . "\n\nAra toplam: " . fiyat_yaz($siparis['ara_toplam'])
            . "\nKargo: " . ((float) $siparis['kargo'] > 0 ? fiyat_yaz($siparis['kargo']) : 'Bedava')
            . "\nToplam: " . fiyat_yaz($siparis['toplam'])
            . "\n\nTeslimat: " . $siparis['ad_soyad'] . ', ' . $siparis['adres'] . ', ' . $siparis['ilce'] . ' / ' . $siparis['il'];
        $adres = siparis_sonuc_adresi($siparis);
        $magazaEposta = firma_bilgisi('eposta');
        $imza = "\n\n" . $marka . "\n" . firma_bilgisi('telefon') . "\n" . site_adresi();

        if ($tur === 'kargoda') {
            $metin = "Merhaba {$siparis['ad_soyad']},\n\n{$siparis['no']} numaralı siparişiniz kargoya verildi."
                . ($siparis['kargo_firma'] !== '' ? "\nKargo firması: {$siparis['kargo_firma']}" : '')
                . ($siparis['takip_no'] !== '' ? "\nTakip numarası: {$siparis['takip_no']}" : '')
                . ($siparis['takip_adresi'] !== '' ? "\nKargoyu izleyin: {$siparis['takip_adresi']}" : '')
                . "\n\nSipariş sayfanız: {$adres}" . $imza;
            eposta_gonder($siparis['eposta'], "Siparişiniz kargoda ({$siparis['no']})", $metin, $magazaEposta);
            return;
        }

        if ($tur === 'havale') {
            $banka = "\n\nAlıcı: " . ayar('iban_ad', firma_bilgisi('firma_unvan')) . (ayar('banka') !== '' ? "\nBanka: " . ayar('banka') : '') . "\nIBAN: " . ayar('iban')
                . "\nAçıklama: " . $siparis['no'];
            $musteri = "Merhaba {$siparis['ad_soyad']},\n\n{$siparis['no']} numaralı siparişinizi aldık. Ödemeniz hesabımıza ulaşınca hazırlamaya başlarız."
                . $banka . "\n\n" . $ozet . "\n\nSipariş sayfanız: {$adres}" . $imza;
            eposta_gonder($siparis['eposta'], "Siparişiniz alındı, ödeme bekleniyor ({$siparis['no']})", $musteri, $magazaEposta);
            eposta_gonder($magazaEposta, "Yeni sipariş, havale bekleniyor: {$siparis['no']} ({$siparis['ad_soyad']})",
                "Yeni sipariş geldi, havale bekleniyor.\n\n" . $ozet . "\n\nTelefon: {$siparis['telefon']}\nE-posta: {$siparis['eposta']}\n\nPanel: " . site_adresi() . '/yonetim/siparisler?id=' . (int) $siparis['id'],
                $siparis['eposta']);
            return;
        }

        $musteri = "Merhaba {$siparis['ad_soyad']},\n\nÖdemeniz alındı, teşekkür ederiz. {$siparis['no']} numaralı siparişinizi hazırlıyoruz; kargoya verince takip numarasını ayrıca yazacağız.\n\n"
            . $ozet . "\n\nSipariş sayfanız: {$adres}" . $imza;
        eposta_gonder($siparis['eposta'], "Siparişiniz alındı ({$siparis['no']})", $musteri, $magazaEposta);
        eposta_gonder($magazaEposta, "Yeni sipariş: {$siparis['no']} ({$siparis['ad_soyad']}, " . fiyat_yaz($siparis['toplam']) . ')',
            "Ödemesi alınmış yeni sipariş var.\n\n" . $ozet . "\n\nFatura: " . ($siparis['fatura_tur'] === 'kurumsal' ? 'Kurumsal' : 'Bireysel') . ', ' . $siparis['fatura_ad']
            . "\nTelefon: {$siparis['telefon']}\nE-posta: {$siparis['eposta']}" . ($siparis['musteri_notu'] !== '' ? "\nMüşteri notu: {$siparis['musteri_notu']}" : '')
            . "\n\nPanel: " . site_adresi() . '/yonetim/siparisler?id=' . (int) $siparis['id'],
            $siparis['eposta']);
    } catch (Throwable $h) {
        // E-posta sorunu siparişi ya da ödeme bildirimini bozmamalı.
        error_log('Sipariş e-postası: ' . $h->getMessage());
    }
}
