<?php

namespace App\Models;

use App\Models\Concerns\HasListing;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property bool $is_default Given to everyone who signs up; at most one role has it.
 */
class Role extends SpatieRole
{
    use HasListing, HasUlids;

    /**
     * Set here because a class may not redeclare the defaults of a trait it uses itself.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->searchable = ['name'];
        $this->sortable = ['name', 'users_count'];
        $this->listWith = ['permissions'];
    }

    protected static function booted(): void
    {
        static::saved(function (self $role): void {
            if ($role->is_default) {
                static::query()->whereKeyNot($role->getKey())->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}
