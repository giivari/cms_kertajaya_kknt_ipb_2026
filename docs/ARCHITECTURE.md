# Arsitektur Sistem — `village-cms`

## 1. Gambaran Umum
`village-cms` adalah aplikasi CMS monolitik berbasis **Laravel 12** + **Filament 4** + **PostgreSQL** untuk satu desa (Desa Kertajaya) dengan satu akun pengelola (`App\Models\Admin`).

```
[Pengunjung Publik] ---> Blade + Tailwind 4 + Leaflet (routes publik)
                              |
                              v
                  Controllers (Public / Page) ---> Services & Models ---> PostgreSQL
                              |                                      ---> storage/app/private
[Admin Desa] -------> Filament 4 SPA (/desa-dashboard, MFA wajib)
                              |
                              v
                  Resources / Pages / Exports ---> Services & Jobs
```

## 2. Autentikasi & Keamanan Admin
- **Model Auth:** `App\Models\Admin` (bukan `User`), panel didaftarkan di `App\Providers\Filament\AdminPanelProvider` dengan path `config('village.admin_path', 'desa-dashboard')`.
- **MFA Wajib:** `Filament\Auth\MultiFactor\App\AppAuthentication` (`isRequired: true`). Sesi dijaga oleh `EnsureAdminMfaRecoveryVersion`, `AbsoluteSessionTimeout`, `ForcePasswordChange`, dan `AdminLoginThrottle`.
- **Route Admin Terkontrol:** Media original, preview, dan download PDF export semuanya dilindungi middleware `admin.security`.
- **Audit Log:** Perubahan model penting dicatat melalui trait `Auditable`, `AuditLogObserver`, dan `AuditLogService` (retensi manual 6 bulan).

## 3. Lifecycle Konten & Page Builder
- **Publikasi:** Konten publik (Pages, News, Gallery Albums, Documents) memakai trait `HasContentLifecycle` dan slug unik (`GeneratesUniqueSlug`). Publik hanya melihat entitas dengan `status = published` dan `published_at <= now()`.
- **Page Builder:** Hirarki `Page` -> `PageSection` -> `PageComponent` (`ComponentType` enum: `heading`, `rich_text`, `image`, `gallery`, `statistics`, `video`, `map`, `documents`, `cta_button`, `card_grid`, `contact_block`). Mutasi parent/child dijalankan dalam transaksi DB agar rollback atomik bila child gagal.
- **Preview Terisolasi:** Menggunakan `PreviewTokenStore`, `PreviewDraftStore`, dan `PreviewTemporaryAssets`. Preview dirender via iframe shell (`admin.preview.shell` / `admin.preview.show`) dan **tidak** melakukan autosave maupun publikasi.

## 4. Pipeline Media, Watermark & Dokumen
- **Penyimpanan Privat:** Original media dan dokumen disimpan di `storage/app/private`. Derivative gambar publik dilayani melalui route terkontrol `GET /media/{media}/derivative` (`MediaDerivativeController`), sedangkan dokumen melalui `GET /dokumen/{slug}/download` (`DocumentController` + `DocumentDeliveryService`).
- **Validasi & Pemrosesan:** Upload melewati `SafeMediaUpload` / `SafeDocumentUpload`, `MediaInputPolicy`, dan `DocumentFilePolicy`. Pemrosesan optimasi & derivative (`MediaOptimizationService`, `MediaProcessingService`, `ProcessMediaJob`) saat ini dipanggil secara sinkron (`dispatchSync()`).
- **Watermark & Autentisitas:** `WatermarkService` dan `WatermarkVerificationService` memverifikasi checksum/watermark gambar menggunakan `WATERMARK_SIGNING_KEY` dan `INSTALLATION_ID`. Watermark PDF sengaja ditunda; dokumen PDF/DOCX/XLSX memakai kontrak dokumen terpisah.
- **Usage & Deletion Safety:** `MediaUsageService` + resolver per modul (`Page`, `News`, `Gallery`, `Document`, `SettingsAndLocation`) mencegah penghapusan media yang masih direferensikan secara aktif.

## 5. Navigasi, Kontak & Ekspor Admin
- **Navigasi Tunggal:** `NavigationResolver` menyusun menu publik dari `Menu` & `MenuItem` secara terpusat.
- **Pesan Kontak (D10):** `ContactController::store` memvalidasi input (`StoreContactMessageRequest`), memeriksa Cloudflare Turnstile (`TurnstileVerifier`), menerapkan `throttle:contact-submissions`, lalu menyimpan ke `contact_messages` (inbox Admin, tanpa email otomatis).
- **Ekspor Admin:** Ekspor CSV/XLSX memakai queue database (`PrepareAdminCsvExport`, `ExportAdminCsvChunk`, `CreateAdminXlsxFile`, `CompleteAdminExport`) dan disimpan di storage privat (`ExportArtifactService`). Ekspor PDF tabel dirender via TCPDF (`AdminTablePdfExportService`) dan diunduh lewat `AdminPdfExportDownloadController`.
