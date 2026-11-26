<?php

use App\Models\Vehicle;

test('display name combines brand, model, version and years', function (array $attributes, string $expected) {
    expect(Vehicle::factory()->make($attributes)->displayName())->toBe($expected);
})->with([
    'different years' => [['brand' => 'Volkswagen', 'model' => 'Polo', 'version' => 'Highline', 'manufacture_year' => 2023, 'model_year' => 2024], 'Volkswagen Polo Highline 2023/2024'],
    'same year' => [['brand' => 'Fiat', 'model' => 'Argo', 'version' => null, 'manufacture_year' => 2022, 'model_year' => 2022], 'Fiat Argo 2022'],
    'no years' => [['brand' => 'Fiat', 'model' => 'Argo', 'version' => null, 'manufacture_year' => null, 'model_year' => null], 'Fiat Argo'],
    'only plate' => [['brand' => null, 'model' => null, 'version' => null, 'plate' => 'ABC1234'], 'ABC-1234'],
    'nothing' => [['brand' => null, 'model' => null, 'version' => null, 'plate' => null], 'Veículo sem identificação'],
]);

test('Mercosul plates are shown without a dash', function () {
    expect(Vehicle::factory()->make(['plate' => 'ABC1D23'])->formattedPlate())->toBe('ABC1D23');
});
