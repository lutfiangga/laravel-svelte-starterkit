# Tampilan

## Nama, logo, dan warna

| Yang diubah                 | Tempat                                                                    |
| --------------------------- | ------------------------------------------------------------------------- |
| Nama aplikasi               | `APP_NAME` di `.env`                                                      |
| Logo                        | `resources/js/components/Logo.svelte`                                     |
| Warna utama                 | `--brand`, `--primary`, `--primary-dark` di `resources/scss/_tokens.scss` |
| Warna mode gelap dan terang | mixin `dark` dan `light` di file yang sama                                |
| Menu sidebar                | `menu` di `config/admin.php`                                              |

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

Pilihan tiap kolom: `key`, `label`, `sortable`, `format`, `numeric` (rata kanan), `wrap` (teks panjang tampil penuh), `optional` (tersembunyi sampai dipilih), dan `tone` (label warna: `good`, `info`, `busy`, `bad`, `quiet`).

![Aksi untuk banyak baris](images/pilih-banyak.webp)

![Tampilan kartu](images/kartu.webp)

![Tampilan terminal](images/aktivitas-terminal.webp)

## FormField

![Form dengan dropdown yang bisa dicari](images/form.webp)

| Kebutuhan                   | Tulis                                                            |
| --------------------------- | ---------------------------------------------------------------- |
| Teks, angka, email, tanggal | `type="..."` seperti input biasa                                 |
| Teks panjang                | `multiline`                                                      |
| Dropdown yang bisa dicari   | `options={{ nilai: 'Label' }}`                                   |
| Upload file                 | `type="file"`, ditambah `accept` dan `maxMegabytes`              |
| Upload lewat link           | tambahkan `link`, dan nama kolomnya di `$fileLinks` pada request |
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
