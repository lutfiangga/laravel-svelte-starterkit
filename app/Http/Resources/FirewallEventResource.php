<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class FirewallEventResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return $this->resource->only(['ip', 'reason', 'method', 'path', 'user_agent']);
    }
}
