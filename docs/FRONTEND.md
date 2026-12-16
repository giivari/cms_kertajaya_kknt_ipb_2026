# Panduan Frontend & Tema — `village-cms`

Baca dokumen ini sebelum mengubah template Blade, komponen Page Builder, CSS/Tailwind, tema Filament, atau skrip Leaflet.

## 1. Stack Frontend
- **Template:** Laravel Blade + Livewire (panel admin Filament 4).
- **Styling:** Tailwind CSS 4 (`@tailwindcss/vite`, `@tailwindcss/typography`) dan custom Filament theme di `resources/css/filament/admin/theme.css` (mengimpor CSS dari `vendor/filament`).
- **Build Tool:** Vite 8 (`vite.config.js`), output ke `public/build/` (`manifest.json`).
- **Peta:** Leaflet (`resources/js/maps.js` untuk peta publik, `resources/js/admin-location-picker.js` untuk pemilih koordinat & pencarian lokasi di panel admin).

## 2. Struktur Tampilan Publik (`resources/views/`)
- `layouts/public.blade.php` — Layout utama publik (memuat `partials/header.blade.php`, `partials/footer.blade.php`, meta SEO, favicon, dan aset Vite).
- `home.blade.php` — Beranda utama desa.
- `pages/dynamic.blade.php` — Renderer halaman dinamis dari Page Builder.
- `pages/components/` — 11 komponen sesuai `App\Enums\ComponentType`:
  `heading`, `rich_text`, `image`, `gallery`, `statistics`, `video`, `map`, `documents`, `cta_button`, `card_grid`, `contact_block`.
- `public/` — Halaman daftar/detail untuk `news/`, `gallery/`, `documents/`, `map/`, `contact.blade.php`, `search.blade.php`, `sitemap.blade.php`, serta template `preview/`.
- `errors/` — Halaman error HTTP (`401`–`503`) yang memakai `@extends('errors::minimal')`.

## 3. Aturan & Kebersihan Frontend
- **Sanitasi HTML:** Konten `rich_text` dari editor disanitasi menggunakan Mews Purifier (`ContentSecurity`) sebelum dirender agar aman dari XSS.
- **Media URL:** Selalu tampilkan gambar publik melalui derivative/route terkontrol (`$media->url` / route `media.derivative`), jangan hardcode `/storage/media/...`.
- **Artefak Dev:** `public/hot` hanya untuk `npm run dev` lokal dan **wajib absen** di production/release (dihapus otomatis di `Dockerfile`).
- **Verifikasi Build:** Gunakan wrapper `scripts/guardrails/safe-build.ps1` untuk validasi/build lokal. Perubahan visual memerlukan pemeriksaan langsung di browser (desktop & mobile) sebelum dianggap selesai.
