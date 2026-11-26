<?php

use App\Livewire\Vehicles\EditVehicle;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('edit form is filled with the vehicle data', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create([
        'plate' => 'ABC1234',
        'mileage' => 45000,
        'price_cents' => 8590050,
    ]);

    Livewire::actingAs($user)
        ->test(EditVehicle::class, ['vehicle' => $vehicle])
        ->assertSet('form.plate', 'ABC-1234')
        ->assertSet('form.mileage', '45.000')
        ->assertSet('form.price', '85.900,50');
});

test('vehicle can be updated', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create(['color' => 'Prata']);

    Livewire::actingAs($user)
        ->test(EditVehicle::class, ['vehicle' => $vehicle])
        ->set('form.color', 'Preto')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('vehicles.show', $vehicle));

    expect($vehicle->refresh()->color)->toBe('Preto');
});

test('vehicle of another company cannot be edited', function () {
    $vehicle = Vehicle::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('vehicles.edit', $vehicle))
        ->assertNotFound();
});
