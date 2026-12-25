<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'sku', 'name', 'description', 'price', 'stock', 'status', 'image'])]
class Product extends BaseModel
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const array STATUSES = ['active' => 'Dijual', 'draft' => 'Draf', 'archived' => 'Diarsipkan'];

    protected array $searchable = ['name', 'sku'];

    protected array $filterable = ['category_id', 'status'];

    protected array $sortable = ['name', 'sku', 'price', 'stock', 'status'];

    protected array $listWith = ['category'];

    public function fileDisks(): array
    {
        return ['image' => 'local'];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price' => 'integer', 'stock' => 'integer'];
    }
}
