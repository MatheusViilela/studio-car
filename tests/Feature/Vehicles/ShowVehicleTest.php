<?php

use App\Models\User;
use App\Models\Vehicle;

test('vehicle details are displayed', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'price_cents' => 12990000,
    ]);

    $this->actingAs($user)
        ->get(route('vehicles.show', $vehicle))
        ->assertOk()
        ->assertSee('Toyota Corolla')
        ->assertSee("R\$\u{00A0}129.900,00");
});

test('vehicle of another company is not found', function () {
    $vehicle = Vehicle::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('vehicles.show', $vehicle))
        ->assertNotFound();
});
