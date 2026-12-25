<?php

namespace App\Http\Controllers;

use App\Models\Activity;

class ActivityController extends BaseController
{
    protected array $csvColumns = [
        'created_at' => 'Waktu',
        'user' => 'Pengguna',
        'action_label' => 'Aksi',
        'subject' => 'Menu',
        'title' => 'Data',
        'fields' => 'Kolom yang berubah',
    ];

    protected function listData(): array
    {
        return [
            'actions' => Activity::ACTIONS,
            'subjects' => array_map(fn (array $module): string => $module['label'], config('admin.modules')),
        ];
    }
}
