# Panduan Deployment — `village-cms` (Docker & Wasmer)

Website produksi live di **https://desakertajaya.web.id** berjalan menggunakan container Docker (`PHP 8.4 + Apache`) pada **Wasmer** (tracking branch `main`) dengan database PostgreSQL.

## 1. Arsitektur Build Docker (`Dockerfile`)
Build menggunakan 3 stage:
1. **`vendor` (`composer:2`):** `composer install --no-dev --no-scripts` (dibutuhkan stage Vite karena `resources/css/filament/admin/theme.css` mengimpor CSS dari `vendor/filament`).
2. **`assets` (`node:22-alpine`):** `npm ci` -> `npm run build && rm -f public/hot`.
3. **`runtime` (`php:8.4-apache`):**
   - Ekstensi PHP wajib (diverifikasi saat build, fail-closed): `pdo_pgsql`, `intl`, `gd` (JPEG/WebP/FreeType), `exif`, `zip`, `mbstring`, `bcmath`, `Zend OPcache`. `pdo_mysql` **dilarang** terpasang.
   - Apache listen pada `$PORT` (default `10000`) dengan document root `/var/www/html/public`.
   - OPcache dikonfigurasi melalui `docker/php/opcache.ini`.
   - `php artisan package:discover` & `php artisan filament:assets` dijalankan saat build; `public/storage` di-symlink ke `storage/app/public`.

## 2. Urutan Boot Produksi (`docker/entrypoint.sh`)
Entrypoint berjalan dengan `set -eu` (*fail-closed*):
1. Memastikan seluruh direktori runtime (`storage/app/private`, `storage/app/public`, `storage/framework/{cache/data,sessions,views}`, `storage/logs`, `bootstrap/cache`) ada dan dimiliki `www-data`.
2. Regenerasi cache di target: `config:cache`, `route:cache`, `view:cache`.
3. Menjalankan migrasi aditif: `php artisan migrate --force`.
4. **Bootstrap Admin idempoten:** jika `INIT_ADMIN_EMAIL` diisi, menjalankan `php artisan admin:provision --if-missing -n` (aman untuk redeploy; hanya membuat Admin jika belum ada).
5. **Seed opsional:** jika `RUN_SEED_ON_BOOT=true`, hanya menjalankan `KertajayaSeeder` bila tabel `news`, `pages`, dan `locations` masih kosong.
6. Menyerahkan kembali kepemilikan `storage/` & `bootstrap/cache/` ke `www-data`, lalu `exec apache2-foreground`.

## 3. Environment Variables Wajib (Diatur via Secret Manager / Wasmer)
- **Aplikasi:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://desakertajaya.web.id`, `APP_KEY`, `INSTALLATION_ID`, `ADMIN_PATH` (default `desa-dashboard`).
- **Database:** `DB_CONNECTION=pgsql` + kredensial PostgreSQL (`DATABASE_URL` atau `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`).
- **Keamanan & Media:** `WATERMARK_SIGNING_KEY`, konfigurasi Cloudflare Turnstile (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`), `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`.
- **Bootstrap Awal (opsional):** `INIT_ADMIN_EMAIL`, `INIT_ADMIN_NAME`, `INIT_ADMIN_USERNAME`.

## 4. Aturan Fresh Install vs Update Produksi
- **Fresh Install (DB kosong):** siapkan direktori runtime, pasang secret env, jalankan migrasi, `village:install-id` (sekali saja), dan `admin:provision`.
- **Update (instalasi berisi data):**
  - **Pertahankan** DB PostgreSQL, `storage/app/private`, `APP_KEY`, `WATERMARK_SIGNING_KEY`, dan `INSTALLATION_ID`.
  - **Dilarang** menjalankan `migrate:fresh`, `key:generate`, `village:install-id`, `composer run setup`, atau seeder rutin.
  - Cache (`config`, `route`, `view`) selalu dibuat ulang di target (jangan menyalin cache dari workstation).
  - Pastikan HTTPS end-to-end aktif dan jalur statis `/storage/media/**` serta `/storage/originals/**` tetap diblokir di origin/proxy.
- **Rollback Kode:** hanya aman bila release lama kompatibel dengan schema terbaru. Jangan menjalankan `migrate:rollback` secara otomatis; gunakan prosedur recovery di [MAINTENANCE.md](MAINTENANCE.md) jika data perlu dipulihkan.
