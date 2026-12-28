# Keamanan

## Login

- Percobaan masuk dibatasi per akun, per IP, dan gabungan keduanya.
- Halaman masuk dan lupa kata sandi menjawab sama untuk email yang terdaftar maupun tidak. Halaman daftar memang memberi tahu kalau email sudah dipakai.
- Kata sandi minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol. Di produksi juga harus belum pernah bocor. Aturannya ada di `Password::defaults()` di `AppServiceProvider`, dan daftar centangnya di `FormField.svelte`.
- Mengganti kata sandi mengeluarkan semua perangkat lain.
- "Ingat saya" berlaku 30 hari, lalu harus masuk lagi. Lamanya ada di `config/auth.php`.
- Cookie sesi memakai awalan `__Host-` di HTTPS, jadi subdomain lain tidak bisa menanam cookie palsu.

### Daftar, lupa kata sandi, dan verifikasi email

| Halaman                   | Catatan                                                                                                                        |
| ------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| `/register`               | Terbuka untuk umum. Akun baru mendapat peran yang ditandai **Pendaftar baru** di menu Peran (paling banyak satu). Kalau tidak ada, akun itu tidak punya izin apa pun. Siapa saja bisa mendaftar, jadi beri peran itu izin seperlunya. Untuk menutupnya, hapus rute `register` dan `register.store` serta link-nya di `Login.svelte` dan `Welcome.svelte` |
| `/forgot-password`        | Link berlaku 60 menit dan sekali pakai. Login dua langkah tetap diminta sesudahnya                                             |
| `/verify-email`           | Panel tertutup sampai email terverifikasi, juga setelah kamu mengganti email sendiri. Akun buatan admin langsung terverifikasi |
| `/confirm-password`       | Muncul di rute yang memakai middleware `password.confirm`. Belum ada rute yang memakainya                                      |

Semuanya mengirim email, jadi isi `MAIL_*` di `.env`. Bawaannya `MAIL_MAILER=log`: email hanya ditulis ke `storage/logs`. Teks emailnya ada di `configureMails()` di `AppServiceProvider`. Kalau email tidak bisa dikirim dan kamu terkunci, jalankan `php artisan user:rescue email`.

### Login dua langkah

![Memasang login dua langkah](images/dua-langkah.webp)

Dipasang sendiri oleh tiap pengguna di **Akun saya**, atau diwajibkan dengan `TWO_FACTOR_REQUIRED=true`.

- Setiap kode hanya bisa dipakai sekali.
- Kode salah dibatasi 5 kali per 15 menit dan 20 kali per hari.
- Ada 8 kode cadangan untuk HP yang hilang.
- Kalau kode cadangan juga hilang, orang dengan izin mengubah pengguna bisa mematikannya dari halaman detail pengguna itu. Untuk admin satu-satunya, jalankan `php artisan user:rescue email`.
- Jam server harus tepat. Selisih lebih dari sekitar 30 detik membuat kode yang benar ditolak.

## Firewall

![Serangan yang ditahan](images/serangan.webp)

| Menu            | Isi                                                 |
| --------------- | --------------------------------------------------- |
| Serangan        | Permintaan yang ditolak, disimpan 30 hari           |
| Aturan WAF      | Pola yang ditolak, berupa teks atau regex           |
| Daftar hitam IP | IP atau rentang yang diblokir atau selalu diizinkan |

![Aturan WAF](images/waf.webp)

