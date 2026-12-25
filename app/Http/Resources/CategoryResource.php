<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class CategoryResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return $this->resource->only(['name', 'description']);
    }
}
