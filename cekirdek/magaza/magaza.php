<?php
declare(strict_types=1);

// Mağaza çekirdeği: site ayarı, ürün, sepet, kargo, sipariş, üye.
// Site farkları SITE_KOK/magaza-ayar.php içindedir; değişebilen tutarlar panelden (ayarlar tablosu).

const SEPET_EN_FAZLA_ADET = 99;
const SIPARIS_DURUMLARI = [
    'odeme_bekliyor' => 'Ödeme bekleniyor',
    'odendi'         => 'Ödendi',
    'hazirlaniyor'   => 'Hazırlanıyor',
    'kargoda'        => 'Kargoda',
    'teslim'         => 'Teslim edildi',
    'iptal'          => 'İptal edildi',
    'iade'           => 'İade edildi',
];

function magaza(?string $anahtar = null)
{
    static $ayar = null;
    $ayar ??= require SITE_KOK . '/magaza-ayar.php';
    return $anahtar === null ? $ayar : ($ayar[$anahtar] ?? null);
}

function horeca_acik(): bool
{
    return (bool) magaza('horeca');
}

/** Panelden değişen sayısal ayar; boşsa site varsayılanı. */
function magaza_tutar(string $anahtar): float
{
    $deger = ayar($anahtar);
    if ($deger !== '' && is_numeric($deger)) {
        return (float) $deger;
    }
    return (float) (magaza('varsayilan')[$anahtar] ?? 0);
}

// ---------- Ürün ----------

/** Ürünün satış fiyatı: indirimliyse o. */
function urun_fiyati(array $u): ?float
{
    return $u['fiyat'] === null ? null : (float) $u['fiyat'];
}

function urun_satilabilir(array $u): bool
{
    return (int) $u['aktif'] === 1 && $u['satis'] === 'perakende' && $u['fiyat'] !== null
        && ($u['stok'] === null || (int) $u['stok'] > 0);
}

function urun_bul_slug(string $slug): ?array
{
    $s = vt()->prepare('SELECT * FROM urunler WHERE slug = ? AND aktif = 1');
    $s->execute([$slug]);
    return $s->fetch() ?: null;
}

function urun_gorselleri(int $urunId): array
{
    $s = vt()->prepare('SELECT gorsel FROM urun_gorselleri WHERE urun_id = ? ORDER BY sira, id');
    $s->execute([$urunId]);
    return $s->fetchAll(PDO::FETCH_COLUMN);
}

