<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Scopes every query to the logged-in user's company and fills company_id on create.
 * Without a logged-in user (queue jobs, commands) the scope does nothing, so callers
 * there must always work with explicit models.
 *
 * @property int $company_id
 * @property-read Company $company
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query): void {
            $user = Auth::user();

            if ($user instanceof User) {
                $query->where($query->qualifyColumn('company_id'), $user->company_id);
            }
        });

        static::creating(function (self $model): void {
            $user = Auth::user();

            if (empty($model->company_id) && $user instanceof User) {
                $model->company_id = $user->company_id;
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
