<?php

use App\Models\Background;
use App\Models\User;

test('users can use platform scenes and their own company scenes', function () {
    $user = User::factory()->create();

    expect($user->can('view', Background::factory()->create()))->toBeTrue()
        ->and($user->can('view', Background::factory()->forCompany($user->company)->create()))->toBeTrue();
});

test('users cannot use scenes of another company', function () {
    $user = User::factory()->create();

    expect($user->can('view', Background::factory()->forCompany()->create()))->toBeFalse();
});
