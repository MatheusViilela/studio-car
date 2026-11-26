<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    /**
     * Owners and admins manage the company's name, logo and brand color.
     */
    public function update(User $user, Company $company): bool
    {
        return $user->company_id === $company->id
            && $user->hasRole([UserRole::Owner, UserRole::Admin]);
    }
}
