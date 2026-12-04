# Deployment Bersihin ke Vercel

Branch `deployment/vercel` menggunakan proyek Supabase `bersihin` yang sudah ada. Tabel aplikasi berada di schema `bersihin` pada database `postgres`. Akun, pesanan, pembayaran, ulasan, dan dompet demo sudah diisi. Bukti pembayaran dan foto profil menggunakan dua bucket privat. Laravel menayangkan bukti pembayaran melalui rute yang memeriksa pemilik pesanan atau peran admin. Foto profil memakai tautan bertanda tangan yang berlaku 10 menit.

## Preview Vercel

1. Hubungkan repo ke proyek Vercel dan buat Preview dari branch `deployment/vercel`. Gunakan Framework Preset **Other**. `vercel.json` menentukan perintah build aset, direktori output, rute Laravel, dan runtime PHP 8.4 komunitas. Region Tokyo (`hnd1`) sesuai dengan region Supabase yang digunakan. [Runtime PHP](https://github.com/vercel-community/php) · [Region Vercel](https://vercel.com/docs/regions)
2. Masukkan environment variable melalui **Settings → Environment Variables**. Terapkan ke **Preview** untuk uji awal. Simpan `APP_KEY`, `DB_PASSWORD`, dan key S3 sebagai nilai rahasia di dashboard. Rotasi password database dan kedua pasangan key S3 yang pernah dikirim lewat chat sebelum memasukkan kredensial ke Vercel. Database dan objek Storage tetap berada di proyek yang sama saat kredensial dirotasi. [Environment variable Vercel](https://vercel.com/docs/environment-variables)
3. Jalankan deployment Preview setelah konfigurasi tersimpan. Uji `/up`, `/login`, CSS, dashboard setiap peran, unggah foto profil, serta unggah dan akses bukti bayar. Coba akses bukti bayar dari akun pelanggan lain untuk memastikan respons `403`.
4. Untuk Preview yang bisa diakses publik atau promosi ke Production, ganti kata sandi akun demo atau nonaktifkan akun demo yang tidak dipakai. Siapkan akun admin dengan kata sandi baru. Simpan konfigurasi Production di Vercel dan lakukan redeploy setelah perubahan environment variable.

| Variabel | Nilai atau asal |
| --- | --- |
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_KEY`, `APP_URL` | Kunci Laravel stabil dari file lokal privat dan URL HTTPS deployment |
| `APP_NAME`, `APP_LOCALE`, `APP_TIMEZONE` | `Bersihin`, `id`, `Asia/Jakarta` |
| `DB_CONNECTION`, `DB_PORT`, `DB_DATABASE`, `DB_SSLMODE`, `DB_SEARCH_PATH` | `pgsql`, `5432`, `postgres`, `require`, `bersihin` |
| `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` | Detail **Connect → Session pooler** dari proyek yang sama dan password database |
| `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database`, `true`, `database`, `sync` |
| `LOG_CHANNEL`, `LOG_LEVEL` | `stderr`, `warning` |
| `BERSIHIN_BUKTI_DISK`, `BERSIHIN_FOTO_DISK` | `supabase-bukti`, `supabase-foto` |
| `SUPABASE_STORAGE_ENDPOINT`, `SUPABASE_STORAGE_REGION` | **Storage → S3 Configuration**, termasuk `/storage/v1/s3` pada endpoint |
| `SUPABASE_STORAGE_ACCESS_KEY_ID`, `SUPABASE_STORAGE_SECRET_ACCESS_KEY` | Satu pasangan key S3 server untuk kedua bucket |
| `SUPABASE_STORAGE_BUKTI_BUCKET`, `SUPABASE_STORAGE_FOTO_BUCKET` | `bersihin-receipts`, `bersihin-profiles` |
| `BANK_NAMA`, `BANK_NOMOR`, `BANK_ATAS_NAMA` | Rekening transfer yang akan ditampilkan aplikasi, jika tersedia |

Session pooler port `5432` mendukung pengaturan `search_path` per koneksi yang dipakai aplikasi saat ini. Biarkan `DB_URL` kosong saat memakai isian `DB_*` terpisah. `api/index.php` memakai `/tmp` untuk direktori runtime Laravel. Sesi dan cache persisten di PostgreSQL, sedangkan berkas unggahan persisten di Supabase Storage. Batas unggahan aplikasi adalah 2 MB per file. [Koneksi Supabase](https://supabase.com/docs/guides/database/connecting-to-postgres) · [Batas Vercel Functions](https://vercel.com/docs/functions/limitations)

## Operasi dari lingkungan lokal

- `.env` tetap menjadi konfigurasi pengembangan lokal. Gunakan `.env.supabase` untuk akses ke proyek Supabase dan `.env.supabase.example` sebagai referensi nama variabel. Keduanya memakai database yang berbeda jika diisi sesuai konfigurasi masing-masing.
- Untuk mencoba Supabase dari komputer lokal, jalankan `php artisan serve --env=supabase --port=8001 --no-reload`. Pastikan nama environment dan target database benar sebelum menjalankan migrasi lanjutan dengan `php artisan migrate --env=supabase`.
- Proses build Vercel menangani aset dan dependensi. Untuk migrasi lanjutan, jalankan migrasi dari lingkungan yang terhubung ke Supabase setelah memverifikasi target. Seeder demo hanya diperlukan untuk provisioning database demo.
- Perintah harian `users:nonaktifkan-tidak-aktif` tetap tersedia untuk penjadwal tepercaya yang menjalankan `php artisan schedule:run --env=supabase`. Vercel hanya menghidupkan fungsi PHP untuk permintaan HTTP pada konfigurasi ini.
- Jalankan tes lokal dengan `DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test`.
