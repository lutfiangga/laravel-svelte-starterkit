# Membuat modul baru

Contoh di halaman ini membuat modul **Pemasok** lengkap: tabel dengan pencarian, filter, urutan, pilihan banyak baris, form, halaman detail, ekspor, impor, tempat sampah, dan izin akses.

## 1. Buat filenya

```bash
php artisan make:crud Supplier
```

Perintah ini membuat model, migration, factory, controller, policy, request, dan resource. Controller dan policy sudah bisa dipakai tanpa diisi.

## 2. Isi kolom tabel

Di `database/migrations/..._create_suppliers_table.php`, tambahkan kolom di antara `id` dan `logs()`:

```php
$table->ulid('id')->primary();
$table->string('name', 150);
$table->string('phone', 30)->nullable();
$table->string('status', 20)->default('active')->index();
$table->string('logo')->nullable();
$table->logs();
```

`$table->logs()` wajib ada di setiap tabel. Isinya: `deleted`, `deleted_at`, `created_at`, `updated_at`, serta siapa, perangkat apa, dan IP mana yang membuat dan mengubah data.

## 3. Model

`app/Models/Supplier.php`

```php
<?php

namespace App\Models;

use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['name', 'phone', 'status', 'logo'])]
class Supplier extends BaseModel
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    public const array STATUSES = ['active' => 'Aktif', 'inactive' => 'Tidak aktif'];

    protected array $searchable = ['name', 'phone'];

    protected array $filterable = ['status'];

    protected array $sortable = ['name', 'status'];

    public function fileDisks(): array
    {
        return ['logo' => 'local'];
    }
}
```

- Hanya kolom di `$searchable`, `$filterable`, dan `$sortable` yang bisa dipakai dari URL.
- `fileDisks()` mendaftarkan kolom upload. `local` berarti privat, `public` berarti bisa dibuka siapa saja.
- Kalau data tidak punya kolom `name`, tulis juga `title()` supaya riwayat aktivitas tahu harus menampilkan apa.

## 4. Validasi

`app/Http/Requests/SupplierRequest.php`

```php
<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use Illuminate\Validation\Rule;

class SupplierRequest extends BaseRequest
{
    protected array $fileLinks = ['logo'];

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(array_keys(Supplier::STATUSES))],
            'logo' => ['nullable', ...$this->fileRules(['jpg', 'jpeg', 'png', 'webp'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama pemasok.',
            'status.*' => 'Status harus salah satu dari: '.implode(', ', Supplier::STATUSES).'.',
            'logo.*' => 'Logo harus berupa JPG, PNG atau WebP, maksimal 2 MB.',
        ];
    }
}
```

`$fileLinks` mengizinkan file diisi lewat link. Untuk kolom unik, pakai `Rule::unique('suppliers')->ignore($this->recordId())`.

## 5. Data yang dikirim ke browser

`app/Http/Resources/SupplierResource.php`

```php
<?php

namespace App\Http\Resources;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['name', 'phone', 'status']),
            'status_label' => Supplier::STATUSES[$this->resource->status] ?? $this->resource->status,
            'logo' => $this->fileUrl('logo', 'admin.suppliers'),
        ];
    }
}
```

Kolom yang tidak ditulis di sini tidak pernah sampai ke browser.

## 6. Controller

`app/Http/Controllers/SupplierController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\Supplier;

class SupplierController extends BaseController
{
    protected array $bulkEditable = ['status'];

    protected array $csvColumns = [
        'name' => 'Nama',
        'phone' => 'Telepon',
        'status_label' => 'Status',
    ];

    protected function fromCsv(array $row): array
    {
        $row['status'] = array_search($row['status_label'], Supplier::STATUSES, true) ?: $row['status_label'];
        unset($row['status_label']);

        return $row;
    }

    protected function listData(): array
    {
        return ['statuses' => Supplier::STATUSES];
    }

    protected function formData(?BaseModel $record = null): array
    {
        return $this->listData();
    }
}
```

Semua isinya opsional. Controller kosong pun sudah punya daftar, detail, tambah, ubah, dan hapus.

## 7. Rute

Di `routes/web.php`, di dalam grup `admin.`:

```php
Route::crud('suppliers', SupplierController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']);
```

Argumen ketiga menentukan apa saja yang dibuka:

| Kebutuhan                       | Tulis                                |
| ------------------------------- | ------------------------------------ |
| Hanya lihat                     | `['view']`                           |
| Lihat dan ubah                  | `['view', 'update']`                 |
| CRUD biasa dengan tempat sampah | tidak perlu argumen ketiga           |
| Hapus permanen, ekspor, impor   | sebutkan `purge`, `export`, `import` |

