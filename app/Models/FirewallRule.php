<?php

namespace App\Models;

use App\Services\FirewallService;
use Carbon\CarbonImmutable;
use Database\Factories\FirewallRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property CarbonImmutable|null $expires_at
 */
#[Fillable(['ip', 'action', 'reason', 'expires_at'])]
class FirewallRule extends BaseModel
{
    /** @use HasFactory<FirewallRuleFactory> */
    use HasFactory;

    public const array ACTIONS = ['block' => 'Blokir', 'allow' => 'Selalu izinkan'];

    protected array $searchable = ['ip', 'reason'];

    protected array $filterable = ['action'];

    protected array $sortable = ['ip', 'action', 'expires_at'];

    protected static function booted(): void
    {
        $forget = function (): void {
            app(FirewallService::class)->forgetRules();
        };

        static::saved($forget);
        static::deleted($forget);
    }

    public function title(): string
    {
        return (string) $this->ip;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
