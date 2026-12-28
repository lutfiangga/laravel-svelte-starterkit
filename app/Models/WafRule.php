<?php

namespace App\Models;

use App\Services\FirewallService;
use Database\Factories\WafRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * What the firewall refuses, whoever sends it. FirewallRule is about who: IP addresses.
 */
#[Fillable(['name', 'target', 'type', 'pattern', 'action', 'status'])]
class WafRule extends BaseModel
{
    /** @use HasFactory<WafRuleFactory> */
    use HasFactory;

    public const array TARGETS = ['address' => 'Alamat yang dibuka', 'user_agent' => 'Browser atau bot (user agent)'];

    public const array TYPES = ['contains' => 'Mengandung teks', 'regex' => 'Cocok dengan regex'];

    /** What happens to the IP address; the request itself is always refused. */
    public const array ACTIONS = ['block' => 'Blokir IP sementara', 'ban' => 'Blokir IP seterusnya', 'refuse' => 'Tolak saja'];

    public const array STATUSES = ['active' => 'Aktif', 'inactive' => 'Nonaktif'];

    protected array $searchable = ['name', 'pattern'];

    protected array $filterable = ['status', 'action', 'target', 'type'];

    protected array $sortable = ['name', 'target', 'type', 'status'];

    /**
     * The delimiter is a control character, so nothing in a pattern has to be escaped for it. The limit keeps a
     * badly written pattern from holding up every request.
     */
    public static function expression(string $type, string $pattern): string
    {
        return "\x01(*LIMIT_MATCH=100000)".($type === 'regex' ? $pattern : preg_quote($pattern))."\x01i";
    }

    protected static function booted(): void
    {
        $forget = function (): void {
            app(FirewallService::class)->forgetRules();
        };

        static::saved($forget);
        static::deleted($forget);
    }
}
