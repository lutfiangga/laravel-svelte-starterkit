<?php

namespace App\Policies;

use App\Models\User;

class ContactMessagePolicy extends BasePolicy
{
    /**
     * Anyone may send a message, guests included. Everything else needs contact-message.* permissions.
     */
    public function create(?User $user): bool
    {
        return true;
    }
}
