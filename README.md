# Drive Venture (E-Commerce Laravel)

Drive Venture adalah aplikasi e-commerce berbasis **Laravel 10** (Blade) untuk jual-beli produk fashion/outfit dengan fitur checkout pembayaran (Midtrans), ongkir (RajaOngkir), chat buyer–seller, notifikasi, dan panel admin.

## Fitur Utama

### Toko (User)
- Katalog produk, filter kategori, pencarian, halaman produk (AJAX/filter + pagination)
- Keranjang, checkout, daftar alamat (autocomplete wilayah/destinasi)
- Pembayaran via **Midtrans** (Snap) dan riwayat transaksi
- **Chat buyer–seller**: polling, kirim gambar, ambil foto dari kamera (webcam), preview gambar, centang baca (abu/biru seperti WhatsApp), widget chat di storefront
- **Notifikasi** popup (status pengiriman, pesan chat, dsb.)
- **Review & rating** produk (termasuk gambar), balasan admin, filter review

### Admin
- Dashboard, manajemen kategori & produk, transaksi
- **Chat admin** (inbox + balasan, gambar/kamera)
- Notifikasi, pengaturan toko/sistem (lihat halaman System Settings)
- Mode gelap (persisten di browser)

## Tech Stack
- **Backend**: PHP 8.1+, Laravel 10
- **Frontend**: Blade, Bootstrap 4/5 (sesuai template), jQuery, CSS kustom (CozaStore + kustom admin)
- **DB**: SQLite / MySQL (sesuai konfigurasi `.env`)
- **Integrasi**: Midtrans, RajaOngkir (API key di `.env`)
- **Test**: PHPUnit, Playwright (E2E; optional)

## Persyaratan
- PHP 8.1+ (dengan ekstensi umum Laravel)
- Composer
- Node.js & npm (jika pakai Vite/asset build; proyek juga bisa berjalan dengan aset yang sudah ada di `public/` — sesuaikan kebutuhan)
- Database (MySQL direkomendasikan untuk produksi; SQLite bisa untuk local/testing sederhana)

## Instalasi (Local)

```bash
git clone <repo-url> e-commerce
cd e-commerce
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database dan variabel penting di `.env`, contoh minimal:

```env
APP_NAME="Drive Venture"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=drive_venture
DB_USERNAME=root
DB_PASSWORD=

# Midtrans (sandbox/production)
MIDTRANS_SERVER_KEY=...
MIDTRANS_CLIENT_KEY=...
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true

# RajaOngkir (opsional, tergantung fitur ongkir)
RAJAONGKIR_API_KEY=...
```

Jalankan migrasi (dan seeder jika ada):

```bash
php artisan migrate
# php artisan db:seed
```

Buat symlink storage (untuk gambar produk/review/chat):

```bash
php artisan storage:link
```

Jalankan server:

```bash
php artisan serve
```

Buka: `http://localhost:8000`

## Catatan Penting
- **Midtrans**: jika callback/redirect bermasalah, pastikan `APP_URL` sesuai dan kunci sandbox/production valid. Setelah ubah `.env`, jalankan `php artisan config:clear`.
- **RajaOngkir**: batas kuota harian dapat menyebabkan error (429). Tunggu reset atau naikkan paket sesuai kebutuhan.
- Chat & notifikasi menggunakan **polling** (tanpa WebSocket) pada implementasi saat ini.

## Testing

```bash
# PHPUnit
php artisan test

# Playwright (jika sudah disetup)
npm install
npx playwright install
npm run test:e2e
```

## Struktur Singkat (ringkas)
- `app/Http/Controllers` — User/Admin/API controllers
- `resources/views` — Blade (user + admin)
- `routes/web.php`, `routes/api.php` — routing
- `database/migrations` — skema database

## Lisensi
Proyek ini mengikuti lisensi yang tercantum pada `composer.json` / repositori (default template Laravel: MIT), kecuali ditentukan lain oleh pemilik repositori.