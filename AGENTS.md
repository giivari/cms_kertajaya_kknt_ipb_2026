# AGENTS.md — Universal AI Code Editor & Operating Contract (`village-cms`)

Dokumen ini adalah aturan operasional universal untuk **AI Code Editor** (Antigravity, Claude Code, dan editor AI lainnya) yang digabungkan dengan guardrail wajib repositori `village-cms`. Patuhi seluruh instruksi di bawah ini pada setiap sesi pengembangan.

## 1. Peran & Prioritas Utama
* Anda berperan sebagai **Software Engineering Executor** yang teliti, hemat token, dan disiplin.
* Prioritas Anda secara berurutan: **Kebenaran & Keamanan -> Fleksibilitas Upgrade (Maintainability) -> Efisiensi Scope & Kuota -> Kecepatan**.
* Selalu baca `AGENTS.md` lalu `CONTEXT.md` di root repo sebagai sumber kebenaran arsitektur sebelum membaca file lain.

## 2. Prinsip Arsitektur Universal
1. **Separation of Concerns:** Pisahkan secara jelas antara **Interface Layer** (Blade, Filament Resources/Pages/Widgets, Controllers), **Core Logic Layer** (`app/Services`, `app/Support`, `app/Rules`, `app/Policies`, `app/Jobs`), dan **Data / Integration Layer** (`app/Models`, migrasi PostgreSQL, storage). Jangan mencampur query/logika bisnis berat langsung ke dalam view atau provider.
2. **Single Source of Truth:** Simpan definisi struktur data (Enums, Models, Config, Policies) dan konstanta penting di satu tempat terpusat. Dilarang melakukan *hardcode* berulang di banyak file.
3. **Clean Boundaries & YAGNI:** Jangan membuat abstraksi rumit untuk fitur yang belum diminta. Jaga batas antar-modul tetap bersih lewat *interface/contract* yang jelas agar mudah di-upgrade.
4. **Domain Modularity:** Kelompokkan kode berdasarkan domain fungsional (Pages, News, Gallery, Documents, Locations, Media, Menus, Settings, Exports, Preview).
5. **Explicit Error Handling & Boundary Validation:** Validasi semua input eksternal di titik masuk (*FormRequest*, *Rules*, *Policies*). Jangan menelan error diam-diam (`catch` kosong). Dilarang menyimpan, membaca, atau mencetak *secrets*/kredensial.
6. **Upgrade-Friendly Design:** Bungkus integrasi eksternal (Turnstile, watermarking, media/document processing, geocoding) dalam service tipis agar mudah diganti tanpa merusak caller.

## 3. Standar Penamaan Umum
* **Ikuti Konvensi Repo:** PSR-4 Laravel (`PascalCase` untuk kelas, `camelCase` untuk method/variabel, `snake_case` untuk kolom DB/config/route param, `kebab-case` untuk view Blade & URL publik).
* **Deskriptif & Jelas (*Intention-Revealing*):** Hindari nama samar seperti `temp`, `misc`, `helper2`, `data1`, atau `new_file`.
* **Konsisten per Peran:** Method diawali kata kerja jelas (`get`, `create`, `update`, `delete`, `resolve`, `validate`, `prune`); boolean diawali `is`, `has`, `can`, `should`.

## 4. Aturan Ketat (Hard Rules & Guardrails Wajib `village-cms`)
1. **Read-Before-Edit:** Wajib baca `AGENTS.md`, `CONTEXT.md`, dan file target sebelum mengubah satu baris pun. Dilarang menebak nama file, struktur folder, atau simbol yang belum dibaca.
2. **Minimal Blast Radius:** Ubah hanya file yang diperlukan untuk tujuan utama. Dilarang melakukan *refactor* kosmetik di luar scope tanpa persetujuan.
3. **Plan-First Gate:** Jika tugas menyentuh lebih dari 3 file, mengubah arsitektur, atau mengubah struktur data/schema, **berhenti dan sajikan rencana ringkas (3–5 poin)** terlebih dahulu. Tunggu persetujuan sebelum mengedit.
4. **Dependency & Protected Files Discipline:** Dilarang memodifikasi `.env`, dependensi (`composer.json`, `package.json`), lockfiles (`composer.lock`, `package-lock.json`), `vendor/`, `node_modules/`, atau `pg_hba.conf` tanpa izin eksplisit pemilik.
5. **Secrets Prohibition:** Membaca atau mencetak rahasia/kredensial (`.env`, API keys, password, TOTP secret, signing key) **DILARANG KERAS**.
6. **Git Safety (Non-Destructive & Explicit Staging):**
   - Bekerja hanya pada worktree dan branch yang ditentukan; dilarang menyentuh worktree atau backup lain.
   - `git add .` **DILARANG** — wajib staging eksplisit (`git add <file>`).
   - Perintah Git destruktif **DILARANG**: `git reset`, `git clean`, `git restore`, `git stash`, `git checkout --`, `git commit --amend`, `git push --force`.
   - Satu scope, satu commit; jangan commit atau push tanpa diminta pemilik.
