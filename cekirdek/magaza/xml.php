<?php
declare(strict_types=1);

// Kaynak sitenin (softtr) ürün XML'ini mağazaya eşitler. Ürün koda göre eşleşir; ad, fiyat, stok,
// açıklama ve kategori her seferinde yeniden yazılır. Görseller yalnız resim listesi değişince iner.

const XML_EN_COK_GORSEL = 8;
const XML_GORSEL_EN_BUYUK = 15728640;

/** Açıklamada kalan etiketler. Öznitelikler (style, class, on*) hep silinir. */
const XML_IZINLI_ETIKET = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'h3', 'h4', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'blockquote'];
const XML_ETIKET_DONUSUM = ['b' => 'strong', 'i' => 'em', 'h1' => 'h3', 'h2' => 'h3', 'h5' => 'h4', 'h6' => 'h4', 'div' => 'p', 'section' => 'p'];

/** Satıcı HTML'ini izinli etiketlere indirir. Kaydederken ve basarken kullanılır. */
function xml_html_temizle(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $belge = new DOMDocument();
    $eski = libxml_use_internal_errors(true);
    $belge->loadHTML('<?xml encoding="utf-8"?><div id="kok">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($eski);
    $kok = $belge->getElementById('kok');
    if ($kok === null) {
        return e(strip_tags($html));
    }
    $cikti = xml_dugum_yaz($kok);
    // Boş paragrafları ve art arda satır sonlarını at.
    $cikti = (string) preg_replace('~<(p|h3|h4|li|strong|em)>(\s|&nbsp;|\x{00A0}|<br>)*</\1>~u', '', $cikti);
    $cikti = (string) preg_replace('~(<br>\s*){2,}~', '<br>', $cikti);
    return trim($cikti);
}

function xml_dugum_yaz(DOMNode $dugum): string
{
    $cikti = '';
    foreach ($dugum->childNodes as $c) {
        if ($c instanceof DOMText) {
            $cikti .= htmlspecialchars(str_replace("\u{00A0}", ' ', $c->nodeValue ?? ''), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
            continue;
        }
        if (!$c instanceof DOMElement) {
            continue;
        }
        $ad = strtolower($c->tagName);
        if (in_array($ad, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'img', 'svg', 'hr'], true)) {
            continue;
        }
        $ad = XML_ETIKET_DONUSUM[$ad] ?? $ad;
        $ic = xml_dugum_yaz($c);
        if ($ad === 'br') {
            $cikti .= '<br>';
        } elseif (in_array($ad, XML_IZINLI_ETIKET, true)) {
            // İç içe paragraf HTML'de geçersiz: içi zaten blok içeriyorsa sarmalama.
            if ($ad === 'p' && preg_match('~<(p|ul|ol|table|h3|h4|blockquote)>~', $ic)) {
                $cikti .= $ic;
            } else {
                $cikti .= '<' . $ad . '>' . $ic . '</' . $ad . '>';
            }
        } else {
            $cikti .= $ic;
        }
    }
    return $cikti;
}

/** Metni kelime sınırından keser. */
function metin_kisalt(string $metin, int $en): string
{
    $metin = trim($metin);
    if (mb_strlen($metin) <= $en) {
        return $metin;
    }
    return (string) preg_replace('/[\s,;(|–-]+\S*$/u', '', mb_substr($metin, 0, $en + 1)) . '…';
}

/**
 * Kısa tanım. Kaynaktaki kısa tanım çoğunlukla "En doğalından X...geleneksel yöntemlerle üretim" kalıbındadır,
 * bilgi taşımaz; o durumda temizlenmiş açıklamanın ilk cümlesi kullanılır.
 */
function xml_kisa_tanim(string $kisa, string $temizAciklama): string
{
    $kisa = trim($kisa);
    if ($kisa !== '' && !str_contains($kisa, '...') && !str_contains($kisa, '…')) {
        return metin_kisalt($kisa, 300);
    }
    // "Ürün | Katkısız – Doğal" gibi başlık paragrafı atlanır.
    $html = (string) preg_replace('~^\s*<(p|h3|h4)>(?:(?!</\1>).)*\|(?:(?!</\1>).)*</\1>~su', '', $temizAciklama);
    $metin = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '</h3>', '</h4>', '<br>', '</li>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (mb_strlen($metin) < 30) {
        return metin_kisalt($kisa, 300);
    }
    if (preg_match('/^(.{30,}?[.!?])\s/u', $metin . ' ', $m)) {
        $metin = $m[1];
    }
    return metin_kisalt($metin, 300);
}

