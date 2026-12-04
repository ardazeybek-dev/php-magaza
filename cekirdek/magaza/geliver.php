<?php
declare(strict_types=1);

// Geliver kargo pazaryeri. Belge: docs.geliver.io, github.com/GeliverApp/geliver-php.
// Akış: gönderi oluştur → teklifleri göster → seçilen teklifi satın al (etiket + takip no) → durumu yenile.
// Gönderici adresi verilmez; Geliver hesabındaki varsayılan gönderici adresi kullanılır.

final class GeliverHatasi extends RuntimeException
{
}

const GELIVER_ADRES = 'https://api.geliver.io/api/v1';

const IL_PLAKA = [
    'Adana' => 1, 'Adıyaman' => 2, 'Afyonkarahisar' => 3, 'Ağrı' => 4, 'Amasya' => 5, 'Ankara' => 6, 'Antalya' => 7, 'Artvin' => 8,
    'Aydın' => 9, 'Balıkesir' => 10, 'Bilecik' => 11, 'Bingöl' => 12, 'Bitlis' => 13, 'Bolu' => 14, 'Burdur' => 15, 'Bursa' => 16,
    'Çanakkale' => 17, 'Çankırı' => 18, 'Çorum' => 19, 'Denizli' => 20, 'Diyarbakır' => 21, 'Edirne' => 22, 'Elazığ' => 23,
    'Erzincan' => 24, 'Erzurum' => 25, 'Eskişehir' => 26, 'Gaziantep' => 27, 'Giresun' => 28, 'Gümüşhane' => 29, 'Hakkari' => 30,
    'Hatay' => 31, 'Isparta' => 32, 'Mersin' => 33, 'İstanbul' => 34, 'İzmir' => 35, 'Kars' => 36, 'Kastamonu' => 37, 'Kayseri' => 38,
    'Kırklareli' => 39, 'Kırşehir' => 40, 'Kocaeli' => 41, 'Konya' => 42, 'Kütahya' => 43, 'Malatya' => 44, 'Manisa' => 45,
    'Kahramanmaraş' => 46, 'Mardin' => 47, 'Muğla' => 48, 'Muş' => 49, 'Nevşehir' => 50, 'Niğde' => 51, 'Ordu' => 52, 'Rize' => 53,
    'Sakarya' => 54, 'Samsun' => 55, 'Siirt' => 56, 'Sinop' => 57, 'Sivas' => 58, 'Tekirdağ' => 59, 'Tokat' => 60, 'Trabzon' => 61,
    'Tunceli' => 62, 'Şanlıurfa' => 63, 'Uşak' => 64, 'Van' => 65, 'Yozgat' => 66, 'Zonguldak' => 67, 'Aksaray' => 68, 'Bayburt' => 69,
    'Karaman' => 70, 'Kırıkkale' => 71, 'Batman' => 72, 'Şırnak' => 73, 'Bartın' => 74, 'Ardahan' => 75, 'Iğdır' => 76, 'Yalova' => 77,
    'Karabük' => 78, 'Kilis' => 79, 'Osmaniye' => 80, 'Düzce' => 81,
];

function geliver_ayar(): array
{
    $a = AYAR['geliver'] ?? [];
    return ['token' => (string) ($a['token'] ?? ''), 'test' => (bool) ($a['test'] ?? true)];
}

function geliver_acik(): bool
{
    return geliver_ayar()['token'] !== '';
}

