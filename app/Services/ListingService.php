<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Services\Listing\Contracts\ListingWriter;
use Closure;

/**
 * The sales description of a vehicle, written by the AI from the vehicle's
 * own data and kept on the vehicle.
 */
class ListingService
{
    public function __construct(private ListingWriter $writer) {}

    /**
     * Write a new description, streaming it, and keep it on the vehicle.
     *
     * @param  Closure(string): void  $onChunk
     */
    public function generate(Vehicle $vehicle, Closure $onChunk): string
    {
        $description = $this->writer->write($this->facts($vehicle), $vehicle->company->name, $onChunk);

        $vehicle->forceFill(['listing_description' => $description])->save();

        return $description;
    }

    /**
     * What the AI may use, labeled in Portuguese. The plate is left out on
     * purpose: it never goes in an ad.
     *
     * @return array<string, string>
     */
    public function facts(Vehicle $vehicle): array
    {
        return collect([
            'Marca' => $vehicle->brand,
            'Modelo' => $vehicle->model,
            'Versão' => $vehicle->version,
            'Ano' => $vehicle->formattedYears(),
            'Cor' => $vehicle->color,
            'Quilometragem' => $vehicle->formattedMileage(),
            'Câmbio' => $vehicle->transmission?->label(),
            'Combustível' => $vehicle->fuel?->label(),
            'Portas' => $vehicle->doors === null ? null : (string) $vehicle->doors,
            'Preço' => $vehicle->formattedPrice(),
            'Observações do lojista' => $vehicle->notes,
        ])
            ->filter(fn (?string $value): bool => filled($value))
            ->map(fn (?string $value): string => trim((string) $value))
            ->all();
    }
}
