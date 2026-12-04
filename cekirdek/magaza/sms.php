<?php
declare(strict_types=1);

// Vatan SMS bildirimleri. API: POST https://api.vatansms.net/api/v1/1toN, JSON gövde
// {api_id, api_key, sender, message_type, message, message_content_type, phones[]}
// (resmi PHP paketi github.com/vatanyazilim/vatansmsnet-php ile aynı alanlar).
// api_id ve api_key Vatan SMS paneli > Ayarlar > Api Bilgilerimi Görüntüle'den alınır.
// ayar.php 'sms' => ['api_id' => '', 'api_key' => '', 'baslik' => '', 'magaza_tel' => '', 'dosyaya' => false]
// Eski hesapta api_key yoktur: 'kno' (SMS API Kullanıcı ID), 'kulad' (Kullanıcı Adı), 'sifre' eklenir.
// Boş anahtarla SMS kapalıdır. 'dosyaya' true ise gönderilmez, SITE_KOK/gunluk/sms.log dosyasına yazılır.

const VATANSMS_ADRES = 'https://api.vatansms.net/api/v1';
const VATANSMS_ESKI_ADRES = 'https://panel.vatansms.com/panel/smsgonderNNpost.php';

function sms_ayar(): array
{
    $a = AYAR['sms'] ?? [];
    return [
        'api_id'     => trim((string) ($a['api_id'] ?? '')),
        'api_key'    => trim((string) ($a['api_key'] ?? '')),
        'baslik'     => trim((string) ($a['baslik'] ?? '')),
        'magaza_tel' => (string) ($a['magaza_tel'] ?? ''),
        'dosyaya'    => !empty($a['dosyaya']),
        // Eski hesaplar: kullanıcı no + kullanıcı adı + şifre. Doluysa api_id/api_key yerine bunlar kullanılır.
        'kno'        => trim((string) ($a['kno'] ?? '')),
        'kulad'      => trim((string) ($a['kulad'] ?? '')),
        'sifre'      => (string) ($a['sifre'] ?? ''),
    ];
}

function sms_acik(): bool
{
    $a = sms_ayar();
    if ($a['baslik'] !== '' && $a['kno'] !== '' && $a['kulad'] !== '' && $a['sifre'] !== '') {
        return true;
    }
    return $a['dosyaya'] || ($a['api_id'] !== '' && $a['api_key'] !== '' && $a['baslik'] !== '');
}

/** Türkiye cep numarasını 5XXXXXXXXX biçimine getirir; cep değilse boş döner. */
function sms_numara(string $tel): string
{
    $r = preg_replace('/\D+/', '', $tel) ?? '';
    if (str_starts_with($r, '90') && strlen($r) === 12) {
        $r = substr($r, 2);
    } elseif (str_starts_with($r, '0') && strlen($r) === 11) {
        $r = substr($r, 1);
    }
    return preg_match('/^5\d{9}$/', $r) ? $r : '';
}

function sms_gonder(string $tel, string $mesaj): bool
{
    $a = sms_ayar();
    $numara = sms_numara($tel);
    if ($numara === '' || !sms_acik()) {
        return false;
    }
    if ($a['dosyaya']) {
        @file_put_contents(SITE_KOK . '/gunluk/sms.log', date('c') . " {$numara} [{$a['baslik']}] {$mesaj}\n", FILE_APPEND);
        return true;
    }
    if ($a['kno'] !== '') {
        return sms_gonder_eski($a, '0' . $numara, $mesaj);
    }
    $govde = [
        'api_id' => $a['api_id'],
        'api_key' => $a['api_key'],
        'sender' => $a['baslik'],
        'message_type' => 'turkce',
        'message' => $mesaj,
        'message_content_type' => 'bilgi',
        'phones' => [$numara],
    ];
    $c = curl_init(VATANSMS_ADRES . '/1toN');
    curl_setopt_array($c, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($govde, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
    ]);
    $yanit = curl_exec($c);
    $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    curl_close($c);
    $json = is_string($yanit) ? json_decode($yanit, true) : null;
    $tamam = $kod >= 200 && $kod < 300 && is_array($json) && ($json['status'] ?? '') !== 'error';
    if (!$tamam) {
        error_log('Vatan SMS HTTP ' . $kod . ': ' . mb_substr((string) $yanit, 0, 300));
    }
    return $tamam;
}

