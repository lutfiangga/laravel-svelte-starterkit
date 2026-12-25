<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['number', 'customer', 'email', 'total', 'status', 'note']),
            'status_label' => Order::STATUSES[$this->resource->status] ?? $this->resource->status,
        ];
    }
}
