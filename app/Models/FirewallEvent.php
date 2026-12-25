<?php

namespace App\Models;

use Database\Factories\FirewallEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;

#[Fillable(['ip', 'reason', 'method', 'path', 'user_agent'])]
class FirewallEvent extends BaseModel
{
    /** @use HasFactory<FirewallEventFactory> */
    use HasFactory, Prunable;

    protected array $searchable = ['ip', 'path'];

    protected array $filterable = ['reason'];

    protected array $sortable = ['ip', 'reason', 'path'];

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->withTrashed()->where('created_at', '<', now()->subDays(30));
    }
}
