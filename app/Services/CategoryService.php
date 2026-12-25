<?php

namespace App\Services;

use App\Models\BaseModel;
use App\Models\Category;
use Illuminate\Validation\ValidationException;

/**
 * @extends BaseService<Category>
 */
class CategoryService extends BaseService
{
    public function delete(BaseModel $record): void
    {
        if ($record->products()->exists()) {
            throw ValidationException::withMessages(['form' => "Kategori {$record->name} masih punya produk. Pindahkan dulu produknya."]);
        }

        parent::delete($record);
    }

    public function purge(BaseModel $record): void
    {
        if ($record->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['form' => "Kategori {$record->name} masih dipakai produk yang terhapus. Hapus permanen dulu produknya."]);
        }

        parent::purge($record);
    }
}
