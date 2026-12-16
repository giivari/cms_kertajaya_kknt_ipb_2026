# CONTEXT.md — village-cms (Desa Kertajaya)

## 1. Ringkasan & Stack
- **village-cms**: CMS website resmi **Desa Kertajaya** (KKNT IPB 2026), arsitektur satu desa / satu Admin. Live di `https://desakertajaya.web.id` (repo: `giivari/cms_kertajaya_kknt_ipb_2026`). Bahasa UI & dokumen: Indonesia.
- **Stack**: PHP 8.4 (Docker runtime; composer `^8.3`), Laravel 12, PostgreSQL (`pdo_pgsql`), Filament 4, Livewire, Blade, Tailwind CSS 4 (`@tailwindcss/vite`), Vite 8, Leaflet, TCPDF, Intervention Image 4, Mews Purifier. Deploy via Docker + Wasmer (Apache + OPcache).
- **Aturan kerja agen**: ikuti [AGENTS.md](AGENTS.md) (aturan universal, guardrail wajib, dan format `Completion Report`).

## 2. Struktur Direktori
- `app/Filament/` — Panel Admin Filament 4 (`Resources/`, `Pages/`, `Widgets/`, `Exports/`, `Forms/`, `Support/`, `Livewire/`). Path default admin: `/desa-dashboard` (`config('village.admin_path')`).
- `app/Http/Controllers/` — Controller publik (`Public/`, `PageController`, `PublicController`) & admin terkontrol (`Admin/` untuk media original, preview, dan download PDF export).
- `app/Services/` & `app/Support/` — Logika inti: media lifecycle & delivery, watermarking & verifikasi, document delivery & policy, Page Builder, navigasi, settings, preview store, ekspor CSV/XLSX/PDF, Turnstile, audit log.
- `app/Models/`, `app/Enums/`, `app/Policies/`, `app/Rules/`, `app/Jobs/` — Model Eloquent (`Admin`, bukan `User`), enum domain (`ComponentType`, `PageStatus`, `MediaProcessingStatus`, dll.), otorisasi, validasi upload aman, dan job ekspor/media.
- `resources/views/`, `resources/css/`, `resources/js/` — Template Blade publik & komponen Page Builder (`views/pages/components/`), tema Filament (`css/filament/admin/theme.css`), Leaflet maps & admin location picker.
- `docker/` & `Dockerfile` — Build multi-stage (Composer -> Node 22 Vite -> PHP 8.4 Apache) dan `docker/entrypoint.sh` untuk Wasmer/Docker.
- `scripts/guardrails/` — Wrapper wajib `safe-test.ps1` dan `safe-build.ps1` beserta validator staged files & test DB.
- `tests/` — 84 file tes Pest/PHPUnit (feature & unit) berjalan pada PostgreSQL disposable.

## 3. Perintah & Verifikasi
```powershell
# Validasi guardrail test tanpa eksekusi penuh
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-test.ps1 -ProjectRoot . -ValidateOnly

# Targeted tests (jalankan ini lebih dulu)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-test.ps1 -ProjectRoot . -TestPaths @('tests/Feature/CategoryTest.php')

# Full test suite (wajib sebelum commit final untuk perubahan kode aplikasi)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-test.ps1 -ProjectRoot .

# Validasi / eksekusi build aset Vite
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\guardrails\safe-build.ps1 -ValidateOnly
```
- **Wajib**: selalu gunakan `safe-test.ps1` dan `safe-build.ps1` untuk test/build lokal. Jangan arahkan ke DB kerja/recovery/produksi.
- **Jangan pernah** menjalankan `composer run setup`, `post-create-project-cmd`, `migrate:fresh`, `key:generate`, atau `village:install-id` pada instalasi yang sudah berisi data.
- `public/hot` adalah artefak dev Vite dan **harus absen** di production/release.