/** API çağrısı. Zarfı açar, veriyi döner; hata durumunda kullanıcıya gösterilebilir mesajlı GeliverHatasi. */
function geliver_istek(string $yontem, string $yol, ?array $govde = null): array
{
    $c = curl_init(GELIVER_ADRES . $yol);
    $basliklar = ['Authorization: Bearer ' . geliver_ayar()['token'], 'Accept: application/json'];
    if ($govde !== null) {
        $basliklar[] = 'Content-Type: application/json';
        curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($govde, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt_array($c, [
        CURLOPT_CUSTOMREQUEST => $yontem,
        CURLOPT_HTTPHEADER => $basliklar,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $yanit = curl_exec($c);
    $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    $hata = curl_error($c);
    curl_close($c);
    if ($yanit === false) {
        throw new GeliverHatasi('Geliver\'e bağlanılamadı (' . $hata . '). Biraz sonra yeniden deneyin.');
    }
    $json = json_decode((string) $yanit, true);
    if (!is_array($json)) {
        throw new GeliverHatasi('Geliver beklenmeyen bir yanıt verdi (HTTP ' . $kod . ').');
    }
    if ($kod >= 400 || ($json['result'] ?? true) === false) {
        $mesaj = trim((string) ($json['message'] ?? '') . ' ' . (string) ($json['additionalMessage'] ?? ''));
        error_log('Geliver ' . $yontem . ' ' . $yol . ' HTTP ' . $kod . ': ' . mb_substr((string) $yanit, 0, 500));
        throw new GeliverHatasi('Geliver: ' . ($mesaj !== '' ? $mesaj : 'HTTP ' . $kod));
    }
    return is_array($json['data'] ?? null) ? $json['data'] : $json;
}

/** Desi ve ürün sayısından koli ölçüsü: küp kenarı = ∛(desi × 3000), ağırlık en az 1 kg. */
function geliver_koli(array $siparis, int $adet): array
{
    $desi = (float) $siparis['desi'];
    if ($desi <= 0) {
        $desi = max(1, $adet);
    }
    $kenar = max(10, (int) ceil(($desi * 3000) ** (1 / 3)));
    return ['desi' => $desi, 'kenar' => $kenar, 'kg' => max(1.0, round($desi, 1))];
}

function geliver_telefon(string $tel): string
{
    $rakam = telefon_temiz($tel);
    return '+90' . substr($rakam, -10);
}

/** Sipariş için gönderi oluşturur, geliver_id'yi yazar. Teklifleri hazırlamak birkaç saniye sürer. */
function geliver_gonderi_olustur(array $siparis, ?float $desi = null): string
{
    $adet = array_sum(array_map(static fn ($k) => (int) $k['adet'], siparis_kalemleri((int) $siparis['id'])));
    if ($desi !== null && $desi > 0) {
        $siparis['desi'] = $desi;
    }
    $koli = geliver_koli($siparis, $adet);
    $plaka = IL_PLAKA[$siparis['il']] ?? null;
    if ($plaka === null) {
        throw new GeliverHatasi('Sipariş ili tanınmadı: ' . $siparis['il']);
    }
    $govde = [
        'recipientAddress' => [
            'name' => $siparis['ad_soyad'],
            'email' => $siparis['eposta'],
            'phone' => geliver_telefon($siparis['telefon']),
            'address1' => $siparis['adres'],
            'countryCode' => 'TR',
            'cityName' => $siparis['il'],
            'cityCode' => (string) $plaka,
            'districtName' => $siparis['ilce'],
        ],
        'length' => (string) $koli['kenar'], 'width' => (string) $koli['kenar'], 'height' => (string) $koli['kenar'], 'distanceUnit' => 'cm',
        'weight' => (string) $koli['kg'], 'massUnit' => 'kg',
        'order' => [
            'orderNumber' => $siparis['no'],
            'sourceIdentifier' => site_adresi(),
            'sourceCode' => 'API',
            'totalAmount' => number_format((float) $siparis['toplam'], 2, '.', ''),
            'totalAmountCurrency' => 'TRY',
        ],
    ];
    if (geliver_ayar()['test']) {
        $govde['test'] = true;
    }
    $g = geliver_istek('POST', '/shipments', $govde);
    $id = (string) ($g['id'] ?? '');
    if ($id === '') {
        throw new GeliverHatasi('Geliver gönderi numarası dönmedi.');
    }
    vt()->prepare('UPDATE siparisler SET geliver_id = ? WHERE id = ?')->execute([$id, (int) $siparis['id']]);
    olay_yaz('kargo', $siparis['no'] . ' Geliver gönderisi açıldı' . (geliver_ayar()['test'] ? ' (test)' : ''));
    return $id;
}

function geliver_gonderi(string $id): array
{
    return geliver_istek('GET', '/shipments/' . rawurlencode($id));
}

/** Gönderinin teklifleri, ucuzdan pahalıya. Hazır değilse boş liste ve tamamlanma yüzdesi. */
function geliver_teklifler(array $gonderi): array
{
    $t = $gonderi['offers'] ?? [];
    $liste = [];
    foreach ((array) ($t['list'] ?? []) as $o) {
        if (!is_array($o) || empty($o['id'])) {
            continue;
        }
        $liste[] = [
            'id' => (string) $o['id'],
            'firma' => (string) ($o['providerAccountName'] ?? '') !== '' ? (string) $o['providerAccountName'] : (string) ($o['providerCode'] ?? ''),
            'hizmet' => (string) ($o['providerServiceCode'] ?? ''),
            'tutar' => (float) ($o['totalAmount'] ?? $o['amount'] ?? 0),
            'sure' => (string) ($o['averageEstimatedTimeHumanReadible'] ?? ''),
        ];
    }
    if ($liste === [] && !empty($t['cheapest']['id'])) {
        $o = $t['cheapest'];
        $liste[] = ['id' => (string) $o['id'], 'firma' => (string) ($o['providerCode'] ?? ''), 'hizmet' => (string) ($o['providerServiceCode'] ?? ''),
            'tutar' => (float) ($o['totalAmount'] ?? 0), 'sure' => (string) ($o['averageEstimatedTimeHumanReadible'] ?? '')];
    }
    usort($liste, static fn ($a, $b) => $a['tutar'] <=> $b['tutar']);
    return ['liste' => $liste, 'yuzde' => (int) ($t['percentageCompleted'] ?? 0)];
}

/** Teklifi satın alır: etiket, takip no siparişe yazılır, durum "kargoda" olur, müşteriye e-posta gider. */
function geliver_satin_al(array $siparis, string $teklifId): void
{
    $islem = geliver_istek('POST', '/transactions', ['offerID' => $teklifId]);
    $g = is_array($islem['shipment'] ?? null) ? $islem['shipment'] : [];
    if ($g === []) {
        $g = geliver_gonderi($siparis['geliver_id']);
    }
    geliver_siparise_yaz((int) $siparis['id'], $g);
    siparis_durum_yaz((int) $siparis['id'], 'kargoda');
    olay_yaz('kargo', $siparis['no'] . ' kargo etiketi alındı');
    $guncel = siparis_bul((int) $siparis['id']);
    if ($guncel !== null) {
        siparis_epostasi($guncel, 'kargoda');
    }
}

function geliver_siparise_yaz(int $id, array $g): void
{
    $firma = (string) ($g['acceptedOffer']['providerAccountName'] ?? '') ?: (string) ($g['providerCode'] ?? $g['acceptedOffer']['providerCode'] ?? '');
    vt()->prepare("UPDATE siparisler SET
        kargo_firma = IF(? <> '', ?, kargo_firma), takip_no = IF(? <> '', ?, takip_no),
        takip_adresi = IF(? <> '', ?, takip_adresi), etiket_adresi = IF(? <> '', ?, etiket_adresi) WHERE id = ?")->execute([
        $firma, mb_substr($firma, 0, 60),
        (string) ($g['trackingNumber'] ?? $g['barcode'] ?? ''), mb_substr((string) ($g['trackingNumber'] ?? $g['barcode'] ?? ''), 0, 60),
        (string) ($g['trackingUrl'] ?? ''), mb_substr((string) ($g['trackingUrl'] ?? ''), 0, 300),
        (string) ($g['labelURL'] ?? ''), mb_substr((string) ($g['labelURL'] ?? ''), 0, 300),
        $id,
    ]);
}

/** Kargo durumunu Geliver'den okur; teslim edildiyse siparişi "teslim" yapar. Dönen: okunabilir durum metni. */
function geliver_durum_yenile(array $siparis): string
{
    $g = geliver_gonderi($siparis['geliver_id']);
    geliver_siparise_yaz((int) $siparis['id'], $g);
    $kod = (string) ($g['trackingStatus']['trackingStatusCode'] ?? '');
    $ayrinti = (string) ($g['trackingStatus']['statusDetails'] ?? '');
    if (strtoupper($kod) === 'DELIVERED' && $siparis['durum'] === 'kargoda') {
        siparis_durum_yaz((int) $siparis['id'], 'teslim');
        olay_yaz('kargo', $siparis['no'] . ' teslim edildi');
    }
    return trim(geliver_durum_adi($kod) . ($ayrinti !== '' ? ': ' . $ayrinti : ''));
}

function geliver_durum_adi(string $kod): string
{
    return [
        'PRE_TRANSIT' => 'Kargoya verilmeyi bekliyor', 'TRANSIT' => 'Yolda', 'DELIVERED' => 'Teslim edildi',
        'RETURNED' => 'İade edildi', 'FAILURE' => 'Teslim edilemedi', 'UNKNOWN' => 'Bilinmiyor',
    ][strtoupper($kod)] ?? ($kod !== '' ? $kod : 'Henüz bilgi yok');
}

/** Etiket alınmamış gönderiyi Geliver'de iptal eder ve siparişten ayırır. */
function geliver_iptal(array $siparis): void
{
    if ($siparis['geliver_id'] !== '') {
        try {
            geliver_istek('DELETE', '/shipments/' . rawurlencode($siparis['geliver_id']));
        } catch (GeliverHatasi $h) {
            error_log('Geliver iptal: ' . $h->getMessage());
        }
    }
    vt()->prepare("UPDATE siparisler SET geliver_id = '' WHERE id = ? AND etiket_adresi = ''")->execute([(int) $siparis['id']]);
}
