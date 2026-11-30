# Studio Animasi SaaS

Aplikasi web untuk animasi.srt.si menggunakan Laravel 13, Blade, autentikasi sesi, dan antrean database. Member membuat video di studio, memeriksa naskah, melakukan hingga tiga revisi per video, menukar voucher, dan mengunduh hasilnya. Admin mengelola member, masa aktif langganan, kuota, voucher, statistik, dan editor manual. Dashboard masuk melalui `/dashboard`, studio melalui `/studio`, dan dashboard admin melalui `/admin`.

Pembuatan video secara bawaan tanpa batas untuk semua akun, termasuk akun yang sudah memakai kuotanya. Video baru tidak mengurangi saldo voucher. Admin dapat mengaktifkan kembali kuota melalui **Pengaturan → Pembuatan video → Gunakan kuota akun**. Dalam mode itu, akun gratis memperoleh jatah sekali, langganan memakai jatah bulanan yang berganti pada awal bulan WIB, dan voucher menambah kredit setelah jatah dasar habis. Kegagalan render mengembalikan kredit yang terpakai ke sumber asalnya.

## Instalasi di staging

Siapkan PHP 8.3–8.5, Composer 2, PDO SQLite, ekstensi PHP yang dibutuhkan Laravel dan PHPUnit, serta `pcntl` untuk worker. Mesin video membutuhkan Node sesuai `../package.json`, FFmpeg, ffprobe, Python dengan `edge_tts`, browser Remotion dan CLI provider/mesin yang digunakan. Pertahankan struktur repo dengan `server`, `src`, `auto`, `ui`, dan `laravel` sebagai direktori sejajar.

Jalankan dari akar repo pada salinan staging. Gunakan akun sistem khusus aplikasi. Untuk lingkungan HTTP lokal, atur `APP_URL=http://127.0.0.1:8000`, `APP_ENV=local` dan `SESSION_SECURE_COOKIE=false` pada file lingkungan staging.

```sh
npm ci
cd laravel
cp -n .env.example .env
composer install --prefer-dist
composer check-platform-reqs
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
composer test
composer test:render
php artisan route:list
php artisan view:cache
```

Buat kunci aplikasi saat instalasi pertama. Simpan `composer.lock` dari instalasi staging yang lulus uji dan gunakan lock yang sama untuk produksi. Database yang sudah dipindahkan berisi entri migrasi `2026_11_28_000001_create_studio`. Periksa dengan `php artisan migrate:status`. DDL SQLite yang dipakai saat impor terdapat di `database/sql/studio-v1.sqlite.sql`. Untuk instalasi berikutnya, pertahankan `.env`, `APP_KEY`, database, dan direktori media. PHP-FPM dan worker perlu akses ke database beserta direktorinya, `storage`, dan `bootstrap/cache`. Batas `upload_max_filesize` minimal 25M dan `post_max_size` harus lebih besar agar unggahan editor mencapai batas yang disediakan.

## Pindahkan data lama

1. Buat admin melalui `php artisan studio:admin EMAIL_ADMIN`. Isi kata sandi pada prompt tersembunyi. Akun tersebut menjadi penanggung jawab proyek editor dan video lama yang tidak mempunyai identitas perangkat.
2. Buat snapshot privat dari akar repo dengan `python3 scripts/snapshot-studio.py data /srv/backup/animasi/snapshot.tar.gz --legacy-download /root/tbm-download/terowongan-tbm.mp4`. Skrip mencocokkan setiap berkas dengan SHA-256 dan menolak penimpaan arsip. Ekstrak arsip ke direktori dengan akses terbatas. Konfigurasi lama di arsip mengandung kredensial. Gunakan snapshot uji untuk staging. Untuk perpindahan akhir, hentikan penerimaan pekerjaan baru, tunggu render berjalan selesai, lalu ambil snapshot akhir sebelum membuka layanan baru. Pertahankan salinan sumber untuk rollback.
3. Atur `STUDIO_DATA` ke direktori privat absolut jika lokasi bawaan `storage/app/private/studio` perlu diganti. Simpan snapshot dan tujuan media pada direktori terpisah. Impor menyalin unduhan publik TBM dari `data/legacy/terowongan-tbm.mp4` ke penyimpanan aplikasi. `STUDIO_LEGACY_DOWNLOAD` dapat menunjuk ke lokasi lain jika diperlukan.
4. Periksa snapshot, kemudian jalankan impor pada database tujuan. Contoh dari direktori `laravel` dengan snapshot di `/srv/backup/animasi/data` dan akun admin milik operator:

```sh
php artisan studio:import /srv/backup/animasi/data EMAIL_ADMIN --dry-run
php artisan studio:import /srv/backup/animasi/data EMAIL_ADMIN
```

Impor menyalin berkas media, memasukkan metadata, memulihkan naskah dari plan lama, dan mempertahankan ID video sehingga URL hasil render tetap dapat dipakai oleh pemiliknya. Pekerjaan antre dapat dilanjutkan worker. File MP4 yang sudah keluar dari daftar 100 pekerjaan terakhir ikut dipulihkan. Statistik untuk file yang telah dihapus tetap tersimpan di riwayat admin. Impor yang berhasil ditandai di database. Pengulangan pada database yang sama melewati snapshot yang sudah masuk. Gunakan database baru untuk impor final setelah uji staging.

