#!/usr/bin/env bash
# Yerel ortam dosyalarını üretir: .env ve demo/ayar.php (yerelde sahte PayTR anahtarı, e-posta ve SMS dosyaya). Var olanın üstüne yazmaz.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ ! -f .env ]; then
  printf 'VT_ROOT_PAROLA=%s\nVT_KULLANICI=magaza\nVT_PAROLA=%s\n' "$(openssl rand -hex 16)" "$(openssl rand -hex 16)" > .env
fi
. ./.env
if [ ! -f demo/ayar.php ]; then
  sed -e "s/__HOST__/vt/" -e "s/__AD__/magaza_demo/" -e "s/__KULLANICI__/$VT_KULLANICI/" -e "s/__PAROLA__/$VT_PAROLA/" \
      -e "s/'hata_goster' => false/'hata_goster' => true/" \
      -e "s/'merchant_id' => '', 'key' => '', 'salt' => ''/'merchant_id' => '999999', 'key' => 'yerel-test-anahtar', 'salt' => 'yerel-test-tuz'/" \
      -e "s/'eposta_dosyaya' => false/'eposta_dosyaya' => true/" \
      -e "s/'dosyaya' => false/'dosyaya' => true/" \
      -e "s/'magaza_tel' => ''/'magaza_tel' => '0555 000 00 00'/" \
      demo/ayar.ornek.php > demo/ayar.php
fi
echo "Yerel ayarlar hazır."
