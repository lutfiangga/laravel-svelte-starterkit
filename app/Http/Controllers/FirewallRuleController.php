<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Services\IpLocationService;
use Illuminate\Support\Str;
use Inertia\Inertia;

class FirewallRuleController extends BaseController
{
    protected function listData(): array
    {
        return ['actions' => FirewallRule::ACTIONS];
    }

    protected function formData(?BaseModel $record = null): array
    {
        return [...$this->listData(), 'ip' => request()->string('ip')->limit(50, '')->toString(), 'yours' => request()->ip()];
    }

    protected function showData(BaseModel $record): array
    {
        $ip = (string) $record->getAttribute('ip');

        return [
            // Where its last attack came from, if Cloudflare told us at the time.
            'seen' => FirewallEvent::query()->where('ip', $ip)->whereNotNull('latitude')->latest()->first(['country', 'region', 'city', 'latitude', 'longitude']),
            // A range is looked up by its first address. Asked for after the page is on screen, because another website has to answer.
            'lookup' => Inertia::defer(fn (): array => ['found' => app(IpLocationService::class)->find(Str::before($ip, '/'))]),
        ];
    }
}
