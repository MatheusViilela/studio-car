<?php

namespace App\Policies;

use App\Models\Background;
use App\Models\User;

class BackgroundPolicy
{
    /**
     * Global scenes are open to every company; the others only to their own.
     */
    public function view(User $user, Background $background): bool
    {
        return $background->isAvailableTo($user->company);
    }
}
