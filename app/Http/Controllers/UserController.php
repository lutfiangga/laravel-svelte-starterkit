<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\BaseModel;

class UserController extends BaseController
{
    protected array $messages = [
        'store' => 'Pengguna ditambahkan.',
        'destroy' => 'Pengguna dihapus dan tidak bisa masuk lagi.',
    ];

    protected function formData(?BaseModel $record = null): array
    {
        return [
            'roles' => UserRequest::assignableRoles(request()->user()),
            'isSelf' => (bool) $record?->is(request()->user()),
        ];
    }
}
