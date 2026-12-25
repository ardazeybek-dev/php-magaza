# php-magaza — E-commerce store in plain PHP

[![CI](https://github.com/ardazeybek-dev/php-magaza/actions/workflows/ci.yml/badge.svg)](https://github.com/ardazeybek-dev/php-magaza/actions/workflows/ci.yml)

A complete online store with an admin panel, written in **plain PHP 8.2 + PDO + MariaDB**, with no framework and no Composer packages. It includes card payment, cargo labels, email, SMS and a B2B (HORECA) catalog.

The `demo/` site is a made-up jar shop ("Kavanoz Dükkânı"). All of its products, prices and company details are examples.

🇹🇷 [Türkçe README](README.tr.md)

| Storefront | Product |
|---|---|
| ![Storefront](docs/vitrin.png) | ![Product](docs/urun.png) |
| **Admin: orders** | **Admin: products** |
| ![Orders](docs/panel-siparisler.png) | ![Products](docs/panel-urunler.png) |

## Features

**Store**
- Product catalog with categories, product families (one product in several sizes), search and stock
- Cart with free-cargo threshold, guest checkout, member accounts
- **PayTR iFrame payment**: HMAC-signed notification check, amount check, idempotent status change
- **HORECA**: a price-free B2B catalog that opens only to approved business members
- Legal pages (distance sales contract, pre-sale form, returns, privacy, KVKK) filled from company settings

**Admin panel** (`/yonetim`)
- Orders by status (new, preparing, in cargo, done, unpaid)
- Products with image upload, campaigns slider, categories, pages, members
- Cargo by desi tiers, **Geliver** cargo label integration
- XML product sync from a supplier feed
- Guided first-time tour and help pages

**Under the hood**
- CSRF on every form, strict CSP (no inline script or style), login rate limit, `password_hash`
- Image pipeline with GD: resize, WebP + fallback, 2× sizes for sharp phones
- SMTP email and SMS (Vatan SMS); both can write to log files locally
- One `cekirdek/` (core) shared by any number of store sites; each site has only its own config, theme and header

## Run locally (Docker)

```bash
bash araclar/yerel-kur.sh              # creates .env and demo/ayar.php with local test values
docker compose up -d --build
docker compose exec -u www-data php php araclar/kur.php          # tables
docker compose exec -u www-data php php araclar/demo-tohum.php   # demo products and pages
docker compose exec -u www-data php php araclar/yonetici.php admin your-password
```

Store: http://localhost:8201 — Admin: http://localhost:8201/yonetim

End-to-end test (cart → order → payment notification → email/SMS → HORECA, 35 checks):

```bash
bash araclar/akis-testi.sh
```

## Environment variables

`.env` (see `.env.ornek`): `VT_ROOT_PAROLA`, `VT_KULLANICI`, `VT_PAROLA`.

Site settings (database, PayTR keys, SMTP, SMS, Geliver token) live in `demo/ayar.php`, created from `demo/ayar.ornek.php`. This file is git-ignored.

## Folder structure

```
cekirdek/          shared core
  magaza/          storefront: pages, cart, PayTR, Geliver, email, SMS, XML
  panel/           admin panel
  varlik/          panel CSS/JS
demo/              one store site
  public/          web root (index.php, assets)
  sayfa/           site-specific templates (header)
  magaza-ayar.php  brand, order prefix, cargo defaults
araclar/           install, seed, admin user, end-to-end test
docker/            PHP 8.2 + Apache image, MariaDB init
```

## Notes

- Web user must own `demo/gunluk/` and `demo/public/yuklenen/`; if they were created by root, run `docker compose exec php chown -R www-data:www-data demo/gunluk demo/public/yuklenen`.
- Local PayTR keys are fake, so the payment iFrame does not open; the test sends signed notifications itself.

## License

MIT
