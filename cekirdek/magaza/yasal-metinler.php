<?php
declare(strict_types=1);

// Mağazaların başlangıç yasal metinleri. Kurulumda sayfalar tablosuna yazılır, sonra panelden düzenlenir.
// {FIRMA} {MARKA} {ADRES} {TELEFON} {EPOSTA} {VERGI} {SITE} {ESIK} gösterimde panel bilgisiyle dolar. "## " başlıktır.

return [
    'mesafeli-satis-sozlesmesi' => ['Mesafeli satış sözleşmesi', <<<'METIN'
## 1. Taraflar
Satıcı: {FIRMA}
Adres: {ADRES}
Telefon: {TELEFON}
E-posta: {EPOSTA}
Vergi dairesi ve no: {VERGI}
İnternet sitesi: {SITE}

Alıcı: Sipariş sırasında adı, adresi, telefonu ve e-posta adresi bildirilen kişi.

## 2. Konu
Bu sözleşme, alıcının {SITE} adresindeki internet sitesinden elektronik ortamda sipariş verdiği ürünlerin satışı ve teslimiyle ilgili olarak 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği hükümleri gereğince tarafların hak ve yükümlülüklerini düzenler.

## 3. Ürün, fiyat ve ödeme
Ürünlerin adı, adedi, satış fiyatı (KDV dahil), kargo ücreti ve toplam tutar sipariş özetinde ve alıcıya iletilen sipariş bilgisinde yer alır. {ESIK} ve üzeri siparişlerde kargo satıcıya aittir. Ödeme, kredi kartı ya da banka kartıyla PayTR ödeme altyapısı üzerinden veya sitede gösterilmişse havale/EFT ile yapılır. Kart bilgileri satıcı tarafından görülmez ve saklanmaz.

## 4. Teslimat
Ürünler ödemenin onaylanmasından sonra en geç 3 iş günü içinde kargoya verilir ve alıcının bildirdiği adrese teslim edilir. Teslim süresi her durumda yasal 30 günlük süreyi aşamaz. Teslimat sırasında paketin hasarlı olduğu görülürse alıcının kargo görevlisine tutanak tutturması gerekir. Cam ambalajlı ürünlerde kırık ya da sızıntı fark edilirse teslimden itibaren 48 saat içinde fotoğrafla birlikte satıcıya bildirilmesi rica olunur, ürün ücretsiz olarak yenilenir.

## 5. Cayma hakkı
Alıcı, ürünün kendisine tesliminden itibaren 14 gün içinde hiçbir gerekçe göstermeden ve cezai şart ödemeden sözleşmeden cayabilir. Cayma bildirimi {EPOSTA} adresine yazılı olarak ya da {TELEFON} numarasından yapılır. Cayma bildiriminin ulaşmasından itibaren 14 gün içinde ürün bedeli ve varsa teslim masrafı alıcıya ödeme yöntemiyle iade edilir. Alıcı ürünü cayma bildiriminden itibaren 10 gün içinde satıcıya göndermekle yükümlüdür.

## 6. Cayma hakkının kullanılamayacağı durumlar
Mesafeli Sözleşmeler Yönetmeliği'nin 15. maddesi gereğince; tesliminden sonra kapağı, mührü ya da koruyucu bandı açılmış olan ve iadesi sağlık ve hijyen açısından uygun olmayan gıda ürünlerinde, çabuk bozulabilen veya son kullanma tarihi geçebilecek ürünlerde cayma hakkı kullanılamaz. Kapağı açılmamış, mührü bozulmamış ürünlerde cayma hakkı geçerlidir.

## 7. Ayıplı ürün
Teslim edilen ürün ayıplıysa alıcı, 6502 sayılı Kanun'un 11. maddesindeki seçimlik haklarından birini kullanabilir: sözleşmeden dönme, bedelden indirim, ücretsiz onarım ya da ayıpsız misli ile değişim.

## 8. Uyuşmazlık
Bu sözleşmeden doğan uyuşmazlıklarda, Ticaret Bakanlığı'nca her yıl ilan edilen parasal sınırlar içinde alıcının yerleşim yerindeki ya da işlemin yapıldığı yerdeki tüketici hakem heyeti, bu sınırların üzerindeki uyuşmazlıklarda tüketici mahkemesi yetkilidir.

## 9. Yürürlük
Alıcı, siparişi onaylamadan önce ön bilgilendirme formunu ve bu sözleşmeyi okuyup onayladığını kabul eder. Sözleşme, siparişin onaylandığı anda yürürlüğe girer ve bir kopyası alıcının e-posta adresine ya da sipariş sayfasına iletilir.
METIN],

    'on-bilgilendirme-formu' => ['Ön bilgilendirme formu', <<<'METIN'
## Satıcı
Unvan: {FIRMA}
Adres: {ADRES}
Telefon: {TELEFON}
E-posta: {EPOSTA}
Vergi dairesi ve no: {VERGI}

## Ürünün temel nitelikleri ve fiyatı
Siparişinizdeki ürünlerin adı, gramajı, adedi ve KDV dahil satış fiyatı sipariş özetinde gösterilir. Ürün bilgileri ürün sayfalarında yer alır.

## Kargo ve teslimat
Kargo ücreti sipariş özetinde ayrıca gösterilir; {ESIK} ve üzeri siparişlerde kargo ücretsizdir. Ürünler ödemenin onayından sonra en geç 3 iş günü içinde kargoya verilir. Teslim süresi 30 günü geçemez.

## Ödeme
Ödeme, kredi kartı ya da banka kartıyla PayTR güvenli ödeme altyapısı üzerinden veya sitede gösterilmişse havale/EFT ile alınır. Toplam tutar ödemeden önce gösterilir.

## Cayma hakkı
Ürünü teslim aldığınız günden itibaren 14 gün içinde gerekçe göstermeden cayma hakkınız vardır. Bildirimi {EPOSTA} adresine ya da {TELEFON} numarasına yapabilirsiniz. Kapağı, mührü ya da koruyucu bandı açılmış gıda ürünlerinde sağlık ve hijyen nedeniyle cayma hakkı kullanılamaz.

## Şikâyet ve itiraz
Şikâyetlerinizi yukarıdaki iletişim bilgilerinden bize iletebilirsiniz. Uyuşmazlıklarda parasal sınırlar içinde tüketici hakem heyetlerine, sınırların üzerinde tüketici mahkemelerine başvurabilirsiniz.
METIN],

    'iade-ve-degisim' => ['İade ve değişim', <<<'METIN'
## Hasarlı ya da kırık ulaşan ürün
Ürünlerimiz cam kavanozda gönderilir ve özenle paketlenir. Paketiniz hasarlı ulaşırsa kargo görevlisine tutanak tutturun. Kırık ya da sızıntılı bir ürün fark ederseniz teslimden itibaren 48 saat içinde fotoğrafını {EPOSTA} adresine ya da WhatsApp hattımıza gönderin; ürünü ücretsiz olarak yeniden göndeririz.

## Cayma hakkı
Ürünü teslim aldığınız günden itibaren 14 gün içinde cayma hakkınızı kullanabilirsiniz. Kapağı açılmamış, mührü bozulmamış ürünleri iade edebilirsiniz. Gıda güvenliği nedeniyle kapağı ya da mührü açılmış ürünler iade alınamaz.

## İade nasıl yapılır?
1) {EPOSTA} adresine ya da {TELEFON} numarasına sipariş numaranızla iade isteğinizi bildirin.
2) Size ileteceğimiz kargo bilgisiyle ürünü orijinal ambalajında gönderin.
3) Ürün bize ulaşıp kontrol edildikten sonra en geç 14 gün içinde ödemeniz, ödeme yaptığınız yöntemle iade edilir. Kartla yapılan ödemelerde tutarın hesabınıza geçmesi bankanıza göre birkaç gün sürebilir.

