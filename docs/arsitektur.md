# Arsitektur

## Alur permintaan

```
Browser
  → Firewall, header keamanan, batas permintaan
  → Controller   memeriksa izin, memilih halaman
  → Request      memvalidasi isian
  → Service      menyimpan data dan file dalam satu transaksi
  → Model        riwayat, siapa yang mengubah, pembersihan file
  → Resource     memilih data yang boleh dilihat browser
  → Halaman Svelte
```

## Base class

Setiap modul mewarisi base class, sehingga hanya menulis hal yang berbeda.

| Base             | Yang sudah ditangani                                                                                    |
| ---------------- | ------------------------------------------------------------------------------------------------------- |
| `BaseController` | Daftar, detail, tambah, ubah, hapus, kembalikan, hapus permanen, aksi massal, ekspor, impor, unduh file |
| `BaseService`    | Transaksi, simpan dan ganti file, `beforeSave()` dan `afterSave()`                                      |
| `BaseModel`      | ULID, soft delete, pencarian dan filter, riwayat aktivitas, pembersihan file                            |
| `BaseRequest`    | Wajib login, aturan file, captcha, honeypot, file dari link                                             |
| `BaseResource`   | `id`, tanggal, dan link file                                                                            |
| `BasePolicy`     | Satu izin untuk setiap aksi                                                                             |

Hubungan antarkelas ditemukan dari namanya. `ProductController` memakai `Product`, `ProductRequest`, `ProductResource`, dan `ProductService` kalau ada.

## Folder

| Folder                    | Isi                                            |
| ------------------------- | ---------------------------------------------- |
| `app/Http/Controllers`    | Controller tiap modul dan base-nya             |
| `app/Services`            | Logika bisnis, enkripsi, firewall, gambar, CSV |
| `app/Models/Concerns`     | Bagian penyusun `BaseModel`                    |
| `config/admin.php`        | Daftar modul, izin, menu, dan pencarian global |
| `config/firewall.php`     | Batas permintaan dan lama blokir               |
| `resources/js/pages`      | Halaman, satu folder per modul                 |
| `resources/js/components` | Komponen yang dipakai bersama                  |
| `resources/scss`          | Warna, ukuran, dan gaya dasar                  |
| `stubs`                   | Cetakan yang dipakai `make:crud`               |

## Tabel dan id

- Id memakai ULID: tidak bisa ditebak, tetapi tetap urut waktu sehingga indeksnya ringan.
- Setiap migration memanggil `$table->logs()`.
- Data yang dihapus masuk tempat sampah. File upload-nya langsung dihapus dari server, jadi tidak ikut kembali saat datanya dikembalikan.
- Hapus lewat service atau model, bukan `Model::where(...)->delete()`. Cara kedua melewati pembersihan file dan riwayat.

## File upload

- Disk `local` bersifat privat, disimpan di `storage/app/private`, dan hanya bisa dibuka lewat rute yang memeriksa izin.
- Disk `public` bisa dibuka siapa saja. Jalankan `php artisan storage:link` kalau memakainya.
- Gambar diperkecil ke sisi maksimal 2000 piksel dan disimpan sebagai WebP.

## Enkripsi

`EncryptionService` mengenkripsi dengan `APP_CIPHER` (GCM atau CBC) dan menolak data yang sudah diubah orang. Kuncinya berasal dari `APP_SECRET`.

```php
use App\Services\EncryptionService;

$encryption = app(EncryptionService::class);
$tersimpan = $encryption->encrypt('3174xxxxxxxxxxxx');
$asli = $encryption->decrypt($tersimpan);
```

Kolom terenkripsi tidak bisa dicari atau diurutkan. Pakai tipe `text`, karena hasilnya lebih panjang dari aslinya.

## Hak akses

Izin ditulis `modul.aksi`, misalnya `product.update`. Daftarnya ada di `config/admin.php` dan diatur per peran dari menu **Peran**.

- Peran `admin` selalu boleh melakukan semuanya.
- Pengguna tidak bisa memberikan izin yang tidak dia miliki, atau mengubah akun yang lebih kuat darinya.
- Tombol yang disembunyikan hanya untuk kerapian. Server memeriksa izin lagi di setiap aksi.
