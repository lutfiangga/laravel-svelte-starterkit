<?php

namespace App\Http\Resources;

use App\Models\Activity;
use Illuminate\Http\Request;

class ActivityResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        $subject = $this->resource->subject;

        return [
            'user' => $this->resource->user?->name,
            'action' => $this->resource->action,
            'action_label' => Activity::ACTIONS[$this->resource->action] ?? $this->resource->action,
            'subject' => config("admin.modules.{$subject}.label", $subject),
            'title' => $this->resource->title,
            'fields' => implode(', ', $this->resource->fields ?? []),
        ];
    }
}