/** "Marka Çilek Reçeli 360 gr." → ['Çilek Reçeli', '360 gr'] */
function xml_ad_ayir(string $baslik, string $marka): array
{
    $ad = trim((string) preg_replace('/\s+/u', ' ', $baslik));
    if ($marka !== '' && mb_stripos($ad, $marka . ' ') === 0) {
        $ad = trim(mb_substr($ad, mb_strlen($marka)));
    }
    $gramaj = '';
    if (preg_match('/^(.*\S)\s+(\d+(?:[.,]\d+)?)\s*(gr|g|kg|ml|lt|l|cl)\.?$/iu', $ad, $m)) {
        $ad = $m[1];
        $gramaj = $m[2] . ' ' . mb_strtolower($m[3]);
    }
    return [$ad, $gramaj];
}

function xml_kategori(string $ana, string $ust): ?int
{
    static $onbellek = [];
    $ana = trim($ana);
    $ust = trim($ust);
    if ($ana === '') {
        return null;
    }
    $bul = static function (string $ad, ?int $ustId) use (&$onbellek): int {
        $anahtar = ($ustId ?? 0) . '|' . mb_strtolower($ad);
        if (isset($onbellek[$anahtar])) {
            return $onbellek[$anahtar];
        }
        $s = vt()->prepare('SELECT id FROM kategoriler WHERE ad = ? AND ' . ($ustId === null ? 'ust_id IS NULL' : 'ust_id = ' . $ustId) . ' LIMIT 1');
        $s->execute([$ad]);
        $id = $s->fetchColumn();
        if ($id === false) {
            $sira = (int) vt()->query('SELECT COALESCE(MAX(sira), 0) + 1 FROM kategoriler')->fetchColumn();
            vt()->prepare('INSERT INTO kategoriler (ust_id, ad, slug, sira) VALUES (?, ?, ?, ?)')
                ->execute([$ustId, $ad, slug_benzersiz('kategoriler', $ad), $sira]);
            $id = vt()->lastInsertId();
        }
        return $onbellek[$anahtar] = (int) $id;
    };
    $anaId = $bul($ana, null);
    return $ust !== '' ? $bul($ust, $anaId) : $anaId;
}

/** Kaynak adresten metin indirir. Yalnız http/https, boyut sınırlı. */
function xml_indir(string $adres, int $enBuyuk, int $sure = 60): string
{
    if (!preg_match('~^https?://~i', $adres)) {
        throw new RuntimeException('Geçersiz adres: ' . $adres);
    }
    $c = curl_init($adres);
    $veri = '';
    curl_setopt_array($c, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => $sure,
        CURLOPT_USERAGENT => 'php-magaza/1.0',
        CURLOPT_WRITEFUNCTION => static function ($c, string $parca) use (&$veri, $enBuyuk): int {
            $veri .= $parca;
            return strlen($veri) > $enBuyuk ? 0 : strlen($parca);
        },
    ]);
    $tamam = curl_exec($c);
    $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    $hata = curl_error($c);
    curl_close($c);
    if ($tamam === false || $kod !== 200) {
        throw new RuntimeException("İndirilemedi ({$kod} {$hata}): {$adres}");
    }
    return $veri;
}

/**
 * XML'deki sayı: "12.90", "12,90", "1.250,50", "1,250.50". Doğrudan (float) "12,90"ı 12, "1.250,50"yi 1,25 okurdu.
 * İki ayraç da varsa sondaki kuruş ayracıdır. Sayı değilse 0 döner; fiyatı 0 olan ürün satışa çıkmaz.
 */
function xml_sayi(string $metin): float
{
    $temiz = (string) preg_replace('/[^\d.,-]/', '', $metin);
    $virgul = strrpos($temiz, ',');
    $nokta = strrpos($temiz, '.');
    if ($virgul !== false) {
        $temiz = $nokta !== false && $nokta > $virgul ? str_replace(',', '', $temiz) : str_replace(['.', ','], ['', '.'], $temiz);
    }
    return is_numeric($temiz) ? (float) $temiz : 0.0;
}

