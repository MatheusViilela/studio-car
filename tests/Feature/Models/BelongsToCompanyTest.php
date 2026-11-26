<?php

use App\Models\User;
use App\Models\Vehicle;

test('records created while logged in belong to the user company', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $vehicle = Vehicle::create(['plate' => 'ABC1234']);

    expect($vehicle->company_id)->toBe($user->company_id);
});

test('queries only return records of the logged-in user company', function () {
    $user = User::factory()->create();
    $own = Vehicle::factory()->recycle($user->company)->create();
    Vehicle::factory()->create();

    $this->actingAs($user);

    expect(Vehicle::pluck('id')->all())->toBe([$own->id]);
});
