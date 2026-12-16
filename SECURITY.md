# Kebijakan Keamanan (Security Policy)

`village-cms` adalah CMS website resmi Desa Kertajaya (satu desa / satu Admin) berbasis Laravel 12, Filament 4, dan PostgreSQL dengan autentikasi MFA TOTP wajib.

## Versi yang Didukung
Hanya cabang `main` terbaru yang menerima perbaikan keamanan dan pembaruan dependensi secara aktif.

## Melaporkan Kerentanan Keamanan
Jika Anda menemukan celah keamanan (misalnya bypass autentikasi/MFA, akses tidak sah ke media privat/ekspor, celah XSS/CSRF/upload, atau kerentanan dependensi):

1. **Jangan** membuka Issue publik yang memuat detail eksploitasi, kredensial, atau data sensitif.
2. Laporkan secara privat melalui **GitHub Security Advisories** (*Security → Advisories → Report a vulnerability*) di repositori `giivari/cms_kertajaya_kknt_ipb_2026` atau hubungi langsung pemilik repositori.
3. Sertakan deskripsi singkat, langkah reproduksi, dan estimasi dampaknya agar dapat segera ditangani.

## Praktik Keamanan Repositori
- Dilarang melakukan commit rahasia (`.env`, `.guardrails.local.json`, `APP_KEY`, `WATERMARK_SIGNING_KEY`, kredensial DB, kunci Turnstile, password/TOTP Admin) ke dalam repositori.
- Semua route admin dan preview wajib melalui middleware `admin.security` serta proteksi MFA & session timeout.
- Upload media dan dokumen wajib melewati validasi tipe/isi (`SafeMediaUpload`, `SafeDocumentUpload`, `MediaInputPolicy`, `DocumentFilePolicy`) dan disimpan di penyimpanan privat (`storage/app/private`).
- Pembaruan dependensi dan prosedur pemulihan insiden mengikuti [docs/MAINTENANCE.md](docs/MAINTENANCE.md).