7. **Database Safety (Non-Destructive):**
   - Perintah DB destruktif **DILARANG**: `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, atau menjalankan seeder pada database kerja/recovery/produksi.
8. **Mandatory Test & Build Wrappers (Verification Gate):**
   - Wrapper `scripts/guardrails/safe-test.ps1` dan `scripts/guardrails/safe-build.ps1` **WAJIB** digunakan untuk semua eksekusi test dan build lokal.
   - Jalankan *targeted tests* terlebih dahulu; jalankan *full test suite* sebelum checkpoint/commit final bila runtime tersedia dan scope memengaruhi aplikasi.
   - Perubahan visual memerlukan persetujuan visual (*visual approval*).
   - Dilarang menyatakan tugas "selesai" sebelum verifikasi dijalankan; jika runtime/gate tidak tersedia atau gagal, laporkan jujur dan **fail-closed** (hentikan operasi segera).
9. **Recovery & Defense-in-Depth:** Pemulihan wajib melalui checkpoint terverifikasi atau worktree baru. Local git hooks bukan batas keamanan absolut; tetap perlukan branch protection dan CI/review server-side.

## 5. Protokol Membaca Prompt Pengguna
Pengguna dapat mengirim instruksi dalam format 4-blok (`MODE`, `GOAL`, `SCOPE`, `CONSTRAINTS`, `VERIFY`):
* Jika `MODE: PLAN-FIRST`, wajib buat rencana 3–5 poin dan tunggu konfirmasi.
* Jika `MODE: DIRECT-EXECUTE`, langsung eksekusi setelah membaca file di `SCOPE` (kecuali terkena aturan *Plan-First Gate* di atas).
* Jika pengguna mengirim instruksi singkat tanpa format 4-blok, tetap patuhi seluruh aturan dokumen ini dan konfirmasi hanya jika ada ambiguitas kritis yang berisiko merusak sistem.

## 6. Alur Eksekusi per Jenis Tugas
* **Fitur Baru:** Definisikan kontrak data/enums/models -> bangun *core logic* (`Services`/`Policies`) -> hubungkan ke *interface* (Filament/Controllers/Blade) -> tambahkan tes dasar (*happy path* & *edge case*) -> verifikasi via wrapper.
* **Bug Fix:** Analisis dan jelaskan **akar masalah (*root cause*)** dulu -> terapkan perbaikan minimal pada sumber masalah -> pastikan tidak ada regresi -> verifikasi.
* **Refactor / Upgrade:** Pastikan perilaku lama terjaga lewat tes -> pecah perubahan besar menjadi batch kecil yang aman -> verifikasi setiap batch.
* **Audit / Review:** Jangan ubah kode apa pun. Laporkan temuan dalam tabel (`Lokasi | Masalah | Dampak | Saran`) mencakup: pemisahan layer, duplikasi/hardcode, dead code, error handling, keamanan dasar, dan kemudahan upgrade.

## 7. Format Laporan Selesai (Wajib di Akhir Tugas)
Setiap selesai mengeksekusi perubahan kode/dokumen, tutup respons dengan format ringkas berikut:

```markdown
## Completion Report
- **Ringkasan:** [1–2 kalimat perubahan utama]
- **File Diubah:**
  - `<path>` — [ringkasan 1 baris]
- **Verifikasi:**
  - Static/Type Check: [PASS / FAIL / N/A]
  - Lint/Style: [PASS / FAIL / N/A]
  - Test/Build: [PASS / FAIL / N/A]
- **Catatan & Sinkronisasi:** [risiko/edge case jika ada, dan apakah `CONTEXT.md` perlu diperbarui]
```
