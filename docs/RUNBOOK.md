# Runbook Operasional

## Midtrans
- **401 Unauthorized**: cek `MIDTRANS_SERVER_KEY/CLIENT_KEY` sesuai environment, `php artisan config:clear`, pastikan IP whitelist server.
- **Callback tidak masuk**: cek endpoint `/api/midtrans/callback`, log `storage/logs/laravel.log`, jalankan `php artisan transactions:sync-pending-midtrans --limit=50`.
- **Pending stale**: `php artisan transactions:expire-stale-pending --hours=24 --dry-run` (hanya status terminal terkonfirmasi Midtrans).

## RajaOngkir
- **429 quota exceeded**: tunggu reset quota / upgrade plan. Cek config `rajaongkir.origin` dan key.

## Stok / Reservasi
- Stok direduksi saat Snap Token dibuat (reservasi pending). Jika Snap gagal dibuat, reservasi dilepas.
- Cek transaksi menggantung: `php artisan transactions:fix-expired --dry-run`.

## Backup & Restore
- Backup: `./scripts/backup.sh ./backups`
- Restore DB: import SQL dump ke DB yang sesuai, lalu verifikasi app.
- Restore storage: ekstrak `storage-*.tar.gz` ke `storage/app/public`, jalankan `php artisan storage:link` jika perlu.

## Incident cepat
1. Cek `/up`
2. Cek `storage/logs/laravel.log`
3. Cek DB koneksi, queue worker, scheduler cron
4. Untuk payment issue: jangan ubah status settlement manual tanpa verifikasi Midtrans