## Ayıplı ürün
Ürünümüzde bir ayıp olduğunu düşünüyorsanız bize ulaşın; değişim, bedel iadesi ya da indirim seçeneklerinden dilediğinizi uygularız. Bu durumda kargo ücreti bize aittir.
METIN],

    'gizlilik-politikasi' => ['Gizlilik politikası', <<<'METIN'
## Hangi bilgileri alıyoruz?
Sipariş verirken ya da üye olurken adınızı, e-posta adresinizi, telefonunuzu, teslimat ve fatura adresinizi, kurumsal alışverişlerde firma ve vergi bilgilerinizi alırız. Kart bilgileriniz bu sitede alınmaz ve saklanmaz; ödeme PayTR'nin güvenli sayfasında yapılır.

## Ne için kullanıyoruz?
Bu bilgileri siparişinizi hazırlamak, kargoya vermek, fatura düzenlemek, sizinle sipariş hakkında iletişim kurmak ve yasal yükümlülüklerimizi yerine getirmek için kullanırız. Kampanya iletisi yalnız izin verdiyseniz gönderilir ve izninizi istediğiniz zaman geri alabilirsiniz.

## Kimlerle paylaşıyoruz?
Bilgileriniz yalnız siparişin gerçekleşmesi için gereken ölçüde kargo firmasıyla, ödeme kuruluşuyla (PayTR) ve yasal zorunluluk hâlinde yetkili kamu kurumlarıyla paylaşılır. Bilgileriniz satılmaz ya da reklam amacıyla üçüncü kişilere verilmez.

## Çerezler
Sitemiz yalnız sepetinizi ve oturumunuzu hatırlamak için zorunlu bir oturum çerezi kullanır. Reklam ya da izleme çerezi kullanılmaz.

## Güvenlik
Site bağlantısı SSL ile şifrelenir. Şifreniz geri çözülemeyecek biçimde saklanır.

## İletişim
Gizlilikle ilgili sorularınız için {EPOSTA} adresine yazabilirsiniz.
METIN],

    'kvkk-aydinlatma-metni' => ['KVKK aydınlatma metni', <<<'METIN'
## Veri sorumlusu
6698 sayılı Kişisel Verilerin Korunması Kanunu ("KVKK") uyarınca kişisel verileriniz, veri sorumlusu sıfatıyla {FIRMA} ({ADRES}) tarafından aşağıda açıklanan kapsamda işlenir.

## İşlenen kişisel veriler
Kimlik (ad soyad, T.C. kimlik no fatura için istenirse), iletişim (telefon, e-posta, adres), müşteri işlem (sipariş, fatura, iade bilgileri), kurumsal üyelikte firma ve vergi bilgileri, işlem güvenliği (IP adresi, giriş kayıtları).

## İşleme amaçları
Siparişin alınması, ödemenin tahsili, ürünün teslimi, faturanın düzenlenmesi, iade ve şikâyetlerin yürütülmesi, üyelik ve HORECA başvurularının değerlendirilmesi, işlem güvenliğinin sağlanması, yasal saklama yükümlülüklerinin yerine getirilmesi ve açık rızanız varsa kampanya iletişimi.

## Hukuki sebepler
KVKK'nın 5. maddesindeki sözleşmenin kurulması ve ifası, hukuki yükümlülüğün yerine getirilmesi, veri sorumlusunun meşru menfaati ve kampanya iletişimi için açık rıza.

## Aktarım
Kişisel verileriniz, yukarıdaki amaçlarla sınırlı olarak kargo şirketlerine, ödeme kuruluşuna (PayTR), hosting hizmet sağlayıcısına, mali müşavire ve yasal zorunluluk hâlinde yetkili kamu kurum ve kuruluşlarına aktarılabilir.

## Toplama yöntemi
Verileriniz bu internet sitesindeki sipariş, üyelik ve iletişim formları aracılığıyla elektronik ortamda toplanır.

## Haklarınız
KVKK'nın 11. maddesi uyarınca kişisel verilerinizin işlenip işlenmediğini öğrenme, bilgi talep etme, amacına uygun kullanılıp kullanılmadığını öğrenme, aktarıldığı üçüncü kişileri bilme, eksik ya da yanlış işlenmişse düzeltilmesini, silinmesini ya da yok edilmesini isteme, itiraz etme ve zararın giderilmesini talep etme haklarına sahipsiniz. Başvurularınızı {EPOSTA} adresine ya da {ADRES} adresine yazılı olarak iletebilirsiniz.
METIN],
];
