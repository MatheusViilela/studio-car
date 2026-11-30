<?php

use App\Enums\Transmission;
use App\Models\Vehicle;
use App\Services\ListingService;

test('the ai gets the vehicle facts and the notes, never the plate', function () {
    $vehicle = Vehicle::factory()->create([
        'plate' => 'ABC1D23',
        'brand' => 'Volkswagen',
        'model' => 'Polo',
        'version' => 'Highline',
        'transmission' => Transmission::Automatic,
        'color' => null,
        'notes' => 'Teto solar, revisões na concessionária.',
    ]);

    $facts = app(ListingService::class)->facts($vehicle);

    expect($facts)
        ->toMatchArray(['Marca' => 'Volkswagen', 'Modelo' => 'Polo', 'Versão' => 'Highline', 'Observações do lojista' => 'Teto solar, revisões na concessionária.'])
        ->not->toHaveKey('Cor')
        ->and(implode(' ', $facts))->not->toContain('ABC');
});

test('the description is streamed and kept on the vehicle', function () {
    $vehicle = Vehicle::factory()->create(['brand' => 'Fiat', 'model' => 'Argo']);
    $streamed = '';

    $description = app(ListingService::class)->generate($vehicle, function (string $chunk) use (&$streamed): void {
        $streamed .= $chunk;
    });

    expect($streamed)->toBe($description)
        ->and($description)->toContain('Marca: Fiat')
        ->and($vehicle->refresh()->listing_description)->toBe($description);
});
