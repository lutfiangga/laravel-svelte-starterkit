<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Validation\Rule;

class ProductRequest extends BaseRequest
{
    protected array $fileLinks = ['image'];

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'ulid', Rule::exists('categories', 'id')->withoutTrashed()],
            'sku' => ['required', 'string', 'max:30', Rule::unique('products')->ignore($this->recordId())],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', Rule::in(array_keys(Product::STATUSES))],
            'image' => ['nullable', ...$this->fileRules(['jpg', 'jpeg', 'png', 'webp'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori kosong atau tidak ditemukan.',
            'category_id.exists' => 'Kategori ini sudah tidak ada. Pilih yang lain.',
            'sku.required' => 'Isi kode produk.',
            'sku.unique' => 'Kode ini sudah dipakai, termasuk oleh produk yang terhapus.',
            'name.required' => 'Isi nama produk.',
            'price.required' => 'Isi harga.',
            'price.integer' => 'Harga harus angka bulat tanpa titik.',
            'stock.required' => 'Isi jumlah stok.',
            'status.*' => 'Status harus salah satu dari: '.implode(', ', Product::STATUSES).'.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'image.*' => 'Gambar harus berupa JPG, PNG atau WebP.',
        ];
    }
}
