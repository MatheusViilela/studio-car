<?php

namespace App\Livewire\Vehicles;

use App\Livewire\Forms\VehicleForm;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehicleService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Novo veículo')]
class CreateVehicle extends Component
{
    public VehicleForm $form;

    public function mount(): void
    {
        $this->authorize('create', Vehicle::class);
    }

    public function save(VehicleService $vehicleService): void
    {
        $this->authorize('create', Vehicle::class);

        /** @var User $user */
        $user = Auth::user();

        $vehicle = $vehicleService->create($user, $this->form->toVehicleData());

        Flux::toast(variant: 'success', text: 'Veículo cadastrado.');

        $this->redirectRoute('vehicles.show', $vehicle, navigate: true);
    }
}
