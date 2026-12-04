# php-magaza — Saf PHP ile e-ticaret mağazası

Yönetim paneli olan eksiksiz bir online mağaza. **PHP 8.2 + PDO + MariaDB** ile yazıldı; framework ve Composer paketi yok. Kartla ödeme, kargo etiketi, e-posta, SMS ve HORECA (işletmelere özel) katalog içerir.

`demo/` sitesi hayalî bir kavanoz dükkânıdır ("Kavanoz Dükkânı"). Ürünler, fiyatlar ve firma bilgileri örnektir.

🇬🇧 [English README](README.md)

![Vitrin](docs/vitrin.png)

## Özellikler

**Mağaza**
- Kategoriler, ürün aileleri (bir ürünün birden çok gramajı), arama ve stok
- Ücretsiz kargo eşiği olan sepet, üye olmadan sipariş, üye hesapları
- **PayTR iFrame ödeme**: HMAC imzalı bildirim, tutar kontrolü, iki kez işlenmeyen durum değişimi
- **HORECA**: yalnız onaylı işletme üyelerine açılan fiyatsız katalog
- Firma bilgilerinden dolan yasal sayfalar (mesafeli satış, ön bilgilendirme, iade, gizlilik, KVKK)

**Yönetim paneli** (`/yonetim`)
- Duruma göre siparişler (yeni, hazırlanıyor, kargoda, tamamlanan, ödenmemiş)
- Görsel yüklemeli ürünler, kampanya slaytı, kategoriler, sayfalar, üyeler
- Desi kademeli kargo, **Geliver** kargo etiketi
- Tedarikçi XML'inden ürün eşitleme
- İlk girişte rehber tur ve yardım sayfaları

**Altyapı**
- Her formda CSRF, satır içi betik ve stile izin vermeyen sıkı CSP, giriş deneme sınırı, `password_hash`
- GD ile görsel işleme: boyutlandırma, WebP, telefonda net görünsün diye 2 kat boyut
- SMTP e-posta ve SMS (Vatan SMS); yerelde ikisi de dosyaya yazabilir
- Tek `cekirdek/` birden çok mağaza sitesine hizmet eder; her site yalnız kendi ayarını, temasını ve üst bölümünü taşır

## Yerelde çalıştırma (Docker)

```bash
bash araclar/yerel-kur.sh              # .env ve demo/ayar.php (yerel test değerleriyle)
docker compose up -d --build
docker compose exec -u www-data php php araclar/kur.php          # tablolar
docker compose exec -u www-data php php araclar/demo-tohum.php   # demo ürün ve sayfalar
docker compose exec -u www-data php php araclar/yonetici.php admin parolaniz
```

Mağaza: http://localhost:8201 — Panel: http://localhost:8201/yonetim

Uçtan uca test (sepet → sipariş → ödeme bildirimi → e-posta/SMS → HORECA, 31 kontrol):

```bash
bash araclar/akis-testi.sh
```

## Ortam değişkenleri

`.env` (bkz. `.env.ornek`): `VT_ROOT_PAROLA`, `VT_KULLANICI`, `VT_PAROLA`.

Site ayarları (veritabanı, PayTR anahtarları, SMTP, SMS, Geliver) `demo/ayar.php` içinde durur; `demo/ayar.ornek.php`'den üretilir ve depoya girmez.

## Tuzaklar

- Görsel yüklenmiyor / log dosyası oluşmuyor → `demo/gunluk` ya da `demo/public/yuklenen` root'a ait → `docker compose exec php chown -R www-data:www-data demo/gunluk demo/public/yuklenen`.
- Yerelde ödeme çerçevesi açılmıyor → PayTR anahtarları sahte → normal; test imzalı bildirimi kendisi yollar.
- Testte sepet boş dönüyor → `curl ... | head` boruyu erken kapatıp çerezi yazdırmıyor → sayfayı önce değişkene al (`csrf_oku`).

## Lisans

MIT
