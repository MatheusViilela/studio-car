<?php

use App\Enums\VehicleStatus;
use App\Livewire\Vehicles\CreateVehicle;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('create vehicle page is displayed', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('vehicles.create'))
        ->assertOk();
});

test('vehicle is created as a draft for the user company with normalized values', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(CreateVehicle::class)
        ->set('form.plate', 'abc-1d23')
        ->set('form.mileage', '45.000')
        ->set('form.price', '85.900,50')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('vehicles.show', Vehicle::sole()));

    $vehicle = Vehicle::sole();

    expect($vehicle->company_id)->toBe($user->company_id)
        ->and($vehicle->created_by)->toBe($user->id)
        ->and($vehicle->status)->toBe(VehicleStatus::Draft)
        ->and($vehicle->plate)->toBe('ABC1D23')
        ->and($vehicle->mileage)->toBe(45000)
        ->and($vehicle->price_cents)->toBe(8590050)
        ->and($vehicle->brand)->toBeNull();
});

test('vehicle can be created with brand and model but no plate', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(CreateVehicle::class)
        ->set('form.brand', 'Volkswagen')
        ->set('form.model', 'Polo')
        ->call('save')
        ->assertHasNoErrors();

    expect(Vehicle::sole()->displayName())->toBe('Volkswagen Polo');
});

test('an empty vehicle shows a single error on the plate', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(CreateVehicle::class)
        ->call('save')
        ->assertHasErrors(['form.plate' => 'Informe a placa ou a marca e o modelo.'])
        ->assertHasNoErrors(['form.brand', 'form.model']);

    expect(Vehicle::count())->toBe(0);
});

test('brand without plate also requires the model', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(CreateVehicle::class)
        ->set('form.brand', 'Volkswagen')
        ->call('save')
        ->assertHasErrors(['form.model' => 'Informe também o modelo, ou só a placa.'])
        ->assertHasNoErrors(['form.plate', 'form.brand']);
});

test('model without plate also requires the brand', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(CreateVehicle::class)
        ->set('form.model', 'Polo')
        ->call('save')
        ->assertHasErrors(['form.brand' => 'Informe também a marca, ou só a placa.'])
        ->assertHasNoErrors(['form.plate', 'form.model']);
});

test('plate must be in the old or the Mercosul format', function (string $plate) {
    Livewire::actingAs(User::factory()->create())
        ->test(CreateVehicle::class)
        ->set('form.plate', $plate)
        ->call('save')
        ->assertHasErrors(['form.plate' => 'Informe uma placa válida, como ABC-1234 ou ABC1D23.']);
})->with([
    'too short' => 'ABC123',
    'letters where digits go' => 'ABCD234',
    'symbols' => 'AB#1234',
]);
