<?php

namespace App\Services;

use App\Models\Company;

/**
 * Plan limits checked before any paid processing. Plans and their limits
 * arrive with billing (config/plans.php); until then every company may process.
 */
class PlanLimitService
{
    public function canProcess(Company $company, int $photoCount): bool
    {
        return true;
    }
}
