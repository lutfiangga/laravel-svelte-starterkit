# Instalasi

## Yang dibutuhkan

- PHP 8.4.1 atau lebih baru, dengan ekstensi `curl`, `fileinfo`, `gd` (mendukung WebP), `iconv`, `mbstring`, `openssl`, dan `pdo_sqlite` atau `pdo_mysql`. `exif` opsional, dipakai untuk meluruskan foto dari ponsel.
- Composer
- Node.js dan npm

## Langkah

1. Pasang paket, buat `.env`, siapkan database, dan build tampilan:

    ```bash
    composer run setup
    ```

2. Isi `APP_SECRET` dengan teks acak:

    ```bash
    php -r '$f=".env";file_put_contents($f,preg_replace("/^APP_SECRET=$/m","APP_SECRET=".bin2hex(random_bytes(32)),file_get_contents($f)));'
    ```

3. Isi data contoh:

    ```bash
    php artisan db:seed
    ```

4. Jalankan:

    ```bash
    composer run dev
    ```

Aplikasi terbuka di <http://localhost:8000>, panelnya di `/app`. Akun contoh ada di `database/seeders/DatabaseSeeder.php`. Untuk membuat admin sendiri, jalankan `php artisan make:admin`.

## Isi `.env` yang penting

| Nama                                     | Kegunaan                                                                                                                                                             |
| ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_NAME`                               | Nama yang tampil di seluruh aplikasi                                                                                                                                 |
| `APP_URL`                                | Alamat aplikasi. Di produksi, permintaan dengan domain lain ditolak                                                                                                  |
| `APP_SECRET`                             | Kunci untuk mengenkripsi data. Isinya bebas, sebaiknya acak dan panjang. **Cadangkan**, karena data terenkripsi tidak bisa dibaca lagi kalau ini hilang atau diganti |
| `APP_CIPHER`                             | `AES-256-GCM` atau `AES-256-CBC`, bebas. Kalau diganti, data terenkripsi yang lama tidak bisa dibaca lagi                                                            |
| `TWO_FACTOR_REQUIRED`                    | `true` mewajibkan login dua langkah untuk semua pengguna                                                                                                             |
| `FIREWALL_ENABLED`                       | `false` mematikan firewall sementara, misalnya saat kamu terkunci                                                                                                    |
| `SESSION_SECURE_COOKIE`                  | Cookie sesi hanya lewat HTTPS. Otomatis menyala di produksi                                                                                                           |
| `SESSION_COOKIE`                         | Nama cookie sesi. Biasanya tidak perlu diisi; awalan `__Host-` dipasang sendiri di HTTPS                                                                              |
| `TRUSTED_PROXIES`                        | Rentang IP proxy selain Cloudflare, dipisah koma                                                                                                                      |
| `CAPTCHA_DRIVER`                         | `turnstile` atau `recaptcha` (v2, kotak centang)                                                                                                                     |
| `CAPTCHA_SITE_KEY`, `CAPTCHA_SECRET_KEY` | Captcha aktif hanya kalau keduanya terisi                                                                                                                            |
| `MAIL_*`                                 | Server email, untuk verifikasi email dan lupa kata sandi. Bawaannya hanya menulis ke log                                                                             |
| `CACHE_LIMITER`                          | Biarkan `database`, supaya batas percobaan login dihitung tepat                                                                                                      |

## Perintah sehari-hari

| Perintah                                   | Kegunaan                                                         |
| ------------------------------------------ | ---------------------------------------------------------------- |
| `composer run dev`                         | Menjalankan server dan Vite                                      |
| `php artisan make:crud NamaModul`          | Membuat file modul baru                                          |
| `php artisan make:admin`                   | Membuat akun admin                                               |
| `php artisan user:rescue email`            | Mengganti kata sandi, mematikan login dua langkah, dan memverifikasi email sebuah akun |
| `php artisan firewall:unblock ip`          | Membuka blokir IP                                                |
| `php artisan db:seed --class=AccessSeeder` | Mendaftarkan izin baru dari `config/admin.php`                   |
| `php artisan migrate:fresh --seed`         | Mengulang database dari nol. **Semua data hilang**               |

## Memeriksa kode

```bash
php artisan test --compact
vendor/bin/phpstan analyse
vendor/bin/pint
npm run types:check
npm run check
```
