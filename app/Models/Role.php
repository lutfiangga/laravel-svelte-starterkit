<?php

namespace App\Models;

use App\Models\Concerns\HasListing;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Spatie\Permission\Models\Role as SpatieRole;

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
}
