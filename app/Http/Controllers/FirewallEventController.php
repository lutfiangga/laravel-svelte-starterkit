<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\FirewallEvent;
use App\Services\IpLocationService;
use Inertia\Inertia;

class FirewallEventController extends BaseController
{
    protected array $csvColumns = [
        'created_at' => 'Waktu',
        'ip' => 'Alamat IP',
        'reason' => 'Alasan',
        'method' => 'Metode',
        'path' => 'Alamat',
        'device' => 'Perangkat',
    ];

    protected function listData(): array
    {
        // From the events themselves, so attacks stopped by a renamed or deleted rule can still be found.
        return ['reasons' => FirewallEvent::query()->distinct()->orderBy('reason')->pluck('reason', 'reason')->all()];
    }

    protected function showData(BaseModel $record): array
    {
        // Asked for after the page is on screen, because another website has to answer.
        return ['lookup' => Inertia::defer(fn (): array => ['found' => app(IpLocationService::class)->find((string) $record->getAttribute('ip'))])];
    }
}
