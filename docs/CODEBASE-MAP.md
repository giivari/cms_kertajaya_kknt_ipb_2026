# Peta Codebase — `village-cms`

Baca dokumen ini secara *on-demand* saat perlu menemukan file spesifik tanpa memindai seluruh repositori. Perbarui bila menambah, memindah, atau menghapus modul.

## 1. Entry Points & Konfigurasi
- `routes/web.php` — Seluruh route publik (`/`, `/halaman/{slug}`, `/berita`, `/galeri`, `/dokumen`, `/pencarian`, `/peta`, `/kontak`, `/sitemap.xml`, `/media/{media}/derivative`) dan route admin terkontrol (original media, preview, PDF export).
- `routes/console.php` — 2 task scheduler `hourly()->withoutOverlapping()`: prune export expired & prune preview token expired.
- `config/village.php` — `installation_id` dan `admin_path` (default `desa-dashboard`).
- `app/Providers/Filament/AdminPanelProvider.php` — Konfigurasi panel Filament 4, MFA wajib, brand/favicon, warna & tema.

## 2. Panel Admin (`app/Filament/`)
- `Pages/` — `Dashboard.php`, `WebsiteSettings.php`, `MyProfile.php`, `Auth/` (`Login`, `EditProfile`).
- `Resources/` — `Pages/`, `News/`, `NewsCategories/`, `GalleryAlbums/`, `Documents/`, `DocumentCategories/`, `Locations/`, `LocationCategories/`, `Media/`, `Menus/`, `AuditLogs/`, `ContactMessageResource.php` (+ `ContactMessageResource/`).
- `Widgets/` — `DashboardLayoutWidget.php`, `QuickActionsWidget.php`, `RecentActivityWidget.php`, `VillageStatsWidget.php`.
- `Exports/` — Exporter CSV/XLSX/PDF untuk semua resource utama (turunan `BaseAdminExporter.php`).
- `Support/` — `AdminTable.php`, `MediaThumbnail.php`, `PreviewAction.php`, `PreviewStateNormalizer.php`.
- `Livewire/SecureDatabaseNotifications.php` — Notifikasi panel admin.

## 3. Controllers & Middleware (`app/Http/`)
- `Controllers/PublicController.php` & `PageController.php` — Beranda & halaman dinamis Page Builder.
- `Controllers/Public/` — `NewsController`, `GalleryController`, `DocumentController`, `MapController`, `ContactController`, `SearchController`, `SitemapController`, `MediaDerivativeController`.
- `Controllers/Admin/` — `MediaOriginalController`, `PreviewController`, `PreviewAssetController`, `AdminPdfExportDownloadController`.
- `Middleware/` — `SecurityHeaders`, `AbsoluteSessionTimeout`, `ForcePasswordChange`, `EnsureAdminMfaRecoveryVersion`, `AddExportDownloadSecurityHeaders`.

## 4. Core Logic (`app/Services/`, `app/Support/`, `app/Jobs/`)
- **Media & Watermark:** `MediaProcessingService`, `MediaOptimizationService`, `MediaDeliveryService`, `MediaDeletionService`, `MediaUsageService`, `MediaReferenceCoordinator`, `MediaInputPolicy`, `WatermarkService`, `WatermarkVerificationService`, `Jobs/ProcessMediaJob.php`.
- **Dokumen:** `DocumentDeliveryService`, `DocumentFileAssignment`, `DocumentFilePolicy`, `DocumentReferenceCoordinator`.
- **Halaman & Navigasi:** `PageBuilderService`, `PageTemplateService`, `NavigationResolver`, `ScopedPositionService`, `CategoryMutationService`, `SettingsService`.
- **Preview & Ekspor:** `Services/Preview/*`, `Support/Preview/*`, `ExportArtifactService`, `ExportAuditService`, `AdminExportCleanupService`, `AdminTablePdfExportService`, `Support/Exports/*`, `Jobs/Exports/*`.
- **Keamanan & Lainnya:** `TurnstileVerifier`, `AdminLoginThrottle`, `AuditLogService`, `LocationSearchService`, `Support/AdminPasswordPolicy.php`, `Support/ContentSecurity.php`.

## 5. Models, Enums, Policies & Commands
- `app/Models/` — `Admin`, `AuditLog`, `ContactMessage`, `Document`, `DocumentCategory`, `GalleryAlbum`, `GalleryAlbumItem`, `Location`, `LocationCategory`, `Media`, `MediaDerivative`, `Menu`, `MenuItem`, `News`, `NewsCategory`, `Page`, `PageSection`, `PageComponent`, `PreviewToken`, `WatermarkVerificationLog`, `WebsiteSetting`.
- `app/Enums/` — `ComponentType`, `ContactStatus`, `DerivativeType`, `InvisibleWatermarkStatus`, `LinkType`, `MediaProcessingStatus`, `PageStatus`.
- `app/Console/Commands/` — `ProvisionAdmin`, `RecoverAdminMfa`, `GenerateInstallationId`, `InventoryMediaLifecycle`, `RetryMediaCleanup`.

## 6. Frontend, Docker & Guardrails
- `resources/views/` — `layouts/public.blade.php`, `home.blade.php`, `pages/dynamic.blade.php`, `pages/components/*.blade.php`, `partials/`, `public/`, `filament/`, `errors/`.
- `resources/css/` & `resources/js/` — `app.css`, `filament/admin/theme.css`, `app.js`, `maps.js`, `admin-location-picker.js`.
- `Dockerfile` & `docker/` — `entrypoint.sh`, `apache/000-default.conf`, `php/opcache.ini`.
- `scripts/guardrails/` — `safe-test.ps1`, `safe-build.ps1`, `validate-staged-files.ps1`, `validate-test-database.ps1`, `self-test.ps1`.
