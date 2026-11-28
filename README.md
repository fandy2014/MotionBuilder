# MotionBuilder · Studio Animasi

MotionBuilder adalah aplikasi Laravel 13 untuk animasi.srt.si. Member membuat video, meninjau naskah, melanjutkan seri, dan mengunduh paket siap unggah. Laravel menangani halaman web, API, autentikasi, kuota, dan antrean SQLite. Worker menjalankan mesin video Node.js dan Remotion.

## Menjalankan aplikasi lokal

Dari akar repo, pasang dependensi PHP dan Node sesuai versi di `laravel/composer.json` dan `package.json`.

```sh
composer --working-dir=laravel install
npm ci
cp -n laravel/.env.example laravel/.env
```

Untuk HTTP lokal, atur `APP_ENV=local`, `APP_URL=http://127.0.0.1:8000`, dan `SESSION_SECURE_COOKIE=false` di `laravel/.env`. Pada instalasi baru dengan `APP_KEY` kosong, jalankan `php artisan key:generate` sekali. Pertahankan kunci yang sudah ada saat memindahkan instalasi.

```sh
touch laravel/database/database.sqlite
php artisan migrate
npm run dev
```

Buka `http://127.0.0.1:8000/register` untuk membuat akun member. Jalankan `npm run worker` di terminal kedua untuk memproses antrean. Untuk membuka editor Remotion secara terpisah, gunakan `npm run remotion:studio`.

## Migrasi dari aplikasi lama

Gunakan snapshot data lama yang diambil setelah render selesai. Buat admin tujuan dengan `php artisan studio:admin EMAIL_ADMIN`. Dari akar repo, periksa snapshot lalu impor ke database Laravel tujuan.

```sh
php artisan studio:import /path/ke/snapshot/data EMAIL_ADMIN --dry-run
php artisan studio:import /path/ke/snapshot/data EMAIL_ADMIN
```

Di VPS, arahkan document root ke `laravel/public`. Worker memerlukan FFmpeg, browser Remotion, dan profil isolasi render pada host. Panduan operasi mencakup pemindahan media, pemasangan riwayat ke akun member, pengujian, dan pengalihan domain. [Panduan Laravel](laravel/README.md) · [Mesin render otomatis](laravel/AUTO-TEMPLATE.md)
