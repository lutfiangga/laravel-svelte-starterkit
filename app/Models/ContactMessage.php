<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['name', 'email', 'message', 'attachment'])]
class ContactMessage extends BaseModel
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    protected array $searchable = ['name', 'email', 'message'];

    protected array $filterable = ['email'];

    protected array $sortable = ['name'];

    public function fileDisks(): array
    {
        return ['attachment' => 'local'];
    }
}