/**
 * Vatan SMS eski XML API'si (panelde "SMS API Kullanıcı ID / Kullanıcı Adı / Şifre" olarak görünen bilgiler).
 * Yanıt düz metin: "1:..." başarılı, "2:Kullanici bulunamadi" gibi "2:" hata.
 */
function sms_gonder_eski(array $a, string $numara, string $mesaj): bool
{
    $x = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $xml = '<sms><kno>' . $x($a['kno']) . '</kno><kulad>' . $x($a['kulad']) . '</kulad><sifre>' . $x($a['sifre']) . '</sifre>'
        . '<gonderen>' . $x($a['baslik']) . '</gonderen><tur>Turkce</tur>'
        . '<telmesajlar><telmesaj><tel>' . $numara . '</tel><mesaj>' . $x($mesaj) . '</mesaj></telmesaj></telmesajlar></sms>';
    $c = curl_init(VATANSMS_ESKI_ADRES);
    curl_setopt_array($c, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['data' => $xml]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        // Sunucu eski, kısa DH anahtarı kullanıyor; güncel OpenSSL varsayılanı bağlantıyı reddeder.
        CURLOPT_SSL_CIPHER_LIST => 'DEFAULT@SECLEVEL=1',
    ]);
    $yanit = trim((string) curl_exec($c));
    $hata = curl_error($c);
    curl_close($c);
    $tamam = str_starts_with($yanit, '1:');
    if (!$tamam) {
        error_log('Vatan SMS (eski API): ' . mb_substr($yanit !== '' ? $yanit : $hata, 0, 300));
    }
    return $tamam;
}

/** $tur: 'alindi', 'havale', 'kargoda' (siparis_epostasi ile aynı anlar). Hata siparişi bozmaz. */
function siparis_sms(array $siparis, string $tur): void
{
    if (!sms_acik()) {
        return;
    }
    try {
        $marka = (string) magaza('marka');
        $no = (string) $siparis['no'];
        if ($tur === 'kargoda') {
            $takip = $siparis['takip_no'] !== '' ? ' Takip no: ' . $siparis['takip_no'] . '.' : '';
            $iz = $siparis['takip_adresi'] !== '' ? ' ' . $siparis['takip_adresi'] : '';
            sms_gonder((string) $siparis['telefon'], "{$no} numaralı siparişiniz kargoya verildi." . $takip . $iz . ' ' . $marka);
            return;
        }
        $musteri = $tur === 'havale'
            ? "{$no} numaralı siparişinizi aldık. Ödemeniz ulaşınca hazırlamaya başlarız, banka bilgisi e-postanızda. {$marka}"
            : "Ödemeniz alındı, teşekkürler. {$no} numaralı siparişinizi hazırlıyoruz. {$marka}";
        sms_gonder((string) $siparis['telefon'], $musteri);
        $magazaTel = sms_ayar()['magaza_tel'];
        if ($magazaTel !== '') {
            sms_gonder($magazaTel, 'Yeni sipariş ' . $no . ($tur === 'havale' ? ' (havale bekliyor)' : '') . ': '
                . $siparis['ad_soyad'] . ', ' . fiyat_yaz($siparis['toplam']) . '. ' . site_adresi() . '/yonetim/siparisler?id=' . (int) $siparis['id']);
        }
    } catch (Throwable $h) {
        error_log('Sipariş SMS: ' . $h->getMessage());
    }
}