Tombol di halaman mengikuti rute yang dibuka dan izin pengguna.

## 8. Izin, menu, dan pencarian

Di `config/admin.php`:

```php
// 'modules'
'supplier' => ['label' => 'Pemasok', 'abilities' => ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']],

// 'search', kalau ingin muncul di pencarian global
['model' => Supplier::class, 'label' => 'Pemasok', 'icon' => 'box', 'route' => 'admin.suppliers', 'detail' => 'phone'],

// 'menu', di dalam 'items' salah satu grup
['label' => 'Pemasok', 'route' => 'admin.suppliers.index', 'permission' => 'supplier.view'],
```

Nama modul adalah nama model dalam bentuk kebab-case, misalnya `PurchaseOrder` menjadi `purchase-order`.

Lalu jalankan:

```bash
php artisan migrate
php artisan db:seed --class=AccessSeeder
php artisan wayfinder:generate --with-form
```

Perintah kedua mendaftarkan izin baru dan aman diulang. Admin langsung mendapat semua izin, peran lain diatur di menu **Peran**.

## 9. Halaman

`resources/js/pages/Supplier/Index.svelte`

```svelte
<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/suppliers';
    import type { CrudIndex } from '@/types';

    type Supplier = {
        id: string;
        name: string;
        phone: string | null;
        status: string;
        status_label: string;
        created_at: string;
    };

    let {
        statuses,
        ...props
    }: CrudIndex<Supplier> & { statuses: Record<string, string> } = $props();
</script>

<AdminLayout title="Pemasok" description="Tempat kamu membeli barang.">
    <DataTable
        {...props}
        url={index.url()}
        label="pemasok"
        detail
        bulkEdit={{ key: 'status', label: 'Status', options: statuses }}
        filters={[{ key: 'status', label: 'Status', options: statuses }]}
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'phone', label: 'Telepon' },
            {
                key: 'status_label',
                label: 'Status',
                tone: (row) => (row.status === 'active' ? 'good' : 'quiet'),
                change: () => statuses,
            },
            {
                key: 'created_at',
                label: 'Dibuat',
                sortable: true,
                optional: true,
                format: dateTime,
            },
        ]}
    />
</AdminLayout>
```

`resources/js/pages/Supplier/Form.svelte`

```svelte
<script lang="ts">
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/suppliers';

    let {
        item,
        statuses,
    }: {
        item: {
            id: string;
            name: string;
            phone: string | null;
            status: string;
            logo: string | null;
        } | null;
        statuses: Record<string, string>;
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="pemasok">
    {#snippet children(errors)}
        <FormField
            label="Nama"
            name="name"
            maxlength={150}
            required
            value={item?.name}
            error={errors.name}
        />
        <FormField
            label="Telepon (opsional)"
            name="phone"
            type="tel"
            maxlength={30}
            value={item?.phone}
            error={errors.phone}
        />
        <FormField
            label="Status"
            name="status"
            options={statuses}
            required
            value={item?.status ?? 'active'}
            error={errors.status}
        />
        <FormField
            label="Logo (opsional)"
            name="logo"
            type="file"
            accept=".jpg,.jpeg,.png,.webp"
            maxMegabytes={2}
            link
            current={item?.logo}
            error={errors.logo}
        />
    {/snippet}
</CrudForm>
```

`resources/js/pages/Supplier/Show.svelte`

```svelte
<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/suppliers';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        name: string;
        phone: string | null;
        status_label: string;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.name}
    rows={[
        { label: 'Telepon', value: item.phone ?? 'Belum diisi' },
        { label: 'Status', value: item.status_label },
        { label: 'Dibuat', value: dateTime(item.created_at) },
    ]}
/>
```

Pilihan lengkap `DataTable` dan `FormField` ada di [Tampilan](tampilan.md).

## Kalau butuh aturan khusus

| Kebutuhan                                     | Tempat                                                    |
| --------------------------------------------- | --------------------------------------------------------- |
| Mengubah data sebelum disimpan                | `SupplierService extends BaseService`, isi `beforeSave()` |
| Menyimpan relasi setelah data tersimpan       | `afterSave()` di service yang sama                        |
| Menolak penghapusan dalam kondisi tertentu    | `delete()` di service, contohnya `CategoryService`        |
| Membatasi per data, misalnya hanya pemiliknya | `allows()` di policy                                      |
| Validasi tambah dan ubah berbeda              | `StoreSupplierRequest` dan `UpdateSupplierRequest`        |

Service dan request khusus ditemukan otomatis dari namanya, tidak perlu didaftarkan.
