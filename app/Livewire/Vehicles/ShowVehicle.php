<?php

namespace App\Livewire\Vehicles;

use App\Models\Vehicle;
use Livewire\Component;

class ShowVehicle extends Component
{
    public Vehicle $vehicle;

    public function mount(Vehicle $vehicle): void
    {
        $this->authorize('view', $vehicle);

        $this->vehicle = $vehicle;
    }

    public function render(): mixed
    {
        return view('livewire.vehicles.show-vehicle')
            ->title($this->vehicle->displayName());
    }
}
