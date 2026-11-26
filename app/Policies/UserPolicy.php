<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Users may delete only their own account, and the owner may not,
     * because the company would be left without an owner.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->is($model) && ! $model->isOwner();
    }
}
