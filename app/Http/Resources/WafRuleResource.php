<?php

namespace App\Http\Resources;

use App\Models\WafRule;
use Illuminate\Http\Request;

class WafRuleResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['name', 'target', 'type', 'pattern', 'action', 'status']),
            'target_label' => WafRule::TARGETS[$this->resource->target] ?? $this->resource->target,
            'type_label' => WafRule::TYPES[$this->resource->type] ?? $this->resource->type,
            'action_label' => WafRule::ACTIONS[$this->resource->action] ?? $this->resource->action,
            'status_label' => WafRule::STATUSES[$this->resource->status] ?? $this->resource->status,
        ];
    }
}
