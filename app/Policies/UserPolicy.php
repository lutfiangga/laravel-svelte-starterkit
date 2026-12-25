<?php

namespace App\Policies;

use App\Models\BaseModel;
use App\Models\User;

class UserPolicy extends BasePolicy
{
    /**
     * Nobody may touch an account stronger than their own: resetting its password would hand them its access.
     */
    protected function allows(User $user, string $ability, ?BaseModel $record = null): bool
    {
        return parent::allows($user, $ability, $record)
            && (! $record instanceof User || $ability === 'view' || $this->isNotStronger($record, $user));
    }

    private function isNotStronger(User $record, User $user): bool
    {
        return ! $record->isAdmin() && $user->holdsAll($record->getAllPermissions()->pluck('name'));
    }
}
