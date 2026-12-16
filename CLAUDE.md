# CLAUDE.md — village-cms (Desa Kertajaya)

Ikuti dua dokumen sumber utama di root repo sebelum membaca file lain atau mengubah kode:
- **`AGENTS.md`** — aturan operasional universal, guardrail wajib `village-cms` (wrapper `safe-test.ps1` & `safe-build.ps1`, explicit staging, non-destructive Git/DB, larangan baca secrets), *Plan-First Gate*, dan format `Completion Report`.
- **`CONTEXT.md`** — ringkasan stack, struktur direktori, perintah verifikasi, seluruh invarian khusus `village-cms`, jebakan logika aktif, dan indeks kapan harus membaca `docs/*.md`.

## Lingkup & Aturan Khusus
- **Full-stack Laravel + Filament**: pekerjaan mencakup backend (`app/**`, `database/migrations/**`, `routes/**`, `config/**`), frontend (`resources/views/**`, `resources/css/**`, `resources/js/**`), Docker/deploy (`Dockerfile`, `docker/**`), dan tes (`tests/**`). Untuk perubahan tampilan publik/admin, baca `docs/FRONTEND.md`.
- **Keamanan & data lokal**: jangan pernah menyentuh database produksi/recovery, jangan membaca/mencetak `.env` atau `.guardrails.local.json`, jangan menjalankan `migrate:fresh` atau seeder pada DB kerja, dan jangan commit/push tanpa diminta pemilik.
- **Test & Build**: wajib jalankan melalui `scripts/guardrails/safe-test.ps1` dan `scripts/guardrails/safe-build.ps1`.
- **Hemat konteks**: mulai dari `CONTEXT.md` dan `docs/CODEBASE-MAP.md`, filter keluaran tes panjang, dan hentikan setelah maksimal 2 percobaan untuk kegagalan yang sama untuk melaporkan dugaan akar masalah.

## Compact Instructions
- **Pertahankan**: keputusan desain/skema, daftar file yang diubah, hasil verifikasi terakhir (`safe-test.ps1` / `safe-build.ps1`), dan langkah berikutnya.
- **Buang**: keluaran tes penuh, isi file yang sudah dibaca, dan percobaan yang gagal.