Klik sebuah serangan, atau sebuah IP di Daftar hitam IP, untuk melihat perkiraan lokasinya di peta dan nama jaringannya. Lokasi serangan dari Cloudflare kalau **Add visitor location headers** menyala, lihat [Deploy](deploy-cpanel.md#kalau-memakai-cloudflare). Selain itu, server menanyakan IP itu ke [ipwho.is](https://ipwho.is) saat detailnya dibuka, lalu mengingat jawabannya paling lama sehari. Nama jaringan selalu dari ipwho.is. Ini perkiraan kota, bukan posisi orangnya.

Dashboard dan halaman Serangan menampilkan peta asal semua serangan. Dashboard juga menampilkan jumlah IP yang sedang diblokir per negara. Keduanya hanya memakai lokasi dari Cloudflare, jadi tanpa **Add visitor location headers** petanya kosong dan negaranya "Tidak diketahui".

Batas bawaannya ada di `config/firewall.php`: 300 permintaan per menit per IP, dan blokir 60 menit setelah 10 kali gagal masuk beruntun dalam 10 menit.

Permintaan yang cocok dengan aturan WAF selalu ditolak. IP-nya diperlakukan sesuai **Tindakan** di aturan itu:

| Tindakan             | Akibatnya                                                  |
| -------------------- | ---------------------------------------------------------- |
| Blokir IP sementara  | IP masuk ke Daftar hitam IP selama 60 menit. Ini bawaannya |
| Blokir IP seterusnya | IP masuk ke Daftar hitam IP sampai dihapus                 |
| Tolak saja           | Hanya tercatat di Serangan                                 |

Satu IP bisa dipakai banyak orang, misalnya satu kantor atau pelanggan seluler. Pakai "seterusnya" hanya untuk pola yang pasti serangan.

Banyak perangkat punya dua alamat, IPv4 dan IPv6. Browser mengingat keduanya selama 30 hari, jadi memblokir salah satunya sudah cukup. Syaratnya, browser itu pernah membuka website lewat kedua alamat dan cookie-nya tidak dihapus. Kalau orangnya masih bisa masuk, blokir juga alamat satunya. Blokir otomatis hanya mengenai persis satu alamat, tidak pernah satu rentang. Rentang hanya berlaku kalau kamu mengisinya sendiri di Daftar hitam IP. Alamat IPv6 sebuah perangkat sering berganti, jadi kalau orangnya kembali dengan alamat baru, blokir jaringannya dengan menambahkan `/64` di belakang alamatnya.

Pengunjung yang IP-nya diblokir melihat halaman "Kamu tidak bisa mengakses website ini", lengkap dengan IP yang diblokir dan arahan untuk menghubungi pengelola website. Kalau sedang masuk ke panel, ia otomatis keluar. Untuk membukanya lagi, hapus IP itu di **Daftar hitam IP**.

**Terkunci oleh aturan sendiri?** Jalankan `php artisan firewall:unblock IP-kamu`. Kalau tidak bisa, isi `FIREWALL_ENABLED=false` di `.env`, perbaiki aturannya, lalu nyalakan lagi.

## Data dan file

- Setiap aksi memeriksa izin di server.
- Jenis file diperiksa dari isinya, bukan hanya dari namanya. Gambar digambar ulang.
- Upload lewat link hanya untuk pengguna yang sudah masuk, hanya HTTPS, dan alamat jaringan internal ditolak.
- Ekspor CSV mencegah rumus berbahaya di Excel.
- Riwayat aktivitas mencatat kolom yang berubah, bukan nilainya. Isinya di `storage/logs/activities/activity-*.log`, satu file per bulan, terpisah dari `laravel.log`. File yang lebih tua dari 12 bulan terhapus sendiri. Panel menampilkan sekitar 5.000 aktivitas terbaru. Nama pengguna dan judul data tertulis apa adanya di file itu.

## Log sistem

![Log sistem](images/log-terminal.webp)

Panel hanya menampilkan pesannya. Stack trace dan isi query tetap di server. Awali pesan dengan `[sukses]` supaya tampil sebagai sukses:

```php
Log::info('[sukses] Laporan harian dibuat');
```

## Batasnya

- **DDoS besar** harus ditahan sebelum sampai ke PHP, oleh Cloudflare atau hosting.
- **Aturan WAF memeriksa alamat dan nama browser, bukan isi formulir.** Isi formulir dijaga oleh validasi. Biarkan ModSecurity di cPanel tetap menyala.
- **Belum ada email pemberitahuan** untuk login baru atau kata sandi yang diganti.
- **Situs jahat bisa memancing browser pengunjungnya** mengirim permintaan mencurigakan sampai IP-nya terblokir sementara. Masukkan IP kantor sebagai "izinkan" di Daftar hitam IP.
- **Data yang dihapus** masih tersimpan di tempat sampah beserta data pribadinya, sampai dihapus permanen dari sana.
