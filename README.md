# Drive Venture (E-Commerce)

Aplikasi e-commerce Laravel 10 + Blade untuk Drive Venture.

## Stack
- PHP 8.1+ / Laravel 10
- MySQL/SQLite
- Blade + plain CSS/JS (user), Bootstrap/SB Admin (admin)
- Midtrans Snap + webhook
- RajaOngkir shipping cost
- Laravel scheduler/commands

## Setup lokal
```bash
composer install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env
php artisan migrate
php artisan storage:link
php artisan serve
```

Akses: `http://localhost:8000`

## Environment penting
- `APP_URL` - URL aplikasi.
- `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` - kredensial Midtrans. Setelah ubah, jalankan `php artisan config:clear`.
- `RAJAONGKIR_KEY` - API key RajaOngkir.
- `QUEUE_CONNECTION` - default `sync`; untuk produksi pertimbangkan `database/redis`.
- `CACHE_STORE` / `SESSION_DRIVER` - produksi disarankan `redis`.

## Cron / Scheduler (wajib produksi)
Daftarkan cron:
```bash
* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan:
- `transactions:sync-pending-midtrans --limit=50` setiap 5 menit - sinkron status pending dari Midtrans.
- `transactions:expire-stale-pending --hours=24 --limit=100` tiap jam - verifikasi pending lama ke Midtrans; hanya menerapkan status terminal yang terkonfirmasi (stok direstore oleh flow transaksi).

Manual:
```bash
php artisan transactions:sync-pending-midtrans --limit=50
php artisan transactions:expire-stale-pending --hours=24 --limit=100 --dry-run
php artisan transactions:fix-expired --dry-run
php artisan transactions:fix-expired --restock
```

## Testing
```bash
php artisan test
php artisan test --filter=TransactionOverhaulTest
```

Playwright (jika environment sudah disiapkan):
```bash
npx playwright test --headed
```

## CI
GitHub Actions workflow: `.github/workflows/ci.yml` menjalankan install, migrate sqlite, dan `php artisan test` pada push/PR.

## Deployment checklist
- `APP_ENV=production`, `APP_DEBUG=false`.
- Set `APP_URL`, DB, Midtrans, RajaOngkir, mail.
- Jalankan `php artisan migrate --force`, `php artisan storage:link`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
- Pastikan permission `storage/` dan `bootstrap/cache/` writable.
- Pasang cron `schedule:run`.
- Jika pakai queue non-sync, jalankan worker (Supervisor/systemd): `php artisan queue:work --tries=3`.
- Aktifkan HTTPS, secure cookie/session, dan backup DB + `storage/app/public`.

## Docker (dev/ops dasar)
```bash
docker compose up --build
```
Service: `app` (php-fpm), `web` (nginx :8000), `db` (mysql), `redis`, `worker` (queue), `scheduler`.

Set `.env` untuk container DB/redis sesuai `docker-compose.yml`.

## Backup & recovery
- Script: `./scripts/backup.sh ./backups` (membaca `.env`, dump DB + arsip `storage/app/public`).
- **Database**: backup harian (mysqldump/managed DB snapshot). Uji restore berkala.
- **Files**: backup `storage/app/public` (gambar produk/chat/review).
- **Rollback**: simpan release/artifact sebelumnya; rollback code + migrate hanya jika aman. Jangan restore DB sembarangan tanpa memahami dampak transaksi.

## Health check
- `GET /up` mengembalikan JSON status sederhana.

## Catatan operasional
- Lihat `docs/RUNBOOK.md` untuk runbook Midtrans/RajaOngkir/stok/backup.
- **Midtrans 401**: cek Server/Client key sandbox/production yang sesuai, jalankan `config:clear`, pastikan IP whitelist Midtrans tidak memblokir server.
- **RajaOngkir 429/quota**: tunggu reset quota atau upgrade plan.
- **Stok/reservasi**: snap token membuat transaksi pending dan mereservasi stok. Jika Snap gagal dibuat, reservasi dilepas. Status terminal Midtrans akan merestore stok melalui callback/sync.
- **Upload**: gambar produk dibatasi ke jpeg/png/jpg/gif/webp; chat/review memiliki validasi mime/size. Jangan izinkan SVG publik tanpa sanitasi.
- **Static analysis**: `phpstan.neon.dist` disiapkan untuk Larastan (install package terpisah bila diperlukan).

## Struktur project
```text
app/
  Console/Commands/      # Command scheduler/maintenance transaksi
  Http/Controllers/      # Admin, User, Api, Auth controllers
  Models/                # Eloquent models
  Policies/              # Authorization policies
  Services/              # Business services (Midtrans sync, dll.)
  Support/               # Helper/support classes
config/                  # Konfigurasi Laravel/app
database/
  migrations/            # Skema DB
  seeders/ factories/    # Data awal & factory test
docs/                    # Runbook, audit, schema, dokumen operasional
public/                  # Public assets (css, js, images, libs)
resources/views/         # Blade views (admin, user, components, layouts)
routes/
  web.php                # Entry routes
  app/ public/ config/   # Route groups terpisah
scripts/                 # Script ops (backup, dll.)
tests/
  Feature/ Unit/ e2e/    # PHPUnit + Playwright
```

## Struktur penting
- `app/Http/Controllers/Api/MidtransController.php` - Snap token, callback, reservasi stok.
- `app/Http/Controllers/User/CheckoutController.php` - checkout/createTransaction idempotent.
- `app/Models/Transaction.php` - status/payment transition, stock restore.
- `app/Services/MidtransPaymentSync.php` - sync pending Midtrans.
- `app/Console/Commands/*` - sync/expire/fix transaksi.
