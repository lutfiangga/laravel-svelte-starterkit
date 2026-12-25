<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class FirewallRuleResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['ip', 'action', 'reason']),
            'expires_at' => $this->resource->expires_at?->toIso8601String(),
            'active' => $this->resource->expires_at === null || $this->resource->expires_at->isFuture(),
        ];
    }
}
