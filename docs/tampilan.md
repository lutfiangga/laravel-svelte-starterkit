# Tampilan

## Nama, logo, dan warna

| Yang diubah                 | Tempat                                                                    |
| --------------------------- | ------------------------------------------------------------------------- |
| Nama aplikasi               | `APP_NAME` di `.env`                                                      |
| Logo                        | `resources/js/components/Logo.svelte`                                     |
| Warna utama                 | `--brand`, `--primary`, `--primary-dark` di `resources/scss/_tokens.scss` |
| Warna mode gelap dan terang | mixin `dark` dan `light` di file yang sama                                |
| Menu sidebar                | `menu` di `config/admin.php`                                              |

## Ukuran huruf

Tombol **Aa** di bilah atas mengatur ukuran huruf: empat pilihan siap pakai, atau 80 sampai 150 persen lewat slider dan isian angka. Pilihannya tersimpan di browser masing-masing, seperti tema.

Supaya ikut berubah, tulis ukuran di SCSS dengan `rem`, bukan `px`.

## Halaman error

Semua error 4xx dan 5xx memakai `resources/js/pages/Error.svelte`. Tambah atau ubah kalimatnya di `texts`. Saat `APP_DEBUG=true`, error 5xx tetap menampilkan halaman debug Laravel.

`public/error.html` dipakai kalau web server menjawab sendiri tanpa aplikasi, dan saat HP tidak ada koneksi. Kalau kalimatnya diubah, sesuaikan juga `public/sw.js`.

## Pasang di HP

Panel bisa dipasang ke layar utama. Di HP, popup-nya muncul sendiri setelah masuk; di laptop, pilih **Pasang aplikasi** di menu akun. Kalau ditutup, popup baru muncul lagi setelah 14 hari.

| File                                           | Isi                                                                                |
| ---------------------------------------------- | ---------------------------------------------------------------------------------- |
| `public/manifest.webmanifest`                  | Nama, warna, ikon, dan pintasan                                                    |
| `public/images/app`                            | Ikon aplikasi. Ganti juga `favicon.svg`, `favicon.ico`, dan `apple-touch-icon.png` |
| `resources/js/components/InstallPrompt.svelte` | Popup                                                                              |
| `public/sw.js`                                 | Halaman saat tidak ada koneksi. Isi panel tidak disimpan di HP                     |

Nama di manifest tidak ikut `APP_NAME`, jadi ganti keduanya. Fitur ini butuh HTTPS, kecuali di `localhost`.

## Layout

Halaman panel memakai `AdminLayout`, halaman masuk memakai `LoginLayout`.

![Mode terang](images/dashboard-terang.webp)

## DataTable

![Tabel produk](images/tabel.webp)

Terima semua props dari controller dengan `{...props}`, lalu tambahkan:

| Prop           | Kegunaan                                                                      |
| -------------- | ----------------------------------------------------------------------------- |
| `url`, `label` | Alamat modul dan nama datanya                                                 |
| `columns`      | Daftar kolom                                                                  |
| `filters`      | Dropdown di atas tabel. Kolomnya harus ada di `$filterable`                   |
| `detail`       | Menambah menu ke halaman detail                                               |
| `duplicable`   | Menambah menu duplikat                                                        |
| `bulkEdit`     | Mengubah satu kolom untuk banyak baris. Kolomnya harus ada di `$bulkEditable` |
| `locked`       | Menentukan baris yang tidak boleh dipilih atau diubah                         |
| `card`         | Isi kartu, memunculkan tombol tabel/kartu                                     |
| `terminal`     | Isi terminal, memunculkan tombol tabel/terminal                               |

Pilihan tiap kolom: `key`, `label`, `sortable`, `format`, `numeric` (rata kanan), `wrap` (teks panjang tampil penuh), `optional` (tersembunyi sampai dipilih), `tone` (label warna: `good`, `info`, `busy`, `bad`, `quiet`), dan `change` (nilainya bisa diganti langsung dari tabel; kolomnya harus ada di `$bulkEditable`).

![Aksi untuk banyak baris](images/pilih-banyak.webp)

![Tampilan kartu](images/kartu.webp)

![Tampilan terminal](images/aktivitas-terminal.webp)

## FormField

![Form dengan dropdown yang bisa dicari](images/form.webp)

| Kebutuhan                   | Tulis                                                            |
| --------------------------- | ---------------------------------------------------------------- |
| Teks, angka, email          | `type="..."` seperti input biasa                                 |
| Teks panjang                | `multiline`                                                      |
| Dropdown yang bisa dicari   | `options={{ nilai: 'Label' }}`                                   |
| Upload file                 | `type="file"`, ditambah `accept` dan `maxMegabytes`              |
| Upload lewat link           | tambahkan `link`, dan nama kolomnya di `$fileLinks` pada request |
| Tanggal, bisa dengan jam    | `type="date"` atau `type="datetime-local"`                       |
| Wajib diisi                 | `required`, bintang merah muncul sendiri                         |

Untuk form di luar CRUD, pakai `BaseForm`. Formulir untuk tamu sebaiknya menyalakan `honeypot` dan `captcha`, dipasangkan dengan `honeypotRules()` dan `captchaRules()` di request.

## Komponen lain

| Komponen        | Kegunaan                                 |
| --------------- | ---------------------------------------- |
| `ConfirmDialog` | Konfirmasi sebelum menghapus atau keluar |
| `Modal`         | Jendela dialog                           |
| `DetailPage`    | Halaman detail                           |
| `LogTerminal`   | Daftar log bergaya terminal              |
| `AreaChart`     | Grafik di dashboard                      |
| `GlobalSearch`  | Pencarian di topbar                      |

![Pencarian global](images/pencarian.webp)

## Ponsel

Di layar kecil, sidebar menjadi menu geser dan baris tabel berubah menjadi kartu bertumpuk.

![Tampilan ponsel](images/ponsel.webp)
