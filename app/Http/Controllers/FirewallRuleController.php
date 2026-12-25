<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\FirewallRule;

class FirewallRuleController extends BaseController
{
    protected function listData(): array
    {
        return ['actions' => FirewallRule::ACTIONS];
    }

    protected function formData(?BaseModel $record = null): array
    {
        return [...$this->listData(), 'ip' => request()->string('ip')->limit(50, '')->toString()];
    }
}
