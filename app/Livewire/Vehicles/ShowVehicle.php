<?php

namespace App\Livewire\Vehicles;

use App\Models\Vehicle;
use Livewire\Attributes\On;
use Livewire\Component;

class ShowVehicle extends Component
{
    public Vehicle $vehicle;

    public function mount(Vehicle $vehicle): void
    {
        $this->authorize('view', $vehicle);

        $this->vehicle = $vehicle;
    }

    #[On('vehicle-status-changed')]
    public function refreshVehicle(): void
    {
        $this->vehicle->refresh();
    }

    public function render(): mixed
    {
        return view('livewire.vehicles.show-vehicle')
            ->title($this->vehicle->displayName());
    }
}
