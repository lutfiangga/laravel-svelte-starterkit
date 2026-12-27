# Laravel Svelte Starter Kit

Template dasar untuk membangun aplikasi web dengan panel admin. Login, hak akses, CRUD lengkap, dan pengamanannya sudah siap, jadi proyek baru bisa langsung mulai dari fitur bisnisnya. Dirancang untuk hosting cPanel biasa.

![Halaman depan](docs/images/welcome.png)

| Login                                  | Dashboard                                |
| -------------------------------------- | ---------------------------------------- |
| ![Halaman login](docs/images/auth.png) | ![Dashboard](docs/images/dashboard.webp) |

## Isinya

**Panel admin**

- Tabel dengan pencarian, filter, urutan, jumlah per halaman, pilih banyak baris, dan sembunyikan kolom
- Tampilan tabel, kartu, dan terminal
- Form dengan dropdown yang bisa dicari, upload lewat seret-lepas atau link
- Ekspor dan impor CSV, tempat sampah, duplikat, hapus permanen
- Pencarian global (`⌘K` atau `Ctrl+K`), sidebar yang bisa dilipat, mode gelap dan terang
- Nyaman di ponsel dan tablet

**Keamanan**

- Daftar, lupa kata sandi, verifikasi email, dan konfirmasi kata sandi
- Login dua langkah dengan aplikasi authenticator dan kode cadangan
- Peran dan izin per aksi
- Firewall aplikasi dengan aturan yang bisa diubah dari panel, dan blokir IP otomatis
- File upload privat, gambar dikompres ke WebP
- Riwayat aktivitas dan log sistem

**Untuk pengembang**

- Satu perintah untuk membuat modul baru: `php artisan make:crud`
- Base controller, model, service, request, resource, dan policy, sehingga kode tiap modul tetap pendek
- Tes otomatis, analisis statis, dan pemeriksaan tipe

## Teknologi

Laravel 13, Inertia 3, Svelte 5, TypeScript, SCSS, Wayfinder, dan Spatie Permission. Database SQLite untuk pengembangan dan MySQL untuk produksi.

## Mulai cepat

Butuh PHP 8.4.1 atau lebih baru, Composer, Node.js, dan npm.

```bash
composer run setup
php -r '$f=".env";file_put_contents($f,preg_replace("/^APP_SECRET=$/m","APP_SECRET=".bin2hex(random_bytes(32)),file_get_contents($f)));'
php artisan db:seed
composer run dev
```

Buka <http://localhost:8000>. Panel ada di `/app`. Akun contoh dibuat oleh `database/seeders/DatabaseSeeder.php`, dan hanya untuk pengembangan.

Baris kedua mengisi `APP_SECRET`. Jangan dilewati: tanpa itu halaman Akun saya akan error.

## Dokumentasi

| Halaman                                   | Isi                                                     |
| ----------------------------------------- | ------------------------------------------------------- |
| [Instalasi](docs/instalasi.md)            | Menyiapkan proyek, isi `.env`, dan perintah sehari-hari |
| [Membuat modul](docs/membuat-modul.md)    | Contoh lengkap dari tabel sampai halaman                |
| [Arsitektur](docs/arsitektur.md)          | Cara kerja base class dan struktur folder               |
| [Tampilan](docs/tampilan.md)              | Komponen, tema, dan warna                               |
| [Keamanan](docs/keamanan.md)              | Perlindungan yang ada, dan batasnya                     |
| [Deploy ke cPanel](docs/deploy-cpanel.md) | Langkah memasang di hosting                             |
