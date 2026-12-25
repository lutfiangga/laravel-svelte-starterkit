# Deploy ke cPanel

## Yang dibutuhkan dari hosting

- PHP 8.4.1 atau lebih baru dengan ekstensi di [Instalasi](instalasi.md), termasuk `pdo_mysql`
- MySQL
- Terminal atau SSH, dan Cron Jobs
- SSL aktif

## 1. Siapkan di komputer

```bash
npm run build
```

Upload seluruh proyek ke folder di luar `public_html`, misalnya `~/aplikasi`. **Jangan ikutkan** `.env`, `node_modules`, `vendor`, `public/hot`, `database/database.sqlite`, dan isi `storage/logs`.

`public/hot` harus benar-benar tidak ada di server. Kalau ada, halaman mencari server pengembangan dan tampil kosong.

## 2. Arahkan domain

Di menu **Domains**, arahkan document root ke `~/aplikasi/public`. File `.htaccess` di folder utama mengalihkan permintaan ke `public/` kalau pengaturan ini terlewat, tetapi itu hanya cadangan.

## 3. Isi `.env`

Buat database dan penggunanya di cPanel, salin `.env.example` menjadi `.env`, lalu ubah:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainkamu.com

APP_SECRET=isi-dengan-teks-acak-yang-panjang

LOG_LEVEL=error
LOG_STACK=daily

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_pengguna
DB_PASSWORD="kata-sandi-database"
```

Tulis `APP_URL` tanpa `www`. Simpan salinan `APP_SECRET` di tempat aman.

`APP_ENV` harus `production`. Kalau masih `local`, alat pengembangan ikut terbuka untuk umum.

## 4. Pasang

Di Terminal:

```bash
cd ~/aplikasi
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan make:admin
php artisan optimize
```

`key:generate` hanya untuk pemasangan pertama. Pastikan `storage` dan `bootstrap/cache` bisa ditulis oleh server.

## 5. Cron

Di **Cron Jobs**, setiap menit:

```
* * * * * cd ~/aplikasi && php artisan schedule:run >/dev/null 2>&1
```

Kalau `php` di hosting bukan versi 8.4, tulis lokasi lengkapnya, misalnya `/opt/cpanel/ea-php84/root/usr/bin/php`.

Tanpa cron, data serangan dan aktivitas lama tidak pernah dibersihkan dan file cache terus bertambah.

## Kalau memakai Cloudflare

Isi `TRUSTED_PROXIES` dengan [rentang IP Cloudflare](https://www.cloudflare.com/ips/), dipisah koma. Tanpa itu semua pengunjung terlihat sebagai satu IP, dan satu penyerang bisa membuat semuanya terblokir.

## Memperbarui

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=AccessSeeder --force
php artisan optimize
php artisan up
```

Upload file baru, termasuk `public/build`, setelah `down`. Cadangkan database sebelum `migrate`.

## Periksa setelah online

- [ ] `https://domainkamu.com/.env` ditolak
- [ ] Alamat yang tidak ada menampilkan halaman 404, bukan detail error
- [ ] Bisa masuk, dan login dua langkah berfungsi
- [ ] Upload gambar berhasil
- [ ] Menu Log sistem tidak berisi error baru
