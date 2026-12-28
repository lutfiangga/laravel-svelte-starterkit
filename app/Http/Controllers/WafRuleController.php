<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use App\Models\WafRule;

class WafRuleController extends BaseController
{
    protected array $bulkEditable = ['status', 'action'];

    protected function listData(): array
    {
        return ['targets' => WafRule::TARGETS, 'types' => WafRule::TYPES, 'actions' => WafRule::ACTIONS, 'statuses' => WafRule::STATUSES];
    }

    protected function formData(?BaseModel $record = null): array
    {
        return $this->listData();
    }
}
