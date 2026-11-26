<?php

use App\Models\User;
use App\Models\Vehicle;

test('users can view and update vehicles of their own company', function (string $ability) {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();

    expect($user->can($ability, $vehicle))->toBeTrue();
})->with(['view', 'update']);

test('users cannot view or update vehicles of another company', function (string $ability) {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create();

    expect($user->can($ability, $vehicle))->toBeFalse();
})->with(['view', 'update']);
