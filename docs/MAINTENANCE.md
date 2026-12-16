# Pengembangan Lokal, Guardrails & Maintenance — `village-cms`

## 1. Pengembangan Lokal & Guardrails Wajib
Semua eksekusi test dan build lokal **wajib** memakai wrapper di `scripts/guardrails/`:

```powershell
# Validasi konfigurasi tes tanpa menyentuh DB kerja
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-test.ps1 -ProjectRoot . -ValidateOnly

# Jalankan tes terfokus (targeted)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-test.ps1 -ProjectRoot . -TestPaths @('tests/Feature/CategoryTest.php')

# Jalankan full test suite pada PostgreSQL disposable
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-test.ps1 -ProjectRoot .

# Validasi / jalankan build aset Vite
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-build.ps1 -ValidateOnly
```

- Profil tes memakai `.env.testing` dan `.guardrails.local.json` (keduanya gitignored) pada PostgreSQL disposable (`village_cms_test`).
- **Jangan** menjalankan `scripts/local/start-local.ps1` atau `stop-local.ps1` tanpa memverifikasi target cluster terlebih dahulu (konfigurasi workstation historis).
- Jangan menjalankan `media:lifecycle-inventory --env=testing` sebelum memastikan root storage tes terisolasi penuh.

## 2. Queue Worker & Scheduler
- **Queue (`QUEUE_CONNECTION=database`, queue `default`):** dipakai oleh ekspor CSV/XLSX Admin. Pemrosesan gambar (`ProcessMediaJob`) saat ini dipanggil sinkron (`dispatchSync()`).
  - Perintah operator: `php artisan queue:work database --queue=default`, `php artisan queue:failed`, `php artisan queue:restart` (setelah deploy).
- **Scheduler (`routes/console.php`):** menjalankan 2 task `hourly()->withoutOverlapping()`:
  1. `AdminExportCleanupService::pruneExpired()` — membersihkan artefak ekspor privat kedaluwarsa (> 1 hari).
  2. `PreviewTokenStore::pruneExpired()` — membersihkan token & aset preview sementara yang kedaluwarsa.
  - Verifikasi jadwal via `php artisan schedule:list`; pemicu cron host: `php artisan schedule:run` setiap menit.

## 3. Backup & Disaster Recovery (Kebijakan D09)
- **Target Kebijakan:** RPO maks 24 jam, RTO target 4 jam, backup terenkripsi off-host harian (retensi 30 harian & 12 bulanan), latihan restore minimal triwulanan.
- **Unit Pemulihan Utuh:** backup dan restore **harus** mencakup satu paket konsisten:
  1. Dump PostgreSQL (`pg_dump -Fc -f <arsip> <db>`)
  2. File privat (`storage/app/private`) + file legacy yang masih direferensikan
  3. Material kunci & identitas (`APP_KEY`, `WATERMARK_SIGNING_KEY`, `INSTALLATION_ID`, env rahasia) via custody terpisah
  4. Commit/release & lockfiles yang cocok
- **Restore Terkontrol:** pulihkan ke DB target **kosong & terisolasi** (`pg_restore --exit-on-error --no-owner --no-privileges -d <db_target> <arsip>`), verifikasi migrasi/relasi/checksum sampel media & dokumen, bangun ulang cache target, lalu aktifkan worker/scheduler setelah konsisten.

## 4. Pemulihan MFA Admin oleh Operator (Kebijakan D02)
Tidak ada recovery code atau endpoint reset MFA publik. Bila Admin kehilangan perangkat authenticator namun masih mengetahui sandinya:
1. Verifikasi identitas pemilik di luar aplikasi & ambil checkpoint backup terlebih dahulu.
2. Pastikan hanya ada 1 akun `Admin` aktif dan `SESSION_DRIVER=database`.
3. Jalankan di shell operator:
   ```bash
   php artisan admin:recover-mfa '<email-admin>'
   ```
4. Command mengosongkan secret MFA, menaikkan `mfa_recovery_version`, mencabut semua sesi lama, dan mencatat event `admin_mfa_recovery` dalam satu transaksi (sandi lama tidak berubah).
5. Admin login kembali dengan sandi lama dan menyelesaikan pendaftaran MFA wajib baru.

## 5. Checklist Maintenance Rutin
- **Setiap perubahan kode:** jalankan targeted tests -> full test suite via `safe-test.ps1`, validasi build via `safe-build.ps1`, pastikan `public/hot` tidak terbawa, staging eksplisit (`git add <file>`).
- **Bulanan:** cek `failed_jobs`, log error aplikasi, ruang disk `storage/app/private`, dan retensi manual audit log (6 bulan).
- **Berkala (3–6 bulan):** audit kerentanan dependensi (`composer audit`, `npm audit`), uji restore backup di lingkungan terisolasi, dan verifikasi aturan deny URL media legacy (`/storage/media/**`, `/storage/originals/**`).
