<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\Order;

class OrderController extends BaseController
{
    protected array $bulkEditable = ['status'];

    protected array $csvColumns = [
        'number' => 'Nomor',
        'customer' => 'Pelanggan',
        'email' => 'Email',
        'total' => 'Total',
        'status_label' => 'Status',
        'note' => 'Catatan',
        'created_at' => 'Masuk',
    ];

    protected function listData(): array
    {
        return ['statuses' => Order::STATUSES];
    }

    protected function formData(?BaseModel $record = null): array
    {
        return $this->listData();
    }
}
