# Changelog — `village-cms` (Desa Kertajaya)

Ringkasan kronologis tonggak pengembangan, keputusan pemilik, dan rilis utama.

## 2026-12 — Konsolidasi Branch, Standarisasi Dokumentasi & Hotfix 2FA
- Menggabungkan seluruh branch ke satu cabang tunggal `main` (lokal & GitHub) dan mengarahkan deployment Wasmer ke `main`.
- Menstandarisasi dokumen governance (`AGENTS.md`, `CLAUDE.md`, `CONTEXT.md`, `SECURITY.md`, `README.md`) dan mengganti dokumentasi historis `docs/` dengan 6 dokumen aktif (`ARCHITECTURE`, `CODEBASE-MAP`, `FRONTEND`, `DEPLOY`, `MAINTENANCE`, `CHANGELOG`).
- Membersihkan dead code & orphan views, mengekstrak resolver favicon ke `SettingsService`, dan merapikan grup route admin (`178e7b9`).
- Memperbaiki revalidasi token Turnstile *single-use* pada tahap OTP 2FA Filament di `Login.php` beserta regression test (`faf5824`).

## 2026-11-22 — Go-Live Render & Docker PHP 8.4 (`af822f8`)
- Menambahkan multi-stage `Dockerfile` (Composer -> Node 22 Vite -> PHP 8.4 Apache + OPcache) dan `docker/entrypoint.sh` fail-closed.
- Menambahkan dukungan bootstrap Admin idempoten (`admin:provision --if-missing`) dan seed kondisional pada boot.
- Aplikasi resmi live di `https://desakertajaya.web.id`.

## 2026-09-29 s.d. 2026-09-30 — Penyempurnaan Fitur & UX (PR #3 – #6)
- **PR #3 (`hotfix/admin-mfa-gate-2026-09-29`):** Penguatan gerbang akses MFA wajib Admin.
- **PR #4 (`feature/location-picker-search-2026-09-30`):** Penambahan pemilih lokasi peta interaktif dengan pencarian alamat di panel Admin (`admin-location-picker.js` & `LocationSearchService`).
- **PR #5 (`feature/single-navigation-2026-09-30`):** Penyederhanaan CMS ke struktur navigasi tunggal (`NavigationResolver`).
- **PR #6 (`feature/minimal-search-seo-2026-09-30`):** Peningkatan sinyal SEO dan tampilan pencarian publik.

## 2026-09-25 s.d. 2026-09-26 — Remediasi P0–P9 & Keputusan Pemilik (D01–D15)
- **Keamanan & Operasional:** Penguatan boundary keamanan Admin, storage privat untuk media original & dokumen, delivery route terkontrol, watermarking & verifikasi checksum gambar, preview terisolasi tanpa autosave, dan ekspor Admin CSV/XLSX/PDF.
- **Transaksi & Kualitas:** Perbaikan transaksi atomik parent/child pada Page Builder (F22/F34), consumer link sosial footer/preview (F24), dan event audit (F30).
- **Pemulihan MFA (D02):** Penambahan command operator `admin:recover-mfa` dengan pencabutan sesi via `mfa_recovery_version`.
- **Keputusan Pemilik:** Inbox-only untuk pesan kontak tanpa email otomatis (D10), kebijakan backup RPO 24 jam / RTO 4 jam (D09), penundaan watermark PDF (D03), dan baseline full suite otomatis mencapai 459/459 lulus pada PostgreSQL disposable.
