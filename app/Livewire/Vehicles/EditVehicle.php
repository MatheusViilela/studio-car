<?php

namespace App\Livewire\Vehicles;

use App\Livewire\Forms\VehicleForm;
use App\Models\Vehicle;
use App\Services\VehicleService;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Editar veículo')]
class EditVehicle extends Component
{
    public Vehicle $vehicle;

    public VehicleForm $form;

    public function mount(Vehicle $vehicle): void
    {
        $this->authorize('update', $vehicle);

        $this->vehicle = $vehicle;
        $this->form->setVehicle($vehicle);
    }

    public function save(VehicleService $vehicleService): void
    {
        $this->authorize('update', $this->vehicle);

        $vehicleService->update($this->vehicle, $this->form->toVehicleData());

        Flux::toast(variant: 'success', text: 'Alterações salvas.');

        $this->redirectRoute('vehicles.show', $this->vehicle, navigate: true);
    }
}
