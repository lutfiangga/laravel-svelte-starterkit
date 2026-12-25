<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['number', 'customer', 'email', 'total', 'status', 'note'])]
class Order extends BaseModel
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const array STATUSES = [
        'pending' => 'Menunggu dibayar',
        'paid' => 'Dibayar',
        'shipped' => 'Dikirim',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected array $searchable = ['number', 'customer', 'email'];

    protected array $filterable = ['status'];

    protected array $sortable = ['number', 'customer', 'total', 'status'];

    public function title(): string
    {
        return (string) $this->number;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['total' => 'integer'];
    }
}
