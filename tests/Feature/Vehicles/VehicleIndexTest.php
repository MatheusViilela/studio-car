<?php

use App\Livewire\Vehicles\VehicleIndex;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $this->get(route('vehicles.index'))->assertRedirect(route('login'));
});

test('lists only the vehicles of the user company', function () {
    $user = User::factory()->create();
    Vehicle::factory()->recycle($user->company)->create(['brand' => 'Toyota', 'model' => 'Corolla']);
    Vehicle::factory()->create(['brand' => 'Honda', 'model' => 'Civic']);

    $this->actingAs($user)
        ->get(route('vehicles.index'))
        ->assertOk()
        ->assertSee('Toyota Corolla')
        ->assertDontSee('Honda Civic');
});

test('shows an empty state when the company has no vehicles', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('vehicles.index'))
        ->assertOk()
        ->assertSee('Nenhum veículo ainda');
});

test('search finds a vehicle by plate typed with a dash', function () {
    $user = User::factory()->create();
    Vehicle::factory()->recycle($user->company)->create(['plate' => 'ABC1234', 'brand' => 'Fiat', 'model' => 'Argo']);
    Vehicle::factory()->recycle($user->company)->create(['plate' => 'XYZ9876', 'brand' => 'Chevrolet', 'model' => 'Onix']);

    Livewire::actingAs($user)
        ->test(VehicleIndex::class)
        ->set('search', 'abc-1234')
        ->assertSee('Fiat Argo')
        ->assertDontSee('Chevrolet Onix');
});
