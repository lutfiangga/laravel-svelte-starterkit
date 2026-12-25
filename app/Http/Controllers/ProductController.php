<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\Category;
use App\Models\Product;

class ProductController extends BaseController
{
    protected array $bulkEditable = ['status'];

    protected array $csvColumns = [
        'sku' => 'Kode',
        'name' => 'Nama',
        'category' => 'Kategori',
        'price' => 'Harga',
        'stock' => 'Stok',
        'status_label' => 'Status',
        'description' => 'Keterangan',
    ];

    /**
     * People write the category's name and the status as they see it on screen.
     */
    protected function fromCsv(array $row): array
    {
        $row['category_id'] = Category::query()->where('name', $row['category'])->value('id');
        $row['status'] = array_search($row['status_label'], Product::STATUSES, true) ?: $row['status_label'];
        unset($row['category'], $row['status_label']);

        return $row;
    }

    protected function listData(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'statuses' => Product::STATUSES,
        ];
    }

    protected function formData(?BaseModel $record = null): array
    {
        return $this->listData();
    }
}
