<?php
declare(strict_types=1);

function vt(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $v = AYAR['vt'];
        $pdo = new PDO(
            'mysql:host=' . $v['host'] . ';dbname=' . $v['ad'] . ';charset=utf8mb4',
            $v['kullanici'],
            $v['parola'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_turkish_ci, time_zone = '+03:00'");
    }
    return $pdo;
}

/**
 * Canlı veritabanını kodun beklediği şemaya getirir; panel girişinde bir kez çalışır.
 * Yeni adım eklerken sona ekle; sürüm numarası adım sayısıdır.
 */
function sema_guncelle(): void
{
    $adimlar = [
        // 1: Uzun yazılara sınır koyma, kısa tanıtım ve notları büyüt.
        static function (PDO $vt, callable $var): void {
            $vt->exec('ALTER TABLE sayfalar MODIFY icerik MEDIUMTEXT NOT NULL');
            if ($var('faaliyetler')) {
                $vt->exec("ALTER TABLE faaliyetler MODIFY ozet VARCHAR(2000) NOT NULL DEFAULT '', MODIFY icerik MEDIUMTEXT NOT NULL");
            }
            if ($var('galeri')) {
                $vt->exec("ALTER TABLE galeri MODIFY aciklama VARCHAR(300) NOT NULL DEFAULT ''");
            }
            if ($var('urunler')) {
                $vt->exec("ALTER TABLE urunler MODIFY kisa VARCHAR(2000) NOT NULL DEFAULT ''");
            }
            if ($var('siparisler')) {
                $vt->exec("ALTER TABLE siparisler MODIFY panel_notu VARCHAR(5000) NOT NULL DEFAULT ''");
            }
        },
        // 2: Mağazalarda kampanya görselleri (ana sayfa ve ürünler sayfasındaki slayt).
        static function (PDO $vt, callable $var): void {
            if (!$var('urunler')) {
                return;
            }
            $vt->exec(<<<'SQL'
                CREATE TABLE IF NOT EXISTS kampanyalar (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  yer ENUM('ana','urunler') NOT NULL DEFAULT 'ana',
                  baslik VARCHAR(160) NOT NULL,
                  dugme VARCHAR(40) NOT NULL DEFAULT '',
                  baglanti VARCHAR(255) NOT NULL DEFAULT '',
                  gorsel CHAR(24) NOT NULL,
                  gorsel_mobil CHAR(24) NULL,
                  baslangic DATE NULL,
                  bitis DATE NULL,
                  sira INT NOT NULL DEFAULT 0,
                  aktif TINYINT(1) NOT NULL DEFAULT 1,
                  KEY yer_sira (yer, aktif, sira)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci
                SQL);
        },
        // 3: Kampanyada hareketli görsel (MP4). gorsel artık videonun kapak resmi; kapaksız video da olur.
        static function (PDO $vt, callable $var): void {
            if (!$var('kampanyalar')) {
                return;
            }
            $s = $vt->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'kampanyalar' AND column_name = 'video'");
            $vt->exec('ALTER TABLE kampanyalar MODIFY gorsel CHAR(24) NULL'
                . ((int) $s->fetchColumn() === 0 ? ', ADD COLUMN video CHAR(24) NULL AFTER gorsel_mobil, ADD COLUMN video_mobil CHAR(24) NULL AFTER video' : ''));
        },
    ];
    $simdiki = (int) ayar('sema_surum', '0');
    if ($simdiki >= count($adimlar)) {
        return;
    }
    $vt = vt();
    $var = static function (string $tablo) use ($vt): bool {
        $s = $vt->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $s->execute([$tablo]);
        return (bool) $s->fetchColumn();
    };
    try {
        for ($i = $simdiki; $i < count($adimlar); $i++) {
            $adimlar[$i]($vt, $var);
            ayar_yaz('sema_surum', (string) ($i + 1));
        }
    } catch (Throwable $h) {
        // Göç yarım kalsa da panel açılsın; bir sonraki girişte yeniden dener.
        error_log('Şema güncellemesi: ' . $h->getMessage());
    }
}
