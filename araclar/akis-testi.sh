#!/usr/bin/env bash
# Demo mağaza uçtan uca akış testi (yerel): sepet, ödeme formu, PayTR bildirimi, sonuç sayfası, HORECA.
# araclar/yerel-kur.sh ayar.php'ye sahte PayTR anahtarı yazar. Kullanım: bash araclar/akis-testi.sh   (Docker açık, mağaza 8201'de)
set -uo pipefail
cd "$(dirname "$0")/.."

A=http://localhost:8201
K=$(mktemp)
GECTI=0; KALDI=0
ok() { if [ "$1" = "$2" ]; then echo "  geçti: $3"; GECTI=$((GECTI+1)); else echo "  KALDI: $3 (beklenen '$2', gelen '$1')"; KALDI=$((KALDI+1)); fi; }
sql() { MSYS_NO_PATHCONV=1 docker compose exec -T vt sh -c "mariadb -N -uroot -p\"\$MARIADB_ROOT_PASSWORD\" magaza_demo -e \"$1\""; }
# Sayfa önce değişkene alınır: "curl | head" boruyu erken kapatırsa curl çerez dosyasını yazamadan biter.
csrf_oku() { local s; s=$(curl -s -b "$1" -c "$1" "$A$2"); printf '%s' "$s" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
csrf() { csrf_oku "$K" "$1"; }
# Ödeme sayfasından csrf ile müşterinin gördüğü özetin izini birlikte alır.
odeme_alanlari() { local s; s=$(curl -s -b "$K" -c "$K" "$A/odeme"); printf 'csrf=%s&ozet=%s' "$(printf '%s' "$s" | sed -n 's/.*name="csrf" value="\([a-f0-9]*\)".*/\1/p' | head -1)" "$(printf '%s' "$s" | sed -n 's/.*name="ozet" value="\([a-f0-9]*\)".*/\1/p' | head -1)"; }

URUN=$(sql "SELECT id FROM urunler WHERE slug='cilek-receli-380-gr'")
sql "UPDATE urunler SET stok = 10 WHERE id = $URUN"

echo "1) Sepet"
T=$(csrf /urun/cilek-receli-380-gr)
J=$(curl -s -b "$K" -c "$K" -H 'Accept: application/json' -d "csrf=$T&islem=ekle&urun=$URUN&adet=3" "$A/sepet")
ok "$(echo "$J" | grep -o '"adet":[0-9]*')" '"adet":3' "sepete 3 adet eklendi"
ok "$(curl -s -o /dev/null -w '%{http_code}' -b "$K" -c "$K" -d "csrf=yanlis&islem=ekle&urun=$URUN&adet=1" "$A/sepet")" 303 "yanlış CSRF yönlendirilir"
ok "$(curl -s -b "$K" "$A/sepet" | grep -c '630 TL')" 2 "sepette ara toplam 630 TL (eşik altı, kargo var)"

echo "2) Ödeme formu"
T=$(odeme_alanlari)
ok "$(curl -s -b "$K" -c "$K" -d "$T&ad_soyad=Test+Kisi&eposta=t%C3%BCrk%40ornek.com&telefon=05321234567&il=Ankara&ilce=Merkez&adres=Deneme+mah.+1+sok.+no+2&fatura_tur=bireysel&fatura_ayni=1&odeme=kart&sozlesme=1" "$A/odeme" | grep -c 'Türkçe harf')" 1 "Türkçe harfli e-posta reddedildi"
ok "$(curl -s -b "$K" -c "$K" -d "$T&ad_soyad=Test+Kisi&eposta=test%40ornek.com&telefon=05321234567&il=Ankara&ilce=Merkez&adres=Deneme+mah.+1+sok.+no+2&fatura_tur=bireysel&fatura_ayni=1&odeme=kart" "$A/odeme" | grep -c 'id="sozlesme-hata"')" 1 "sözleşme onaysız reddedildi"
YER=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$K" -c "$K" -d "$T&ad_soyad=Test+Kisi&eposta=test%40ornek.com&telefon=05321234567&il=Ankara&ilce=Merkez&adres=Deneme+mah.+1+sok.+no+2&fatura_tur=kurumsal&fatura_ad=Deneme+Ltd&vergi_dairesi=Ankara&vergi_no=1234567890&fatura_ayni=1&odeme=kart&sozlesme=1" "$A/odeme")
NO=$(echo "$YER" | sed -n 's/.*no=\([A-Z0-9]*\).*/\1/p')
ok "$(echo "$YER" | grep -c '/odeme/ode?no=KD')" 1 "sipariş oluştu, ödeme sayfasına gidiyor ($NO)"
ok "$(sql "SELECT CONCAT(durum,'|',toplam,'|',kargo,'|',fatura_tur) FROM siparisler WHERE no='$NO'")" 'odeme_bekliyor|755.00|125.00|kurumsal' "sipariş satırı doğru (630 + 125 kargo)"
CSP=$(curl -s -D - -o /dev/null -b "$K" "$YER" | grep -i '^content-security-policy')
ok "$(echo "$CSP" | grep -c "frame-src https://www.google.com 'self' https://www.paytr.com")" 1 "ödeme sayfası CSP'si PayTR çerçevesine izin veriyor"

echo "3) PayTR bildirimi"
imza() { printf '%s' "$1yerel-test-tuz$2$3" | openssl dgst -sha256 -hmac 'yerel-test-anahtar' -binary | base64; }
H=$(imza "$NO" success 75500)
ok "$(curl -s -d "merchant_oid=$NO&status=success&total_amount=75500&payment_amount=75500&payment_type=card&test_mode=1" --data-urlencode "hash=x$H" "$A/odeme/bildirim")" 'PAYTR notification failed: bad hash' "bozuk imza reddedildi"
ok "$(sql "SELECT durum FROM siparisler WHERE no='$NO'")" odeme_bekliyor "bozuk imzada durum değişmedi"
HY=$(imza "$NO" success 100)
ok "$(curl -s -d "merchant_oid=$NO&status=success&total_amount=100&payment_amount=100&payment_type=card&test_mode=1" --data-urlencode "hash=$HY" "$A/odeme/bildirim")" OK "yanlış tutar: OK döner"
ok "$(sql "SELECT durum FROM siparisler WHERE no='$NO'")" odeme_bekliyor "yanlış tutarda ödendi yapılmadı"
ok "$(grep -c '^Konu: Ödeme tutarı uyuşmuyor' demo/gunluk/eposta.log 2>/dev/null | awk '{print ($1>0)?"var":"yok"}')" var "tutar uyuşmazlığı mağazaya e-postayla bildirildi"
# Ödeme anında stok, sepetteki adetten az: eskiden INT - INT UNSIGNED taşıp ödenmiş siparişi geri alıyordu
sql "UPDATE urunler SET stok=1 WHERE id=$URUN"
ok "$(curl -s -d "merchant_oid=$NO&status=success&total_amount=75500&payment_amount=75500&payment_type=card&test_mode=1" --data-urlencode "hash=$H" "$A/odeme/bildirim")" OK "doğru bildirim OK"
ok "$(curl -s -d "merchant_oid=$NO&status=success&total_amount=75500&payment_amount=75500&payment_type=card&test_mode=1" --data-urlencode "hash=$H" "$A/odeme/bildirim")" OK "tekrar gelen bildirim OK"
ok "$(sql "SELECT CONCAT(s.durum,'|',u.stok) FROM siparisler s JOIN urunler u ON u.id=$URUN WHERE s.no='$NO'")" 'odendi|0' "stoktan fazla adette de ödendi, stok 0'da durdu (1 - 3)"
ok "$(grep -c "^Konu: .*$NO" demo/gunluk/eposta.log 2>/dev/null)" 2 "ödeme e-postası müşteriye ve mağazaya bir kez gitti (yerelde eposta_dosyaya)"
ok "$(grep "$NO" demo/gunluk/sms.log 2>/dev/null | grep -vcE 'uyuşmuyor|Stok yetmedi')" 2 "ödeme SMS'i müşteriye ve mağazaya bir kez gitti (yerelde sms dosyaya)"
ok "$(grep "$NO" demo/gunluk/sms.log | grep -c ' 5321234567 ')" 1 "müşteri numarası 5XXXXXXXXX biçiminde"

ok "$(grep -c "^Konu: Stok yetmedi" demo/gunluk/eposta.log)" 1 "stoktan fazla satış mağazaya bir kez bildirildi"
ok "$(grep "$NO" demo/gunluk/eposta.log | grep -c '3 istendi, 1 vardı')" 1 "bildirimde eksik adet yazıyor"

echo "4) Sonuç sayfası"
E=$(sql "SELECT erisim FROM siparisler WHERE no='$NO'")
ok "$(curl -s -b "$K" -c "$K" "$A/odeme/sonuc?no=$NO&e=$E" | grep -c 'Teşekkürler')" 1 "sonuç sayfası teşekkür ediyor"
ok "$(curl -s -o /dev/null -w '%{http_code}' "$A/odeme/sonuc?no=$NO&e=yanlis")" 404 "yanlış erişim anahtarı 404"
ok "$(curl -s -b "$K" "$A/sepet" | grep -c 'Sepetiniz boş')" 1 "başarılı dönüşte sepet boşaldı"
ok "$(curl -s -H 'Sec-Fetch-Dest: iframe' "$A/odeme/sonuc?no=$NO&e=$E" | grep -c 'target="_top"')" 1 "çerçeve içinden gelen dönüş üst pencereye yönlendiriyor"

echo "5) HORECA"
HS=cicek-bali-teneke-5-kg-horeca
ok "$(curl -s -o /dev/null -w '%{http_code}' "$A/urun/$HS")" 404 "misafir HORECA ürününü göremez"
ok "$(curl -s "$A/sitemap.xml" | grep -c horeca-)" 0 "site haritasında HORECA ürünü yok"
ok "$(curl -s "$A/urunler?q=teneke" | grep -c 'kg-horeca')" 0 "aramada HORECA ürünü çıkmaz"
K2=$(mktemp)
T=$(csrf_oku "$K2" "/kayit?tur=horeca")
EP="horeca$RANDOM@ornek.com"
curl -s -o /dev/null -b "$K2" -c "$K2" -d "csrf=$T&firma_unvan=Deneme+Otel&firma_turu=Otel&vergi_dairesi=Ankara&vergi_no=1234567890&il=Ankara&ilce=Merkez&adres=Otel+cad.+no+5+Merkez&ad_soyad=Yetkili+Kisi&eposta=$EP&telefon=05321234567&parola=gizligizli1&kvkk=1" "$A/kayit?tur=horeca"
ok "$(sql "SELECT horeca FROM uyeler WHERE eposta='$EP'")" bekliyor "HORECA başvurusu onay bekliyor"
ok "$(curl -s -o /dev/null -w '%{http_code}' -b "$K2" "$A/urun/$HS")" 404 "onaysız üye HORECA ürününü göremez"
sql "UPDATE uyeler SET horeca='onayli' WHERE eposta='$EP'"
ok "$(curl -s -o /dev/null -w '%{http_code}' -b "$K2" "$A/urun/$HS")" 200 "onaylı üye HORECA ürününü görür"
ok "$(curl -s -b "$K2" "$A/horeca" | grep -c 'class="horeca-urun"')" 2 "onaylı üyeye 2 ürün ailesi listelenir"
ok "$(curl -s -b "$K2" "$A/urun/$HS" | grep -c 'class="fiyat"')" 0 "HORECA ürününde fiyat yok"

echo "6) Panelden iptal"
K3=$(mktemp)
YP=$(openssl rand -hex 12)
MSYS_NO_PATHCONV=1 docker compose exec -T -u www-data php php araclar/yonetici.php akistesti "$YP" > /dev/null
T=$(csrf_oku "$K3" /yonetim/giris)
curl -s -o /dev/null -b "$K3" -c "$K3" -d "csrf=$T&kullanici=akistesti&parola=$YP" "$A/yonetim/giris"
SID=$(sql "SELECT id FROM siparisler WHERE no='$NO'")
T=$(csrf_oku "$K3" "/yonetim/siparisler?id=$SID")
curl -s -o /dev/null -b "$K3" -c "$K3" -d "csrf=$T&islem=kaydet&durum=iptal" "$A/yonetim/siparisler?id=$SID"
ok "$(sql "SELECT durum FROM siparisler WHERE id=$SID")" iptal "ödenmiş sipariş panelden iptal edildi"
ok "$(curl -s -b "$K3" -c "$K3" "$A/yonetim/siparisler?id=$SID" | grep -c 'Stok kendiliğinden artmaz')" 1 "iptalde stok hatırlatması çıkıyor"

echo "7) Sahip sayfadayken gelen ödeme"
ode() { curl -s -d "merchant_oid=$1&status=success&total_amount=$2&payment_amount=$2&payment_type=card&test_mode=1" --data-urlencode "hash=$(imza "$1" success "$2")" "$A/odeme/bildirim"; }
kaydet() { curl -s -o /dev/null -b "$K3" -c "$K3" -d "csrf=$(csrf_oku "$K3" "/yonetim/siparisler?id=$1")&islem=kaydet&$2" "$A/yonetim/siparisler?id=$1"; }
satir() { sql "SELECT CONCAT(s.durum,'|',s.panel_notu,'|',u.stok) FROM siparisler s JOIN urunler u ON u.id=$URUN WHERE s.id=$1"; }
sql "UPDATE urunler SET stok = 10 WHERE id = $URUN"
NO2=AKIS$RANDOM$RANDOM
sql "INSERT INTO siparisler (no, erisim, odeme, ad_soyad, eposta, telefon, il, ilce, adres, fatura_tur, fatura_ad, tc_no, vergi_dairesi, vergi_no, fatura_adres, musteri_notu, ara_toplam, kargo, toplam, desi, ip) SELECT '$NO2', erisim, odeme, ad_soyad, eposta, telefon, il, ilce, adres, fatura_tur, fatura_ad, tc_no, vergi_dairesi, vergi_no, fatura_adres, musteri_notu, ara_toplam, kargo, toplam, desi, ip FROM siparisler WHERE id=$SID"
SID2=$(sql "SELECT id FROM siparisler WHERE no='$NO2'")
sql "INSERT INTO siparis_kalemleri (siparis_id, urun_id, ad, kod, birim_fiyat, adet, desi) SELECT $SID2, urun_id, ad, kod, birim_fiyat, adet, desi FROM siparis_kalemleri WHERE siparis_id=$SID"
kaydet "$SID2" 'onceki=odeme_bekliyor&durum=hazirlaniyor'
ok "$(satir "$SID2")" 'odeme_bekliyor||10' "ödenmemiş sipariş stok düşmeden hazırlanıyor yapılamaz"
ode "$NO2" 75500 > /dev/null
kaydet "$SID2" 'onceki=odeme_bekliyor&durum=odeme_bekliyor&panel_notu=kapida+ara'
ok "$(satir "$SID2")" 'odendi|kapida ara|7' "not kaydedildi, bu arada gelen ödeme silinmedi"
kaydet "$SID2" 'onceki=odeme_bekliyor&durum=iptal'
ok "$(satir "$SID2")" 'odendi|kapida ara|7' "eski sayfadan iptal, yeni ödenen siparişi iptal etmez"
kaydet "$SID2" 'onceki=odendi&durum=odeme_bekliyor'
ok "$(satir "$SID2")" 'odendi|kapida ara|7' "ödenmiş sipariş yeniden ödeme bekler yapılamaz"
kaydet "$SID2" 'onceki=odendi&durum=hazirlaniyor'
ok "$(sql "SELECT durum FROM siparisler WHERE id=$SID2")" hazirlaniyor "ödenmiş sipariş hazırlanıyor yapıldı"
sql "DELETE FROM yoneticiler WHERE kullanici_adi='akistesti'"
rm -f "$K3"

echo "8) Müşteri özeti okurken sepet değişirse"
FORM='ad_soyad=Test+Kisi&eposta=ozet%40ornek.com&telefon=05321234567&il=Ankara&ilce=Merkez&adres=Deneme+mah.+1+sok.+no+2&fatura_tur=bireysel&fatura_ayni=1&odeme=kart&sozlesme=1'
FIYAT=$(sql "SELECT fiyat FROM urunler WHERE id = $URUN")
siparis_say() { sql "SELECT COUNT(*) FROM siparisler WHERE eposta='ozet@ornek.com'"; }
sql "DELETE FROM siparisler WHERE eposta='ozet@ornek.com'"
sql "UPDATE urunler SET stok = 5 WHERE id = $URUN"
curl -s -o /dev/null -b "$K" -c "$K" -d "csrf=$(csrf /urun/cilek-receli-380-gr)&islem=ekle&urun=$URUN&adet=3" "$A/sepet"
T=$(odeme_alanlari)
sql "UPDATE urunler SET fiyat = fiyat + 50 WHERE id = $URUN"
S=$(curl -s -b "$K" -c "$K" -d "$T&$FORM" "$A/odeme")
ok "$(siparis_say)" 0 "fiyat değişince eski özetle sipariş yazılmadı"
ok "$(echo "$S" | grep -c 'Sepetiniz az önce değişti')" 1 "müşteriye sepetin değiştiği söylendi"
T=$(odeme_alanlari)
sql "UPDATE urunler SET stok = 2 WHERE id = $URUN"
S=$(curl -s -b "$K" -c "$K" -d "$T&$FORM" "$A/odeme")
ok "$(siparis_say)" 0 "stok azalınca eksik adetle sipariş yazılmadı"
ok "$(echo "$S" | grep -c 'stokta 2 adet kaldı')" 1 "kalan adet yazıyor"
T=$(odeme_alanlari)
curl -s -o /dev/null -b "$K" -c "$K" -d "$T&$FORM" "$A/odeme"
ok "$(siparis_say)" 1 "güncel özet onaylanınca sipariş yazıldı"
T=$(odeme_alanlari)
sql "UPDATE urunler SET stok = 0 WHERE id = $URUN"
curl -s -o /dev/null -b "$K" -c "$K" -d "$T&$FORM" "$A/odeme"
ok "$(curl -s -b "$K" -c "$K" "$A/sepet" | grep -c 'Satıştan kalkan ürünler sepetinizden çıkarıldı')" 1 "biten ürün sepetten düşünce nedeni yazıyor"
sql "UPDATE urunler SET fiyat = $FIYAT WHERE id = $URUN"
sql "DELETE FROM siparisler WHERE eposta='ozet@ornek.com'"

echo "9) Tedarikçi XML'indeki sayılar"
xml_sayi() { MSYS_NO_PATHCONV=1 docker compose exec -T -u www-data php php -r 'require "cekirdek/magaza/xml.php"; foreach (array_slice($argv, 1) as $a) { $c[] = xml_sayi($a); } echo implode(" ", $c);' -- "$@"; }
ok "$(xml_sayi 12.90 12,90 1.250,50 1,250.50 '1250,5 TL' 12.9000 yok '')" '12.9 12.9 1250.5 1250.5 1250.5 12.9 0 0' "virgüllü fiyat kuruşunu ve binliğini kaybetmiyor"

sql "UPDATE urunler SET stok = NULL WHERE id = $URUN"
rm -f "$K" "$K2"
echo "Sonuç: $GECTI geçti, $KALDI kaldı"
[ "$KALDI" -eq 0 ]
