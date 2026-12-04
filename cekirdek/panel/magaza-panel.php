<?php
declare(strict_types=1);

// İki mağazanın ortak panel ayarı. Site panel-ayar.php bunu çağırıp farkları ekler.

function magaza_panel_ayar(array $ek = []): array
{
    $horeca = (bool) magaza('horeca');
    $xml = magaza('xml') !== null;
    $menu = [
        ['kod' => 'siparisler', 'yol' => '/yonetim/siparisler', 'etiket' => 'Siparişler', 'kisa' => 'Sipariş', 'foto' => 'pazar', 'simge' => 'sepet', 'aciklama' => 'Gelen siparişler, kargo takip numarası', 'site' => '/hesabim'],
        ['kod' => 'urunler', 'yol' => '/yonetim/urunler', 'etiket' => 'Ürünler', 'kisa' => 'Ürün', 'foto' => 'urun-recel', 'simge' => 'urun', 'aciklama' => 'Fiyat, stok, fotoğraf ve açıklama', 'site' => '/urunler'],
        ['kod' => 'uyeler', 'yol' => '/yonetim/uyeler', 'etiket' => $horeca ? 'Üyeler ve HORECA' : 'Üyeler', 'kisa' => 'Üye', 'foto' => $horeca ? 'uretim' : '', 'simge' => 'uye', 'aciklama' => $horeca ? 'İşletme başvurularını onaylayın' : 'Üye listesi', 'site' => $horeca ? '/horeca' : '/'],
        ['kod' => 'kampanyalar', 'yol' => '/yonetim/kampanyalar', 'etiket' => 'Kampanya görselleri', 'kisa' => 'Kampanya', 'foto' => '', 'simge' => 'banner', 'aciklama' => 'İndirim ve kampanya duyuran slayt görselleri', 'site' => '/'],
        ['kod' => 'kargo', 'yol' => '/yonetim/kargo', 'etiket' => 'Kargo', 'kisa' => 'Kargo', 'foto' => '', 'simge' => 'kargo', 'aciklama' => 'Kargo ücreti ve bedava kargo sınırı', 'site' => '/sepet'],
        ['kod' => 'kategoriler', 'yol' => '/yonetim/kategoriler', 'etiket' => 'Kategoriler', 'kisa' => 'Kategori', 'foto' => '', 'simge' => 'kategori', 'aciklama' => 'Ürün grupları', 'site' => '/urunler'],
        ['kod' => 'sayfalar', 'yol' => '/yonetim/sayfalar', 'etiket' => 'Yazılar ve sözleşmeler', 'kisa' => 'Yazılar', 'foto' => '', 'simge' => 'sayfa', 'aciklama' => 'Ana sayfa yazısı, hakkımızda, yasal metinler', 'site' => '/'],
        ['kod' => 'ayarlar', 'yol' => '/yonetim/ayarlar', 'etiket' => 'Firma ve iletişim', 'kisa' => 'Firma', 'foto' => '', 'simge' => 'ayar', 'aciklama' => 'Unvan, vergi bilgisi, telefon, banka', 'site' => '/iletisim'],
    ];
    if ($xml) {
        array_splice($menu, 2, 0, [['kod' => 'xml', 'yol' => '/yonetim/xml', 'etiket' => 'XML eşitleme', 'kisa' => 'XML', 'foto' => '', 'simge' => 'yenile', 'aciklama' => 'Ürünleri kaynak siteden şimdi güncelleyin', 'site' => '/urunler']]);
    }
    $sayfaYeri = [
        'giris' => ['Ana sayfanın en üstü', '/'],
        'hakkimizda' => ['Hakkımızda sayfası', '/sayfa/hakkimizda'],
        'sss' => ['Sık sorulanlar (ana sayfa ve /sayfa/sss). Her soru "## " ile başlar, cevabı altındaki paragraftır.', '/sayfa/sss'],
    ];
    if ($horeca) {
        $sayfaYeri['horeca'] = ['HORECA sayfasının üstü', '/horeca'];
    }
    foreach (YASAL_SAYFALAR as $slug => $ad) {
        $sayfaYeri[$slug] = ['Sitenin en altındaki "Sözleşmeler" bölümü. {FIRMA}, {ADRES} gibi yazılar Firma ekranındaki bilgiyle dolar.', '/sayfa/' . $slug];
    }
    $taban = [
        'marka' => (string) magaza('kisa_ad'),
        'tema' => 'magaza',
        'sayfa_yeri' => $sayfaYeri,
        'menu' => $menu,
        'ayar_alanlari' => [
            'Firma (sözleşmelerde ve fatura bilgisinde görünür)' => [
                'firma_unvan' => ['etiket' => 'Firma unvanı'],
                'adres' => ['etiket' => 'Açık adres', 'tur' => 'uzun'],
                'vergi_dairesi' => ['etiket' => 'Vergi dairesi'],
                'vergi_no' => ['etiket' => 'Vergi numarası'],
                'mersis' => ['etiket' => 'MERSİS no (varsa)'],
            ],
            'İletişim' => [
                'telefon' => ['etiket' => 'Telefon', 'tur' => 'telefon'],
                'whatsapp' => ['etiket' => 'WhatsApp numarası', 'tur' => 'telefon'],
                'eposta' => ['etiket' => 'E-posta'],
                'instagram' => ['etiket' => 'Instagram adresi', 'tur' => 'adres'],
            ],
            'Havale / EFT (IBAN yazarsanız ödeme seçeneği olarak açılır)' => [
                'iban' => ['etiket' => 'IBAN'],
                'iban_ad' => ['etiket' => 'Hesap sahibi'],
                'banka' => ['etiket' => 'Banka adı'],
            ],
            'Site' => [
                'ust_serit' => ['etiket' => 'Sayfanın en üstündeki duyuru', 'yardim' => 'Boş bırakırsanız bedava kargo sınırı yazar.'],
            ],
        ],
        'gorsel_alanlari' => static fn (): array => [],
        'yapilacaklar' => static function () use ($horeca): array {
            $liste = [];
            $yeni = yeni_siparis_sayisi();
            if ($yeni > 0) {
                $liste[] = [$yeni . ' yeni sipariş hazırlanmayı bekliyor', '/yonetim/siparisler'];
            }
            if ($horeca) {
                $bekleyen = (int) vt()->query("SELECT COUNT(*) FROM uyeler WHERE horeca = 'bekliyor'")->fetchColumn();
                if ($bekleyen > 0) {
                    $liste[] = [$bekleyen . ' işletme HORECA onayı bekliyor', '/yonetim/uyeler?s=bekliyor'];
                }
            }
            $fotosuz = (int) vt()->query('SELECT COUNT(*) FROM urunler u WHERE aktif = 1 AND NOT EXISTS (SELECT 1 FROM urun_gorselleri g WHERE g.urun_id = u.id)')->fetchColumn();
            if ($fotosuz > 0) {
                $liste[] = [$fotosuz . ' ürünün fotoğrafı bekleniyor', '/yonetim/urunler'];
            }
            if (ayar('vergi_no') === '') {
                $liste[] = ['Vergi bilgisini girin, sözleşmelerde görünsün', '/yonetim/ayarlar'];
            }
            $ornek = (int) vt()->query('SELECT COUNT(*) FROM sayfalar WHERE ornek = 1')->fetchColumn();
            if ($ornek > 0) {
                $liste[] = [$ornek . ' yazı onayınızı bekliyor', '/yonetim/sayfalar'];
            }
            return $liste;
        },
        'yardim' => [
            ['Yeni sipariş nasıl hazırlanır?', ['Menüden Siparişler\'e dokunun. "Yeni" sekmesinde ödemesi alınmış siparişler durur.', 'Siparişi açın, ürünleri ve adresi görün.', 'Kargoya verince durumu "Kargoda" yapın, takip numarasını yazıp Kaydet\'e dokunun. Müşteri sipariş sayfasında görür.']],
            ['Havale ile gelen ödeme nasıl onaylanır?', ['Siparişi açın.', '"Ödeme alındı" düğmesine dokunun. Stok o an düşer.']],
            ['Fiyat nasıl değişir?', ['Menüden Ürünler\'e dokunun.', 'Ürünün satırındaki fiyat kutusuna yeni fiyatı yazın, yanındaki Kaydet\'e dokunun.']],
            ['Ürüne fotoğraf nasıl eklenir?', ['Ürünler\'de ürünün Düzenle\'sine dokunun.', '"Fotoğraf ekle"den seçip Kaydet\'e dokunun. Her kayıtta bir fotoğraf eklenir.', 'Alttaki listeden "Kapak yap" ile ilk görünecek fotoğrafı seçin.']],
            ['Kampanya görseli nasıl eklenir?', ['Menüden Kampanya görselleri\'ne dokunun.', 'Ana sayfa ya da Ürünler sayfası için "görsel ekle"ye dokunun.', 'Görseli seçin (en iyi ölçü 1920 × 640), tıklanınca gidilecek ürünü listeden seçin, Kaydet\'e dokunun.', 'Kampanya bitince Gizle\'ye dokunun ya da baştan bitiş tarihi verin, kendiliğinden kalkar.']],
            ['Bedava kargo sınırı nereden değişir?', ['Menüden Kargo\'ya dokunun.', 'Tutarı yazıp Kaydet\'e dokunun.']],
        ],
        'tur' => [
            ['yol' => '/yonetim/', 'hedef' => '.kisayollar', 'bolum' => 'Başlangıç', 'baslik' => 'Ana ekran', 'metin' => 'Siparişler, ürünler ve diğer işler buradan açılır. Sol üstteki işletme adına dokunarak buraya her zaman dönebilirsiniz.'],
            ['yol' => '/yonetim/', 'hedef' => '.sirada', 'bolum' => 'Başlangıç', 'baslik' => 'Sırada bekleyenler', 'metin' => 'Hazırlanmayı bekleyen siparişler, fotoğrafı eksik ürünler gibi işler burada sıralanır. Satıra dokununca ilgili ekran açılır.'],
            ['yol' => '/yonetim/siparisler', 'hedef' => '.sekmeler', 'bolum' => 'Siparişler', 'baslik' => 'Sipariş sekmeleri', 'metin' => '"Yeni" sekmesinde ödemesi alınmış ya da havale bekleyen siparişler durur. Kargoya verdikçe durumu değiştirin, sipariş kendi sekmesine geçer.'],
            ['yol' => '/yonetim/siparisler?s=tum', 'hedef' => '.siparis-satir', 'bolum' => 'Siparişler', 'baslik' => 'Sipariş satırı', 'metin' => 'Soldaki renk durumu gösterir: yeşil ödendi, sarı havale bekliyor, mavi hazırlanıyor, mor kargoda. Aç\'a dokununca ürünler, adres ve kargo bilgisi gelir.'],
            ['yol' => '/yonetim/urunler', 'hedef' => '.arac-cubugu', 'bolum' => 'Ürünler', 'baslik' => 'Ürün arama', 'metin' => 'Ürün adını yazdıkça liste daralır. Kategori seçerek yalnız o gruptaki ürünleri görebilirsiniz.'],
            ['yol' => '/yonetim/urunler', 'hedef' => '.fiyat-form', 'bolum' => 'Ürünler', 'baslik' => 'Hızlı fiyat', 'metin' => 'Fiyatı buradan yazıp Kaydet\'e dokunursanız sitede hemen değişir, ürünü açmanıza gerek kalmaz.'],
            ['yol' => '/yonetim/urunler?id=ilk', 'hedef' => '#fiyat', 'bolum' => 'Ürün düzenleme', 'baslik' => 'Ad ve fiyat', 'metin' => 'Ürün adı ve KDV dahil satış fiyatı. İndirim yapacaksanız eski fiyatı alttaki kutuya yazın, sitede üstü çizili görünür.'],
            ['yol' => '/yonetim/urunler?id=ilk', 'hedef' => '#stok', 'bolum' => 'Ürün düzenleme', 'baslik' => 'Stok', 'metin' => 'Elinizdeki adedi yazın, her satışta kendiliğinden düşer. 0 olunca sitede "Tükendi" görünür; boş bırakırsanız stok takibi yapılmaz.'],
            ['yol' => '/yonetim/urunler?id=ilk', 'hedef' => '#kisa', 'bolum' => 'Ürün düzenleme', 'baslik' => 'Kısa tanıtım', 'metin' => 'Ürün sayfasında fiyatın hemen altında görünen bir iki cümle. Ürünü en kısa nasıl anlatırsanız öyle yazın.'],
            ['yol' => '/yonetim/urunler?id=ilk', 'hedef' => '#aciklama', 'bolum' => 'Ürün düzenleme', 'baslik' => 'Açıklama', 'metin' => 'Ürün sayfasının altındaki uzun yazı: içindekiler, saklama, kullanım önerisi. Paragrafları boş bir satırla ayırın.'],
            ['yol' => '/yonetim/urunler?id=ilk', 'hedef' => '.gorsel-alan', 'bolum' => 'Ürün düzenleme', 'baslik' => 'Fotoğraf eklemek', 'metin' => 'Buradan fotoğraf seçip Kaydet\'e dokunun. Her kayıtta bir fotoğraf eklenir; telefonla çektiğiniz fotoğrafı panel küçültüp hazırlar.'],
            ['yol' => '/yonetim/urunler?id=ilk', 'hedef' => '#gorseller', 'bolum' => 'Ürün düzenleme', 'baslik' => 'Fotoğraf sırası', 'metin' => 'Eklenen fotoğraflar burada sıralanır. "Kapak yap" ile listede ilk görünecek fotoğrafı seçer, gerekmeyeni silersiniz.'],
            ['yol' => '/yonetim/kargo', 'hedef' => '#kargo_esik', 'bolum' => 'Kargo', 'baslik' => 'Bedava kargo', 'metin' => 'Sepet bu tutarı geçince kargo ücretsiz olur. Kargo ücretleri de aynı ekranda desiye göre ayarlanır.'],
            ['yol' => '/yonetim/sayfalar', 'hedef' => '.liste', 'bolum' => 'Yazılar', 'baslik' => 'Yazılar ve sözleşmeler', 'metin' => 'Ana sayfa yazısı, Hakkımızda ve yasal metinler burada. Düzenle\'ye dokunup yazıyı değiştirir, isterseniz fotoğraf eklersiniz.'],
            ['yol' => '/yonetim/ayarlar', 'hedef' => '#vergi_no', 'bolum' => 'Firma', 'baslik' => 'Firma bilgileri', 'metin' => 'Sözleşmelerdeki unvan, adres ve vergi bilgisi, sitedeki telefon ve banka bilgisi buradan gelir.'],
            ['yol' => '/yonetim/sifre', 'hedef' => '#yeni', 'bolum' => 'Güvenlik', 'baslik' => 'Şifrenizi değiştirin', 'metin' => 'Kendi şifrenizi belirleyin, en az 8 karakter olsun. Şifre değişince diğer cihazlardaki oturumlar kapanır.'],
            ['yol' => '/yonetim/yardim', 'hedef' => '.ust-yardim', 'bolum' => 'Yardım', 'baslik' => 'Takılırsanız', 'metin' => 'Adım adım anlatımlar Yardım\'da. Bu turu da oradan istediğiniz zaman yeniden başlatabilirsiniz.'],
        ],
    ];
    if (isset($ek['gorsel_alanlari'])) {
        // Ayarlar'dan önce: sitenin sabit fotoğrafları
        array_splice($taban['menu'], count($taban['menu']) - 1, 0, [['kod' => 'gorseller', 'yol' => '/yonetim/gorseller', 'etiket' => 'Sayfa fotoğrafları', 'kisa' => 'Sayfa foto', 'foto' => '', 'simge' => 'banner', 'aciklama' => 'Ana sayfa ve tanıtım fotoğrafları', 'site' => '/']]);
    }
    return array_replace($taban, $ek);
}
