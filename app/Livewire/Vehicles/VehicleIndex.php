<?php

namespace App\Livewire\Vehicles;

use App\Models\Vehicle;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Veículos')]
class VehicleIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Vehicle::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Vehicle>
     */
    #[Computed]
    public function vehicles(): LengthAwarePaginator
    {
        return Vehicle::query()
            ->with('coverPhoto')
            ->when(trim($this->search) !== '', fn ($query) => $query->search(trim($this->search)))
            ->latest()
            ->paginate(12);
    }
}
