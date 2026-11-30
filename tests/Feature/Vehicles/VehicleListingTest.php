<?php

use App\Livewire\Vehicles\VehicleListing;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Listing\Contracts\ListingWriter;
use Livewire\Livewire;

test('the sales description is generated from the vehicle page and kept', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create(['brand' => 'Toyota', 'model' => 'Corolla']);

    Livewire::actingAs($user)
        ->test(VehicleListing::class, ['vehicle' => $vehicle])
        ->assertSee('Nenhuma descrição ainda')
        ->call('generate')
        ->assertSee('Marca: Toyota');

    expect($vehicle->refresh()->listing_description)->toContain('Modelo: Corolla');
});

test('a saved description is shown when the page opens', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create(['listing_description' => 'Corolla impecável.']);

    Livewire::actingAs($user)
        ->test(VehicleListing::class, ['vehicle' => $vehicle])
        ->assertSee('Corolla impecável.')
        ->assertSee('Gerar novamente');
});

test('a failure keeps the previous description and tells the dealer', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create(['listing_description' => 'Texto anterior.']);
    $this->mock(ListingWriter::class)->shouldReceive('write')->andThrow(new RuntimeException('down'));

    Livewire::actingAs($user)
        ->test(VehicleListing::class, ['vehicle' => $vehicle])
        ->call('generate')
        ->assertSet('description', 'Texto anterior.');

    expect($vehicle->refresh()->listing_description)->toBe('Texto anterior.');
});

test('the description of another company vehicle cannot be generated', function () {
    $user = User::factory()->create();
    $otherVehicle = Vehicle::factory()->create();

    Livewire::actingAs($user)
        ->test(VehicleListing::class, ['vehicle' => $otherVehicle])
        ->assertForbidden();

    expect($otherVehicle->refresh()->listing_description)->toBeNull();
});
