<?php

namespace App\Services;

use App\Enums\PhotoStatus;
use App\Enums\VehicleStatus;
use App\Models\User;
use App\Models\Vehicle;

/**
 * The guided tour of a new account: register a vehicle, upload its photos
 * and send them to the studio. The step follows what the user has really
 * done, so it survives reloads and works on any device.
 */
class OnboardingService
{
    /**
     * The step to show on the page the user is on.
     *
     * @param  string|null  $routeName  The route of the page.
     * @param  Vehicle|null  $vehicle  The vehicle of the page, on a vehicle page.
     * @return 'welcome'|'continue'|'vehicle-form'|'upload'|'process'|'processing'|'result'
     */
    public function step(User $user, ?string $routeName, ?Vehicle $vehicle): string
    {
        if ($routeName === 'vehicles.create') {
            return 'vehicle-form';
        }

        if ($routeName === 'vehicles.show' && $vehicle !== null) {
            return match (true) {
                $vehicle->photos()->where('status', PhotoStatus::Done)->exists() => 'result',
                $vehicle->status === VehicleStatus::Processing => 'processing',
                $vehicle->photos()->exists() => 'process',
                default => 'upload',
            };
        }

        return $this->latestVehicle($user) === null ? 'welcome' : 'continue';
    }

    /**
     * The vehicle to come back to when the tour is left halfway.
     */
    public function latestVehicle(User $user): ?Vehicle
    {
        return Vehicle::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->latest('id')
            ->first();
    }

    public function finish(User $user): void
    {
        $user->forceFill(['onboarded_at' => now()])->save();
    }
}
