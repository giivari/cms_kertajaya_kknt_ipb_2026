# Village CMS — Desa Kertajaya

CMS website resmi **Desa Kertajaya** (KKNT IPB 2026) berbasis **Laravel 12**, **PostgreSQL**, **Filament 4**, **Livewire**, **Blade**, dan **Tailwind CSS 4**.

- **Website Live:** https://desakertajaya.web.id
- **Panel Admin (default):** `/desa-dashboard` (autentikasi single-Admin dengan MFA TOTP wajib)

## Fitur Utama
- **Halaman Dinamis (Page Builder):** 11 komponen modular (`heading`, `rich_text`, `image`, `gallery`, `statistics`, `video`, `map`, `documents`, `cta_button`, `card_grid`, `contact_block`) + pratinjau terisolasi.
- **Konten Desa:** Berita & kategori, Galeri album, Dokumen publik (PDF/Word/Excel), Peta & lokasi penting (Leaflet), Navigasi menu, Pengaturan website, serta Kotak masuk pesan kontak warga (dilindungi Turnstile & rate limit).
- **Keamanan & Media:** Penyimpanan original media privat, delivery derivative & dokumen terkontrol, watermarking & verifikasi checksum gambar, audit log, serta ekspor tabel Admin (CSV/XLSX/PDF).

## Mulai Cepat & Dokumentasi
- **Konteks Proyek & Invarian:** [CONTEXT.md](CONTEXT.md)
- **Aturan Kerja AI / Kontributor:** [AGENTS.md](AGENTS.md)
- **Arsitektur Sistem:** [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- **Peta Codebase:** [docs/CODEBASE-MAP.md](docs/CODEBASE-MAP.md)
- **Panduan Frontend & Tema:** [docs/FRONTEND.md](docs/FRONTEND.md)
- **Deployment (Docker & Render):** [docs/DEPLOY.md](docs/DEPLOY.md)
- **Pengembangan Lokal & Maintenance:** [docs/MAINTENANCE.md](docs/MAINTENANCE.md)
- **Riwayat Perubahan:** [docs/CHANGELOG.md](docs/CHANGELOG.md)
- **Kebijakan Keamanan:** [SECURITY.md](SECURITY.md)

## Catatan Keselamatan
- Jangan menjalankan `migrate:fresh`, `key:generate`, `village:install-id`, atau `composer run setup` pada instalasi yang sudah berisi data.
- Semua eksekusi test dan build lokal wajib melalui wrapper `scripts/guardrails/safe-test.ps1` dan `scripts/guardrails/safe-build.ps1`.
