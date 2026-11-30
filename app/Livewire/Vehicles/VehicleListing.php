<?php

namespace App\Livewire\Vehicles;

use App\Models\Vehicle;
use App\Services\ListingService;
use Flux\Flux;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Throwable;

/**
 * The sales description of the vehicle, written by the AI and streamed
 * into the page while it is generated.
 */
class VehicleListing extends Component
{
    public Vehicle $vehicle;

    public string $description = '';

    public function mount(Vehicle $vehicle): void
    {
        $this->authorize('view', $vehicle);

        $this->vehicle = $vehicle;
        $this->description = $vehicle->listing_description ?? '';
    }

    public function generate(ListingService $listingService): void
    {
        $this->authorize('update', $this->vehicle);

        $this->stream(to: 'listing', content: '', replace: true);

        try {
            $this->description = $listingService->generate(
                $this->vehicle,
                fn (string $chunk) => $this->stream(to: 'listing', content: $chunk),
            );
        } catch (Throwable $exception) {
            Log::warning('The sales description could not be written.', ['vehicle' => $this->vehicle->id, 'error' => $exception->getMessage()]);

            Flux::toast(variant: 'danger', text: 'Não foi possível escrever a descrição agora. Tente de novo em instantes.');

            return;
        }

        Flux::toast(variant: 'success', text: 'Descrição pronta. Confira antes de publicar.');
    }
}
