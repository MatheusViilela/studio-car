<?php

namespace App\Livewire\Onboarding;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\OnboardingService;
use App\Services\PlanLimitService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The guided tour shown on every page until the user finishes or skips it.
 * The step comes from OnboardingService; the browser only highlights the
 * element of the step, found by its data-tour attribute.
 *
 * @property-read string $step
 * @property-read Vehicle|null $vehicle
 */
class GuidedTour extends Component
{
    /** The page the tour is on, taken when the page loads. */
    #[Locked]
    public ?string $routeName = null;

    #[Locked]
    public ?int $vehicleId = null;

    public bool $finished = false;

    public function mount(): void
    {
        $route = request()->route();
        $this->routeName = $route?->getName();

        $vehicle = $route?->parameter('vehicle');
        $this->vehicleId = $vehicle instanceof Vehicle ? $vehicle->id : null;
    }

    #[Computed]
    public function vehicle(): ?Vehicle
    {
        return $this->vehicleId === null ? null : Vehicle::find($this->vehicleId);
    }

    #[Computed]
    public function step(): string
    {
        return app(OnboardingService::class)->step($this->user(), $this->routeName, $this->vehicle);
    }

    #[Computed]
    public function latestVehicle(): ?Vehicle
    {
        return app(OnboardingService::class)->latestVehicle($this->user());
    }

    /**
     * Test photos left, or null when the company is not on trial.
     */
    #[Computed]
    public function trialPhotos(): ?int
    {
        $company = $this->user()->company;

        return app(PlanLimitService::class)->isOnTrial($company) ? $company->trial_photos : null;
    }

    #[On('photos-stored')]
    #[On('photos-processing')]
    #[On('vehicle-status-changed')]
    public function refreshStep(): void
    {
        unset($this->step, $this->vehicle);
    }

    public function finish(OnboardingService $onboarding): void
    {
        $onboarding->finish($this->user());

        $this->finished = true;
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
