<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vehicle;

class VehicleService
{
    /**
     * Register a vehicle for the creator's company. New vehicles start as drafts.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $creator, array $data): Vehicle
    {
        $vehicle = new Vehicle($data);
        $vehicle->company_id = $creator->company_id;
        $vehicle->created_by = $creator->id;
        $vehicle->save();

        return $vehicle;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Vehicle $vehicle, array $data): Vehicle
    {
        $vehicle->update($data);

        return $vehicle;
    }
}