## 4. Invarian Utama (Jangan Dilanggar)
- **Satu Desa, Satu Admin + MFA Wajib**: model autentikasi adalah `App\Models\Admin` (bukan `User`). MFA TOTP (`AppAuthentication`) bersifat **wajib** (`isRequired: true`). Pemulihan MFA hanya oleh operator via `php artisan admin:recover-mfa '<email>'` tanpa recovery code dan tanpa endpoint publik.
- **Media Privat & Delivery Terkontrol**: file media original dan artefak ekspor disimpan di storage privat (`storage/app/private`). Akses publik untuk derivative gambar dan unduhan dokumen wajib melalui route terkontrol (`/media/{media}/derivative`, `/dokumen/{slug}/download`), bukan akses langsung `/storage/media/**` atau `/storage/originals/**`.
- **Lifecycle Publikasi**: konten publik (Page, News, Gallery, Document) hanya tampil bila `status = published` dan `published_at <= now()`.
- **Transaksi Page Builder**: penyimpanan parent `Page` beserta child `PageSection`/`PageComponent` di Filament create/edit wajib berjalan atomik dalam satu transaksi (rollback penuh jika child gagal).
- **Preview Bukan Simpan/Publikasi**: preview menggunakan token sementara (`PreviewTokenStore`) dan tidak melakukan autosave atau mengubah status publikasi.
- **Pesan Kontak Inbox-Only (D10)**: form kontak publik (`/kontak`, dilindungi Turnstile + rate limit `throttle:contact-submissions`) menyimpan pesan ke inbox Admin (`ContactMessage`) tanpa pengiriman email otomatis.
- **Kunci & Identitas Instalasi**: `APP_KEY`, `WATERMARK_SIGNING_KEY`, dan `INSTALLATION_ID` tidak boleh dirotasi/dibuat ulang saat update rutin; mengganti domain tidak berarti membuat `INSTALLATION_ID` baru.
- **Unit Pemulihan Utuh**: database PostgreSQL, file `storage/app/private`, dan material kunci/konfigurasi harus di-backup dan dipulihkan sebagai satu unit yang konsisten.

## 5. Jebakan Logika Aktif (Jangan Diperluas)
- **Media Image Processing Sinkron**: `ProcessMediaJob` mengimplementasikan `ShouldQueue`, namun caller aktif saat ini memakai `dispatchSync()` sehingga berjalan di dalam request HTTP (bukan queue worker). Mengubah `QUEUE_CONNECTION` saja tidak memindahkannya ke background worker.
- **PDF Watermark Ditunda**: watermark autentikasi/checksum hanya aktif untuk gambar; dokumen PDF/DOCX/XLSX memakai kontrak delivery & policy dokumen sendiri tanpa watermark PDF.
- **Legacy Static Media URL**: symlink `public/storage` tidak boleh mengekspos `/storage/media/**` atau `/storage/originals/**`; origin/proxy harus tetap memblokir akses langsung ke path legacy tersebut.
- **Scheduler**: `routes/console.php` hanya mendaftarkan 2 task `hourly()->withoutOverlapping()` (`AdminExportCleanupService::pruneExpired()` dan `PreviewTokenStore::pruneExpired()`). Ini bukan backup scheduler atau purge audit log/kontak/media.
- **Script Lokal Historis**: `scripts/local/start-local.ps1` dan `stop-local.ps1` menunjuk konfigurasi workstation historis; periksa targetnya sebelum menjalankan.

## 6. Indeks Dokumentasi (Kapan Harus Membaca)
| Dokumen | Kapan Harus Dibaca |
|---|---|
| `docs/CODEBASE-MAP.md` | **Baca on-demand** saat mencari lokasi file/fitur; perbarui bila menambah, memindah, atau menghapus modul. |
| `docs/ARCHITECTURE.md` | Saat butuh memahami arsitektur modul, alur autentikasi/MFA, pipeline media/watermark, Page Builder, preview, atau ekspor. |
| `docs/FRONTEND.md` | **Wajib baca** sebelum mengubah Blade views, komponen Page Builder, CSS/Tailwind, tema Filament, atau Leaflet JS. |
| `docs/DEPLOY.md` | Saat mengubah `Dockerfile`, `docker/entrypoint.sh`, environment variables, deploy Wasmer, atau prosedur update produksi. |
| `docs/MAINTENANCE.md` | Panduan pengembangan lokal, guardrail test/build, worker/scheduler, backup/recovery, dan pemulihan MFA operator. |
| `docs/CHANGELOG.md` | Untuk melihat ringkasan riwayat rilis, keputusan pemilik (D01–D15), dan perubahan besar proyek. |
