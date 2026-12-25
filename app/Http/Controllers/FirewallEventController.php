<?php

namespace App\Http\Controllers;

use App\Models\FirewallEvent;

class FirewallEventController extends BaseController
{
    protected array $csvColumns = [
        'created_at' => 'Waktu',
        'ip' => 'Alamat IP',
        'reason' => 'Alasan',
        'method' => 'Metode',
        'path' => 'Alamat',
        'user_agent' => 'Perangkat',
    ];

    protected function listData(): array
    {
        // From the events themselves, so attacks stopped by a renamed or deleted rule can still be found.
        return ['reasons' => FirewallEvent::query()->distinct()->orderBy('reason')->pluck('reason', 'reason')->all()];
    }
}
