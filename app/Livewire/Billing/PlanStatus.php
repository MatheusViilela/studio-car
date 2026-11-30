<?php

namespace App\Livewire\Billing;

use App\Models\Company;
use App\Models\User;
use App\Services\PlanLimitService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The bar on top of every page while the company has no active plan (test
 * photos left, test finished, payment problem) and the plans modal, opened
 * with the browser event "open-plans".
 *
 * @property-read Company $company
 * @property-read string|null $state
 * @property-read int|null $remaining
 */
class PlanStatus extends Component
{
    #[Computed]
    public function company(): Company
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->company;
    }

    /**
     * What the bar says: "trial", "trial-finished", "payment-problem",
     * "no-plan" or null when everything is fine.
     */
    #[Computed]
    public function state(): ?string
    {
        $limits = app(PlanLimitService::class);

        return match (true) {
            $limits->isUnlimited($this->company) => null,
            $this->company->subscribed(PlanLimitService::SUBSCRIPTION) => null,
            $limits->hasPaymentProblem($this->company) => 'payment-problem',
            $this->company->trial_photos > 0 && $this->remaining > 0 => 'trial',
            $this->company->trial_photos > 0 => 'trial-finished',
            default => 'no-plan',
        };
    }

    #[Computed]
    public function remaining(): ?int
    {
        return app(PlanLimitService::class)->remaining($this->company);
    }

    /**
     * @return Collection<string, array{name: string, description: string, price_id: string|null, price_cents: int, photos_per_month: int, featured?: bool}>
     */
    #[Computed]
    public function plans(): Collection
    {
        return app(PlanLimitService::class)->plans();
    }

    #[On('vehicle-status-changed')]
    #[On('photos-processing')]
    public function refreshStatus(): void
    {
        unset($this->state, $this->remaining);
    }
}
