# Keamanan

## Login

- Percobaan masuk dibatasi per akun, per IP, dan gabungan keduanya.
- Pesan dan waktu jawaban sama untuk email yang terdaftar maupun tidak.
- Di produksi, kata sandi minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol, serta belum pernah bocor.
- Mengganti kata sandi mengeluarkan semua perangkat lain.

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

| Menu       | Isi                                                 |
| ---------- | --------------------------------------------------- |
| Serangan   | Permintaan yang ditolak, disimpan 30 hari           |
| Aturan WAF | Pola yang ditolak, berupa teks atau regex           |
| Aturan IP  | IP atau rentang yang diblokir atau selalu diizinkan |

![Aturan WAF](images/waf.webp)

Batas bawaannya ada di `config/firewall.php`: 300 permintaan per menit per IP, dan blokir 60 menit setelah 10 permintaan mencurigakan dalam 10 menit.

**Terkunci oleh aturan sendiri?** Jalankan `php artisan firewall:unblock IP-kamu`. Kalau tidak bisa, isi `FIREWALL_ENABLED=false` di `.env`, perbaiki aturannya, lalu nyalakan lagi.

## Data dan file

- Setiap aksi memeriksa izin di server.
- Jenis file diperiksa dari isinya, bukan hanya dari namanya. Gambar digambar ulang.
- Upload lewat link hanya untuk pengguna yang sudah masuk, hanya HTTPS, dan alamat jaringan internal ditolak.
- Ekspor CSV mencegah rumus berbahaya di Excel.
- Riwayat aktivitas mencatat kolom yang berubah, bukan nilainya.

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
- **Situs jahat bisa memancing browser pengunjungnya** mengirim permintaan mencurigakan sampai IP-nya terblokir sementara. Masukkan IP kantor sebagai "izinkan" di Aturan IP.
- **Pesan yang dihapus** masih tersimpan di tempat sampah beserta data pribadinya.