Video dengan identitas perangkat lama disimpan untuk dipasangkan oleh admin. Setelah pemilik mendaftar dan kepemilikannya diverifikasi, cocokkan SHA-256 nilai cookie lama `vg_dev` dengan `php artisan studio:devices`. Jalankan `php artisan studio:link-device HASH_PERANGKAT EMAIL_MEMBER`. Perintah memindahkan akses video, aset, bonus, pemakaian, dan riwayat penukaran voucher dalam satu transaksi. Cookie lama dan tautan admin lama tidak memberi akses ke akun Laravel.

## Menjalankan dan memeriksa layanan

Untuk pemeriksaan lokal gunakan `php artisan serve --host=127.0.0.1 --port=8000` dan jalankan worker di terminal kedua:

```sh
php artisan queue:work database --queue=default --tries=1 --timeout=14400 --sleep=2
```

Unit systemd tersedia di `deploy/animasi-queue.service`. Unit memakai akun sistem `animasi` dan instalasi di `/srv/animasi`. Sesuaikan lokasi biner PHP dan akun dengan host. Atur grup dan izin pada database, direktori database dan media agar PHP-FPM serta worker dapat membaca dan menulis; arsip privat dipersiapkan dengan izin 0600. Pastikan akun worker dapat menemukan CLI provider dan mesin render di PATH layanan. Gunakan satu worker untuk mempertahankan antrean render berurutan. Tetapkan `DB_QUEUE_RETRY_AFTER` lebih besar daripada timeout worker. Jalankan worker dengan identitas sistem khusus render, sediakan akses media bersama dan login CLI provider yang memang ditujukan untuk layanan. Jalankan rendering kode animasi di lingkungan terisolasi dari kredensial server dan data layanan lain. Direktori privat, jalur Node, dan file unduhan lama dapat dikonfigurasi lewat `STUDIO_DATA`, `STUDIO_NODE`, dan `STUDIO_LEGACY_DOWNLOAD`.

Cek login admin dan member, kunjungi dashboard masing-masing, jalankan satu video sampai selesai, tinjau naskah, uji revisi, dan coba unduh melalui akun kedua. Cocokkan jumlah video serta voucher dengan snapshot. Uji mesin dan provider yang akan diaktifkan. Tes integrasi HTTP/DB tersedia lewat `composer test`. `composer test:render` mengirim video pendek melalui editor HTTP, menjalankan worker antrean, memeriksa codec H.264, unduhan parsial, dan akses dari akun lain dengan database uji. Uji ini menggunakan Remotion dan FFmpeg lokal. Untuk uji protokol worker tanpa menghubungi provider AI jalankan `python3 test/test_studio_worker.py` dari akar repo.

Setelah lolos pemeriksaan, jalankan `php artisan optimize` dan arahkan blok domain Caddy ke PHP-FPM. Konfigurasi di repo memakai instalasi di `/srv/animasi` dan socket PHP 8.5. Sesuaikan versi socket dengan host. Terapkan direktif ini di blok domain yang sudah memiliki TLS dan konfigurasi proxy. Pertahankan pengaturan TLS dan pengalihan host yang digunakan instalasi tersebut.

Snippet tersebut terdapat di `deploy/animasi-php.caddy`. Impor snippet pada blok domain di konfigurasi Caddy setelah pengujian staging selesai.

Validasi konfigurasi Caddy sebelum reload. Pastikan proses Express lama dan port 8080 tertutup dari publik saat akses member mulai dibuka. Periksa `/up`, sesi login lewat HTTPS, file video dengan permintaan Range, dan log worker. Jika perlu kembali ke aplikasi lama, hentikan penerimaan job Laravel, simpan database dan media baru, lalu kembalikan konfigurasi ke backend sebelumnya. Pekerjaan baru setelah perpindahan hanya tercatat di Laravel.

## Memakai paket hasil migrasi

Paket privat `animasi-srt-si-laravel.tar.gz` berisi kode, database terisi, pustaka efek suara, media, dan unduhan TBM. Ekstrak ke direktori rilis privat dan sajikan hanya `laravel/public` sebagai document root. Kata sandi awal admin tersimpan terpisah di host asal. Gunakan `php artisan studio:admin admin@animasi.srt.si` pada host tujuan untuk menetapkan kata sandi milik pengelola. Nilai `APP_KEY` juga tersimpan terpisah. Gunakan kunci asal pada instalasi lanjutan. Untuk instalasi pertama dari paket di host baru, buat kunci sebelum aplikasi dibuka. Pasang dependensi Composer dan Node, lalu jalankan pengujian termasuk `composer test:render`. Database dalam paket sudah berisi data snapshot. Jika aplikasi lama menerima perubahan setelah snapshot dibuat, gunakan snapshot akhir dan database baru saat perpindahan domain.