/** Liste için ilk görseller: [urun_id => gorsel] */
function kapak_gorselleri(array $urunIdleri): array
{
    $idler = array_values(array_unique(array_map('intval', $urunIdleri)));
    if ($idler === []) {
        return [];
    }
    $yer = implode(',', array_fill(0, count($idler), '?'));
    $s = vt()->prepare("SELECT g.urun_id, g.gorsel FROM urun_gorselleri g
        JOIN (SELECT urun_id, MIN(sira * 1000000 + id) AS ilk FROM urun_gorselleri WHERE urun_id IN ($yer) GROUP BY urun_id) k
          ON k.urun_id = g.urun_id AND g.sira * 1000000 + g.id = k.ilk");
    $s->execute($idler);
    return $s->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Vitrin listesi. $kosul: kategori_id, arama, satis, one_cikan */
function urun_listesi(array $kosul = [], int $sinir = 200): array
{
    $sql = 'SELECT u.* FROM urunler u LEFT JOIN kategoriler k ON k.id = u.kategori_id WHERE u.aktif = 1 AND (k.id IS NULL OR k.aktif = 1)';
    $deger = [];
    $sql .= ' AND u.satis = ?';
    $deger[] = $kosul['satis'] ?? 'perakende';
    if (!empty($kosul['kategori'])) {
        $sql .= ' AND (u.kategori_id = ? OR k.ust_id = ?)';
        $deger[] = (int) $kosul['kategori'];
        $deger[] = (int) $kosul['kategori'];
    }
    if (!empty($kosul['arama'])) {
        $sql .= ' AND (u.ad LIKE ? OR u.kisa LIKE ?)';
        $kalip = '%' . addcslashes((string) $kosul['arama'], '%_\\') . '%';
        $deger[] = $kalip;
        $deger[] = $kalip;
    }
    if (!empty($kosul['one_cikan'])) {
        $sql .= ' AND u.one_cikan = 1';
    }
    $sql .= ' ORDER BY u.sira, u.id LIMIT ' . max(1, $sinir);
    $s = vt()->prepare($sql);
    $s->execute($deger);
    return $s->fetchAll();
}

/** Aktif kategoriler, ağaç: [[kategori, altlar[]], ...] yalnız ürünü olanlar */
function kategori_agaci(string $satis = 'perakende'): array
{
    $s = vt()->prepare('SELECT k.*, (SELECT COUNT(*) FROM urunler u WHERE u.kategori_id = k.id AND u.aktif = 1 AND u.satis = ?) AS adet
        FROM kategoriler k WHERE k.aktif = 1 ORDER BY k.sira, k.id');
    $s->execute([$satis]);
    $tum = $s->fetchAll();
    $agac = [];
    foreach ($tum as $k) {
        if ($k['ust_id'] === null) {
            $agac[(int) $k['id']] = $k + ['altlar' => [], 'toplam' => (int) $k['adet']];
        }
    }
    foreach ($tum as $k) {
        if ($k['ust_id'] !== null && isset($agac[(int) $k['ust_id']]) && (int) $k['adet'] > 0) {
            $agac[(int) $k['ust_id']]['altlar'][] = $k;
            $agac[(int) $k['ust_id']]['toplam'] += (int) $k['adet'];
        }
    }
    return array_values(array_filter($agac, static fn ($k) => $k['toplam'] > 0));
}

// ---------- Sepet (oturumda: [urun_id => adet]) ----------

function sepet_ham(): array
{
    oturum_baslat();
    $sepet = $_SESSION['sepet'] ?? [];
    return is_array($sepet) ? $sepet : [];
}

function sepet_ekle(int $urunId, int $adet): void
{
    oturum_baslat();
    $sepet = sepet_ham();
    $sepet[$urunId] = min(SEPET_EN_FAZLA_ADET, max(1, ($sepet[$urunId] ?? 0) + $adet));
    $_SESSION['sepet'] = $sepet;
}

function sepet_adet_yaz(int $urunId, int $adet): void
{
    oturum_baslat();
    $sepet = sepet_ham();
    if ($adet <= 0) {
        unset($sepet[$urunId]);
    } else {
        $sepet[$urunId] = min(SEPET_EN_FAZLA_ADET, $adet);
    }
    $_SESSION['sepet'] = $sepet;
}

function sepet_bosalt(): void
{
    oturum_baslat();
    $_SESSION['sepet'] = [];
}

function sepet_urun_sayisi(): int
{
    return array_sum(array_map('intval', sepet_ham()));
}

/**
 * Sepeti veritabanındaki güncel fiyatla hesaplar. Satılamayan ürünler sepetten düşer.
 * Dönen: ['kalemler' => [...], 'ara_toplam', 'desi', 'kargo', 'toplam', 'bedava_kalan', 'dusenler' => [ad...], 'azalanlar' => ['ad' => kalan adet]]
 */
function sepet_hesapla(): array
{
    $ham = sepet_ham();
    $kalemler = [];
    $dusenler = [];
    $azalanlar = [];
    if ($ham !== []) {
        $idler = array_map('intval', array_keys($ham));
        $yer = implode(',', array_fill(0, count($idler), '?'));
        $s = vt()->prepare("SELECT * FROM urunler WHERE id IN ($yer)");
        $s->execute($idler);
        $urunler = [];
        foreach ($s->fetchAll() as $u) {
            $urunler[(int) $u['id']] = $u;
        }
        $kapak = kapak_gorselleri($idler);
        foreach ($ham as $id => $adet) {
            $u = $urunler[(int) $id] ?? null;
            if ($u === null || !urun_satilabilir($u)) {
                if ($u !== null) {
                    $dusenler[] = $u['ad'];
                }
                sepet_adet_yaz((int) $id, 0);
                continue;
            }
            $adet = (int) $adet;
            if ($u['stok'] !== null && $adet > (int) $u['stok']) {
                $adet = (int) $u['stok'];
                $azalanlar[$u['ad']] = $adet;
                sepet_adet_yaz((int) $id, $adet);
            }
            $fiyat = (float) urun_fiyati($u);
            $kalemler[] = [
                'urun' => $u, 'adet' => $adet, 'birim' => $fiyat, 'tutar' => round($fiyat * $adet, 2),
                'desi' => (float) $u['desi'] * $adet, 'gorsel' => $kapak[(int) $id] ?? null,
            ];
        }
    }
    $ara = round(array_sum(array_column($kalemler, 'tutar')), 2);
    $desi = round(array_sum(array_column($kalemler, 'desi')), 2);
    $kargo = $kalemler === [] ? 0.0 : kargo_ucreti($ara, $desi);
    $esik = magaza_tutar('kargo_esik');
    return [
        'kalemler' => $kalemler, 'ara_toplam' => $ara, 'desi' => $desi, 'kargo' => $kargo,
        'toplam' => round($ara + $kargo, 2),
        'bedava_kalan' => ($esik > 0 && $ara < $esik) ? round($esik - $ara, 2) : 0.0,
        'dusenler' => $dusenler, 'azalanlar' => $azalanlar,
    ];
}

/** Hesaplanırken sepette değişen varsa müşteriye söylenecek cümle, yoksa boş metin. */
function sepet_uyarisi(array $hesap): string
{
    $cumle = [];
    if ($hesap['dusenler'] !== []) {
        $cumle[] = 'Satıştan kalkan ürünler sepetinizden çıkarıldı: ' . implode(', ', $hesap['dusenler']) . '.';
    }
    foreach ($hesap['azalanlar'] as $ad => $kalan) {
        $cumle[] = $ad . ': stokta ' . $kalan . ' adet kaldı, sepetinizdeki adet buna indirildi.';
    }
    return implode(' ', $cumle);
}

/**
 * Müşterinin gördüğü sipariş özetinin izi. Ödeme formuyla gidip gelir: arada fiyat, stok, kargo ya da
 * başka sekmede sepet değiştiyse iz tutmaz ve onaylanmamış içerikle sipariş yazılmaz.
 */
function sepet_izi(array $hesap): string
{
    $satirlar = array_map(static fn (array $k): array => [(int) $k['urun']['id'], (int) $k['adet'], number_format($k['birim'], 2, '.', '')], $hesap['kalemler']);
    return substr(hash('sha256', json_encode([$satirlar, number_format($hesap['kargo'], 2, '.', '')], JSON_THROW_ON_ERROR)), 0, 16);
}

// ---------- Kargo ----------

/** Sabit: eşik altı sabit ücret. Desi: toplam desinin düştüğü kademe; son kademeden sonrası desi başına ek. */
function kargo_ucreti(float $araToplam, float $desi): float
{
    $esik = magaza_tutar('kargo_esik');
    if ($esik > 0 && $araToplam >= $esik) {
        return 0.0;
    }
    if (magaza('kargo') !== 'desi') {
        return round(magaza_tutar('kargo_ucret'), 2);
    }
    $kademeler = kargo_kademeleri();
    if ($kademeler === []) {
        return round(magaza_tutar('kargo_ucret'), 2);
    }
    foreach ($kademeler as $k) {
        if ($desi <= (float) $k['desi_ust']) {
            return round((float) $k['ucret'], 2);
        }
    }
    $son = end($kademeler);
    $fazla = (int) ceil($desi - (float) $son['desi_ust']);
    return round((float) $son['ucret'] + $fazla * magaza_tutar('kargo_ek_desi'), 2);
}

function kargo_kademeleri(): array
{
    return vt()->query('SELECT * FROM kargo_kademeleri ORDER BY desi_ust')->fetchAll();
}

// ---------- Sipariş ----------

function siparis_no_uret(): string
{
    $harf = 'ABCDEFGHJKLMNPRSTUVYZ23456789';
    for ($i = 0; $i < 10; $i++) {
        $no = magaza('siparis_on_ek') . date('ymd');
        for ($j = 0; $j < 5; $j++) {
            $no .= $harf[random_int(0, strlen($harf) - 1)];
        }
        $s = vt()->prepare('SELECT 1 FROM siparisler WHERE no = ?');
        $s->execute([$no]);
        if (!$s->fetchColumn()) {
            return $no;
        }
    }
    throw new RuntimeException('Sipariş numarası üretilemedi');
}

/** Sepetten sipariş yazar, stok düşmez (ödeme onayında düşer). Dönen: sipariş satırı */
function siparis_olustur(array $sepet, array $bilgi, string $odeme): array
{
    if ($sepet['kalemler'] === []) {
        throw new RuntimeException('Sepet boş');
    }
    $vt = vt();
    $vt->beginTransaction();
    try {
        $no = siparis_no_uret();
        $erisim = bin2hex(random_bytes(16));
        $s = $vt->prepare('INSERT INTO siparisler (no, erisim, uye_id, odeme, ad_soyad, eposta, telefon, il, ilce, adres,
            fatura_tur, fatura_ad, tc_no, vergi_dairesi, vergi_no, fatura_adres, musteri_notu, ara_toplam, kargo, toplam, desi, ip)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $s->execute([
            $no, $erisim, uye_id(), $odeme, $bilgi['ad_soyad'], $bilgi['eposta'], $bilgi['telefon'], $bilgi['il'], $bilgi['ilce'], $bilgi['adres'],
            $bilgi['fatura_tur'], $bilgi['fatura_ad'], $bilgi['tc_no'], $bilgi['vergi_dairesi'], $bilgi['vergi_no'], $bilgi['fatura_adres'],
            $bilgi['musteri_notu'], $sepet['ara_toplam'], $sepet['kargo'], $sepet['toplam'], $sepet['desi'], istemci_ip(),
        ]);
        $id = (int) $vt->lastInsertId();
        $k = $vt->prepare('INSERT INTO siparis_kalemleri (siparis_id, urun_id, ad, kod, birim_fiyat, adet, desi) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($sepet['kalemler'] as $kalem) {
            $u = $kalem['urun'];
            $k->execute([$id, (int) $u['id'], $u['ad'], (string) ($u['kod'] ?? ''), $kalem['birim'], $kalem['adet'], (float) $u['desi']]);
        }
        $vt->commit();
    } catch (Throwable $h) {
        $vt->rollBack();
        throw $h;
    }
    return siparis_bul($id);
}

function siparis_bul(int $id): ?array
{
    $s = vt()->prepare('SELECT * FROM siparisler WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function siparis_bul_no(string $no): ?array
{
    $s = vt()->prepare('SELECT * FROM siparisler WHERE no = ?');
    $s->execute([$no]);
    return $s->fetch() ?: null;
}

function siparis_kalemleri(int $siparisId): array
{
    $s = vt()->prepare('SELECT * FROM siparis_kalemleri WHERE siparis_id = ? ORDER BY id');
    $s->execute([$siparisId]);
    return $s->fetchAll();
}

/**
 * Ödeme onayı: yalnız "ödeme bekleniyor" durumundaki siparişi bir kez ödendi yapar ve stok düşer.
 * Tekrarlanan bildirimde false döner, hiçbir şey değişmez.
 */
function siparis_odendi(int $id, string $kayit): bool
{
    $vt = vt();
    $vt->beginTransaction();
    try {
        $s = $vt->prepare("UPDATE siparisler SET durum = 'odendi', odeme_zamani = NOW(), odeme_kayit = ? WHERE id = ? AND durum = 'odeme_bekliyor'");
        $s->execute([mb_substr($kayit, 0, 300), $id]);
        if ($s->rowCount() !== 1) {
            $vt->rollBack();
            return false;
        }
        // Satırlar kilitlenir: aynı ürünü aynı anda ödeyen iki müşteriden ikincisi güncel stoğu görür.
        $e = $vt->prepare('SELECT k.ad, SUM(k.adet) AS adet, u.stok FROM siparis_kalemleri k JOIN urunler u ON u.id = k.urun_id
            WHERE k.siparis_id = ? AND u.stok IS NOT NULL GROUP BY u.id, k.ad, u.stok ORDER BY u.id FOR UPDATE');
        $e->execute([$id]);
        $eksikler = array_filter($e->fetchAll(), static fn (array $k): bool => (int) $k['adet'] > (int) $k['stok']);
        $vt->prepare('UPDATE urunler u JOIN siparis_kalemleri k ON k.urun_id = u.id
            SET u.stok = IF(u.stok > k.adet, u.stok - k.adet, 0) WHERE k.siparis_id = ? AND u.stok IS NOT NULL')->execute([$id]);
        $vt->commit();
    } catch (Throwable $h) {
        $vt->rollBack();
        throw $h;
    }
    olay_yaz('odeme', "Sipariş #{$id} ödendi");
    $siparis = siparis_bul($id);
    if ($siparis !== null) {
        siparis_epostasi($siparis, 'alindi');
        if ($eksikler !== []) {
            // Sepetteki ürün ödeme bitene kadar başkasına satılmış: para alındı, ürün yetmiyor.
            $liste = implode(', ', array_map(static fn (array $k): string => "{$k['ad']} ({$k['adet']} istendi, {$k['stok']} vardı)", $eksikler));
            magaza_uyar('Stok yetmedi', $siparis['no'] . ' numaralı sipariş ödendi ama stok yetmiyor: ' . $liste . '. Müşteriye haber verin.');
        }
    }
    return true;
}

function siparis_durum_yaz(int $id, string $durum): void
{
    if (!isset(SIPARIS_DURUMLARI[$durum])) {
        throw new InvalidArgumentException('Geçersiz durum');
    }
    vt()->prepare('UPDATE siparisler SET durum = ? WHERE id = ?')->execute([$durum, $id]);
}

/** Mağaza sahibinin bilmesi gereken ödeme sorunu: olay kaydı, e-posta ve (açıksa) SMS. Hata fırlatmaz. */
function magaza_uyar(string $konu, string $metin): void
{
    try {
        olay_yaz('uyari', $konu . ': ' . $metin);
    } catch (Throwable $h) {
        error_log('Uyarı kaydı: ' . $h->getMessage());
    }
    try {
        $eposta = firma_bilgisi('eposta');
        if ($eposta !== '') {
            eposta_gonder($eposta, $konu, $metin . "

Panelde Siparişler ekranından kontrol edin: " . site_adresi() . '/yonetim/siparisler');
        }
        $tel = sms_ayar()['magaza_tel'];
        if ($tel !== '' && sms_acik()) {
            sms_gonder($tel, mb_substr($konu . ': ' . $metin, 0, 300));
        }
    } catch (Throwable $h) {
        error_log('Mağaza uyarısı gönderilemedi: ' . $h->getMessage());
    }
}

function olay_yaz(string $tur, string $ozet): void
{
    vt()->prepare('INSERT INTO olaylar (tur, ozet) VALUES (?, ?)')->execute([$tur, mb_substr($ozet, 0, 500)]);
}

// ---------- Üye ----------

function uye_id(): ?int
{
    oturum_baslat();
    $id = $_SESSION['uye_id'] ?? null;
    return is_int($id) ? $id : null;
}

function uye(): ?array
{
    static $onbellek = [];
    $id = uye_id();
    if ($id === null) {
        return null;
    }
    if (!array_key_exists($id, $onbellek)) {
        $s = vt()->prepare('SELECT * FROM uyeler WHERE id = ?');
        $s->execute([$id]);
        $onbellek[$id] = $s->fetch() ?: null;
        if ($onbellek[$id] === null || !hash_equals((string) ($_SESSION['uye_iz'] ?? ''), parola_izi($onbellek[$id]['parola_ozeti']))) {
            unset($_SESSION['uye_id'], $_SESSION['uye_iz']);
            $onbellek[$id] = null;
        }
    }
    return $onbellek[$id];
}

function horeca_onayli(): bool
{
    $u = uye();
    return $u !== null && $u['tur'] === 'kurumsal' && $u['horeca'] === 'onayli';
}

function uye_oturum_ac(array $uye): void
{
    oturum_baslat();
    session_regenerate_id(true);
    $_SESSION['uye_id'] = (int) $uye['id'];
    $_SESSION['uye_iz'] = parola_izi($uye['parola_ozeti']);
    vt()->prepare('UPDATE uyeler SET son_giris = NOW() WHERE id = ?')->execute([(int) $uye['id']]);
}

/** Başarılıysa üye satırı, değilse null. Deneme sınırı panel girişiyle aynı tabloyu kullanır. */
function uye_giris(string $eposta, string $parola): ?array
{
    $ip = istemci_ip();
    if (giris_engelli_mi($ip)) {
        return null;
    }
    $s = vt()->prepare('SELECT * FROM uyeler WHERE eposta = ?');
    $s->execute([mb_strtolower(trim($eposta))]);
    $uye = $s->fetch();
    // Üye yoksa da aynı süreyi harca, yoksa yanıt süresi hangi e-postanın üye olduğunu söyler.
    $dogru = password_verify($parola, $uye['parola_ozeti'] ?? bos_parola_ozeti());
    if (!$uye || !$dogru) {
        giris_hatasi_kaydet($ip);
        return null;
    }
    if (password_needs_rehash($uye['parola_ozeti'], PASSWORD_DEFAULT)) {
        $uye['parola_ozeti'] = password_hash($parola, PASSWORD_DEFAULT);
        vt()->prepare('UPDATE uyeler SET parola_ozeti = ? WHERE id = ?')->execute([$uye['parola_ozeti'], (int) $uye['id']]);
    }
    uye_oturum_ac($uye);
    return $uye;
}

function uye_cikis(): void
{
    oturum_baslat();
    unset($_SESSION['uye_id'], $_SESSION['uye_iz']);
    session_regenerate_id(true);
}

// ---------- Form yardımcıları ----------

function telefon_temiz(string $tel): string
{
    $rakam = (string) preg_replace('/\D+/', '', $tel);
    if (str_starts_with($rakam, '90') && strlen($rakam) === 12) {
        $rakam = substr($rakam, 2);
    }
    if (strlen($rakam) === 10) {
        $rakam = '0' . $rakam;
    }
    return $rakam;
}

function telefon_gecerli(string $tel): bool
{
    return (bool) preg_match('/^0[2-5]\d{9}$/', telefon_temiz($tel));
}

function eposta_gecerli(string $eposta): bool
{
    return mb_strlen($eposta) <= 190 && filter_var($eposta, FILTER_VALIDATE_EMAIL) !== false;
}

/** T.C. kimlik no algoritma denetimi */
function tc_gecerli(string $tc): bool
{
    if (!preg_match('/^[1-9]\d{10}$/', $tc)) {
        return false;
    }
    $r = array_map('intval', str_split($tc));
    $tek = $r[0] + $r[2] + $r[4] + $r[6] + $r[8];
    $cift = $r[1] + $r[3] + $r[5] + $r[7];
    return (($tek * 7 - $cift) % 10 + 10) % 10 === $r[9] && array_sum(array_slice($r, 0, 10)) % 10 === $r[10];
}

function vergi_no_gecerli(string $no): bool
{
    return (bool) preg_match('/^\d{10}$/', $no) || tc_gecerli($no);
}

const ILLER = ['Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Aksaray', 'Amasya', 'Ankara', 'Antalya', 'Ardahan', 'Artvin', 'Aydın',
    'Balıkesir', 'Bartın', 'Batman', 'Bayburt', 'Bilecik', 'Bingöl', 'Bitlis', 'Bolu', 'Burdur', 'Bursa', 'Çanakkale', 'Çankırı',
    'Çorum', 'Denizli', 'Diyarbakır', 'Düzce', 'Edirne', 'Elazığ', 'Erzincan', 'Erzurum', 'Eskişehir', 'Gaziantep', 'Giresun',
    'Gümüşhane', 'Hakkari', 'Hatay', 'Iğdır', 'Isparta', 'İstanbul', 'İzmir', 'Kahramanmaraş', 'Karabük', 'Karaman', 'Kars',
    'Kastamonu', 'Kayseri', 'Kilis', 'Kırıkkale', 'Kırklareli', 'Kırşehir', 'Kocaeli', 'Konya', 'Kütahya', 'Malatya', 'Manisa',
    'Mardin', 'Mersin', 'Muğla', 'Muş', 'Nevşehir', 'Niğde', 'Ordu', 'Osmaniye', 'Rize', 'Sakarya', 'Samsun', 'Şanlıurfa', 'Siirt',
    'Sinop', 'Şırnak', 'Sivas', 'Tekirdağ', 'Tokat', 'Trabzon', 'Tunceli', 'Uşak', 'Van', 'Yalova', 'Yozgat', 'Zonguldak'];

// ---------- Vitrin yardımcıları ----------

/** Vitrin formlarının ilk satırı: panel denetiminden farklı olarak müşteriyi aynı sayfaya geri yollar. */
function vitrin_post_kontrol(string $geri): void
{
    oturum_baslat();
    if (!post_duz_mu()) {
        hata_sayfasi(400, 'Geçersiz istek', 'Bu istek işlenemedi. Sayfayı yenileyip yeniden deneyin.');
    }
    if (!csrf_gecerli()) {
        bildirim('Sayfanın süresi dolmuş, işlem yapılmadı. Lütfen yeniden deneyin.', 'hata');
        yonlendir($geri);
    }
}

/** Ürünü bu ziyaretçi görebilir mi? HORECA ürünleri yalnız onaylı kurumsal üyeye açıktır. */
function urun_gorunur(array $u): bool
{
    if ((int) $u['aktif'] !== 1) {
        return false;
    }
    return $u['satis'] === 'perakende' || (horeca_acik() && horeca_onayli());
}

/** Aynı ürünün diğer gramajları (grup adı ortak). XML ürünlerinde grup boştur. */
function urun_kardesleri(array $u): array
{
    if ($u['grup'] === '') {
        return [];
    }
    $s = vt()->prepare('SELECT * FROM urunler WHERE grup = ? AND satis = ? AND aktif = 1 ORDER BY sira, id');
    $s->execute([$u['grup'], $u['satis']]);
    $liste = $s->fetchAll();
    return count($liste) > 1 ? $liste : [];
}

/** Ürünler gruplanmış hâlde: [grup => [ürün, ...]], grup adı boşsa ürün adı kullanılır. */
function urun_gruplari(array $urunler): array
{
    $gruplar = [];
    foreach ($urunler as $u) {
        $gruplar[$u['grup'] !== '' ? $u['grup'] : $u['ad']][] = $u;
    }
    return $gruplar;
}

/** PayTR e-postada Türkçe harf kabul etmez. */
function eposta_odeme_uygun(string $eposta): bool
{
    return eposta_gecerli($eposta) && preg_match('/^[\x21-\x7e]+$/', $eposta) === 1;
}

function firma_bilgisi(string $alan): string
{
    $varsayilan = [
        'firma_unvan' => 'Kavanoz Dükkânı Gıda Ltd. Şti.',
        'adres'       => 'Örnek Mah. Deneme Sok. No:1, Kadıköy, İstanbul',
        'telefon'     => '0 212 555 00 00',
        'eposta'      => 'info@example.com',
    ];
    return ayar($alan, $varsayilan[$alan] ?? '');
}

/** Yasal metindeki yer tutucuları panelde girilen firma bilgileriyle doldurur. */
function yasal_doldur(string $metin): string
{
    $vergi = trim(ayar('vergi_dairesi') . ' ' . ayar('vergi_no'));
    return strtr($metin, [
        '{FIRMA}'   => firma_bilgisi('firma_unvan'),
        '{MARKA}'   => (string) magaza('marka'),
        '{ADRES}'   => firma_bilgisi('adres'),
        '{TELEFON}' => firma_bilgisi('telefon'),
        '{EPOSTA}'  => firma_bilgisi('eposta'),
        '{VERGI}'   => $vergi !== '' ? $vergi : '(vergi bilgisi eklenecek)',
        '{SITE}'    => site_adresi(),
        '{ESIK}'    => fiyat_yaz(magaza_tutar('kargo_esik')),
    ]);
}

function sayfa_kaydi(string $slug): ?array
{
    $s = vt()->prepare('SELECT * FROM sayfalar WHERE slug = ?');
    $s->execute([$slug]);
    return $s->fetch() ?: null;
}

const YASAL_SAYFALAR = [
    'mesafeli-satis-sozlesmesi' => 'Mesafeli satış sözleşmesi',
    'on-bilgilendirme-formu'    => 'Ön bilgilendirme formu',
    'iade-ve-degisim'           => 'İade ve değişim',
    'gizlilik-politikasi'       => 'Gizlilik politikası',
    'kvkk-aydinlatma-metni'     => 'KVKK aydınlatma metni',
];

/** Havale bilgisi girildiyse havale/EFT ödeme seçeneği açılır. */
function havale_acik(): bool
{
    return trim(ayar('iban')) !== '';
}

/** Panele düşecek yeni (ödenmiş ya da havale bekleyen, işlenmemiş) sipariş sayısı. */
function yeni_siparis_sayisi(): int
{
    return (int) vt()->query("SELECT COUNT(*) FROM siparisler WHERE durum = 'odendi' OR (durum = 'odeme_bekliyor' AND odeme = 'havale')")->fetchColumn();
}

require __DIR__ . '/paytr.php';
require __DIR__ . '/geliver.php';
require __DIR__ . '/eposta.php';
require __DIR__ . '/sms.php';
require __DIR__ . '/xml.php';