/** XML'i ürün dizisine çevirir. */
function xml_urunleri_oku(string $icerik): array
{
    $eski = libxml_use_internal_errors(true);
    $kok = simplexml_load_string($icerik, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($eski);
    if ($kok === false || !isset($kok->Urun)) {
        throw new RuntimeException('XML okunamadı veya içinde ürün yok.');
    }
    $liste = [];
    foreach ($kok->Urun as $u) {
        $kod = trim((string) $u->Kod);
        if ($kod === '') {
            continue;
        }
        $resimler = [];
        foreach ($u->Resimler->children() as $r) {
            $adres = trim((string) $r);
            if ($adres !== '' && count($resimler) < XML_EN_COK_GORSEL) {
                $resimler[] = $adres;
            }
        }
        $fiyat = xml_sayi((string) $u->Fiyat);
        $indirim = xml_sayi((string) $u->Indirim);
        $liste[] = [
            'kod' => mb_substr($kod, 0, 60),
            'barkod' => mb_substr(trim((string) $u->Barkod), 0, 40),
            'baslik' => trim((string) $u->Baslik),
            'kisa' => mb_substr(trim(html_entity_decode(strip_tags((string) $u->KisaTanim), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 400),
            'ana' => trim((string) $u->AnaKategori),
            'ust' => trim((string) $u->UstKategori),
            'fiyat' => ($indirim > 0 && $indirim < $fiyat) ? $indirim : $fiyat,
            'eski_fiyat' => ($indirim > 0 && $indirim < $fiyat) ? $fiyat : null,
            // Kdv=0: fiyat KDV dahil. Başka değer gelirse KDV eklenir.
            'kdv' => xml_sayi((string) $u->Kdv),
            'stok' => max(0, (int) xml_sayi((string) $u->Stok)),
            'aktif' => (string) $u->Durum === '1' ? 1 : 0,
            'desi' => max(0.01, xml_sayi((string) $u->Desi) ?: 1),
            'aciklama' => (string) $u->Aciklama,
            'resimler' => $resimler,
        ];
    }
    return $liste;
}

/**
 * Eşitlemeyi çalıştırır, özet döner. Aynı anda iki eşitleme çalışmaz (dosya kilidi).
 * $gunluk: her ürün için ilerleme satırı (CLI'da ekrana basmak için).
 */
function xml_esitle(?callable $gunluk = null): array
{
    $adres = (string) magaza('xml');
    if ($adres === '') {
        throw new RuntimeException('Bu mağazada XML kaynağı tanımlı değil.');
    }
    $kilit = @fopen(SITE_KOK . '/gunluk/xml.kilit', 'c');
    if ($kilit === false) {
        throw new RuntimeException('gunluk/xml.kilit açılamadı (klasör izni).');
    }
    if (!flock($kilit, LOCK_EX | LOCK_NB)) {
        fclose($kilit);
        throw new RuntimeException('Eşitleme zaten çalışıyor, birkaç dakika sonra yeniden deneyin.');
    }
    @set_time_limit(0);
    $yaz = $gunluk ?? static function (string $s): void {};
    $ozet = ['yeni' => 0, 'guncel' => 0, 'kapanan' => 0, 'gorsel' => 0, 'hata' => []];
    try {
        $urunler = xml_urunleri_oku(xml_indir($adres, 20 * 1024 * 1024, 90));
        $marka = (string) magaza('marka');
        // Aynı adın birden çok gramajı varsa grup olarak bağlanır (ürün sayfasında gramaj seçici).
        $adSayisi = [];
        foreach ($urunler as $i => $x) {
            [$urunler[$i]['ad'], $urunler[$i]['gramaj']] = xml_ad_ayir($x['baslik'], $marka);
            $adSayisi[mb_strtolower($urunler[$i]['ad'])] = ($adSayisi[mb_strtolower($urunler[$i]['ad'])] ?? 0) + 1;
        }
        $bul = vt()->prepare('SELECT id, xml_gorsel_izi FROM urunler WHERE kod = ?');
        $gorulen = [];
        foreach ($urunler as $sira => $x) {
            $gorulen[] = $x['kod'];
            $fiyat = $x['kdv'] > 0 ? round($x['fiyat'] * (1 + $x['kdv'] / 100), 2) : $x['fiyat'];
            $eski = $x['eski_fiyat'] !== null && $x['kdv'] > 0 ? round($x['eski_fiyat'] * (1 + $x['kdv'] / 100), 2) : $x['eski_fiyat'];
            $grup = ($adSayisi[mb_strtolower($x['ad'])] ?? 0) > 1 && $x['gramaj'] !== '' ? mb_substr($x['ad'], 0, 120) : '';
            $aciklama = xml_html_temizle($x['aciklama']);
            $alanlar = [
                'kategori_id' => xml_kategori($x['ana'], $x['ust']),
                'ad' => mb_substr($x['gramaj'] !== '' ? $x['ad'] . ' ' . $x['gramaj'] : $x['ad'], 0, 200),
                'grup' => $grup,
                'barkod' => $x['barkod'],
                'kisa' => xml_kisa_tanim($x['kisa'], $aciklama),
                'aciklama' => $aciklama,
                'gramaj' => mb_substr($x['gramaj'], 0, 60),
                'fiyat' => $fiyat > 0 ? $fiyat : null,
                'eski_fiyat' => $eski,
                'desi' => $x['desi'],
                'stok' => $x['stok'],
                'aktif' => $x['aktif'],
                'sira' => $sira + 1,
            ];
            $bul->execute([$x['kod']]);
            $var = $bul->fetch();
            if ($var === false) {
                $alanlar += ['kod' => $x['kod'], 'slug' => slug_benzersiz('urunler', $alanlar['ad']), 'xml_kaynak' => 1, 'satis' => 'perakende'];
                $sutun = array_keys($alanlar);
                vt()->prepare('INSERT INTO urunler (' . implode(', ', $sutun) . ') VALUES (' . implode(', ', array_fill(0, count($sutun), '?')) . ')')
                    ->execute(array_values($alanlar));
                $id = (int) vt()->lastInsertId();
                $iz = '';
                $ozet['yeni']++;
            } else {
                $id = (int) $var['id'];
                $iz = (string) $var['xml_gorsel_izi'];
                $alanlar['xml_kaynak'] = 1;
                vt()->prepare('UPDATE urunler SET ' . implode(', ', array_map(static fn ($k) => $k . ' = ?', array_keys($alanlar))) . ' WHERE id = ?')
                    ->execute([...array_values($alanlar), $id]);
                $ozet['guncel']++;
            }
            $yeniIz = sha1(implode("\n", $x['resimler']));
            if ($yeniIz !== $iz) {
                try {
                    $ozet['gorsel'] += xml_gorselleri_yenile($id, $x['resimler']);
                    vt()->prepare('UPDATE urunler SET xml_gorsel_izi = ? WHERE id = ?')->execute([$yeniIz, $id]);
                } catch (Throwable $h) {
                    $ozet['hata'][] = $x['kod'] . ': ' . $h->getMessage();
                }
            }
            $yaz(($sira + 1) . '/' . count($urunler) . ' ' . $x['kod'] . ' ' . $alanlar['ad']);
        }
        // Kaynakta artık olmayan XML ürünleri satıştan kalkar (siparişlerde adı kalsın diye silinmez).
        if ($gorulen !== []) {
            $s = vt()->prepare('UPDATE urunler SET aktif = 0 WHERE xml_kaynak = 1 AND aktif = 1 AND kod NOT IN (' . implode(', ', array_fill(0, count($gorulen), '?')) . ')');
            $s->execute($gorulen);
            $ozet['kapanan'] = $s->rowCount();
        }
        ayar_yaz('xml_son', date('Y-m-d H:i:s'));
        ayar_yaz('xml_ozet', json_encode($ozet, JSON_UNESCAPED_UNICODE));
        vt()->prepare('INSERT INTO olaylar (tur, ozet) VALUES (?, ?)')->execute(['xml', mb_substr(
            "Eşitleme: {$ozet['yeni']} yeni, {$ozet['guncel']} güncellendi, {$ozet['kapanan']} kapandı, {$ozet['gorsel']} görsel" . ($ozet['hata'] ? ', ' . count($ozet['hata']) . ' hata' : ''), 0, 500)]);
        return $ozet;
    } finally {
        flock($kilit, LOCK_UN);
        fclose($kilit);
    }
}

/** Ürünün görsellerini kaynaktakilerle değiştirir. Hepsi inmeden eskiler silinmez. */
function xml_gorselleri_yenile(int $urunId, array $adresler): int
{
    $yeni = [];
    try {
        foreach ($adresler as $adres) {
            $gecici = tempnam(sys_get_temp_dir(), 'xg');
            try {
                file_put_contents($gecici, xml_indir($adres, XML_GORSEL_EN_BUYUK, 45));
                $yeni[] = gorsel_isle($gecici, 'urun');
            } catch (GorselHatasi | RuntimeException $h) {
                error_log('XML görsel atlandı: ' . $adres . ' ' . $h->getMessage());
            } finally {
                @unlink($gecici);
            }
        }
        if ($yeni === [] && $adresler !== []) {
            throw new RuntimeException('Görsellerin hiçbiri indirilemedi.');
        }
    } catch (Throwable $h) {
        foreach ($yeni as $g) {
            gorsel_sil($g);
        }
        throw $h;
    }
    $eskiler = urun_gorselleri($urunId);
    $vt = vt();
    $vt->beginTransaction();
    $vt->prepare('DELETE FROM urun_gorselleri WHERE urun_id = ?')->execute([$urunId]);
    $ekle = $vt->prepare('INSERT INTO urun_gorselleri (urun_id, gorsel, sira) VALUES (?, ?, ?)');
    foreach ($yeni as $i => $g) {
        $ekle->execute([$urunId, $g, $i]);
    }
    $vt->commit();
    foreach ($eskiler as $g) {
        gorsel_sil($g);
    }
    return count($yeni);
}
