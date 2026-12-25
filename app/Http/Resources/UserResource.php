<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class UserResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['name', 'email']),
            'two_factor' => $this->resource->hasTwoFactor(),
            'roles' => $this->resource->roles->pluck('name')->all(),
        ];
    }
}
