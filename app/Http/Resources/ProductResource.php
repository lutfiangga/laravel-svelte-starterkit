<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['category_id', 'sku', 'name', 'description', 'price', 'stock', 'status']),
            'status_label' => Product::STATUSES[$this->resource->status] ?? $this->resource->status,
            'category' => $this->resource->category?->name,
            'image' => $this->fileUrl('image', 'admin.products'),
        ];
    }
}
