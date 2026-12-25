<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class ContactMessageResource extends BaseResource
{
    protected function fields(Request $request): array
    {
        return [
            ...$this->resource->only(['name', 'email', 'message']),
            'attachment' => $this->fileUrl('attachment', 'admin.contact-messages'),
        ];
    }
}
