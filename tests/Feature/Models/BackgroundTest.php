<?php

use App\Models\Background;
use App\Models\User;

test('users see the platform scenes and their own company scenes only', function () {
    $user = User::factory()->create();
    $global = Background::factory()->create();
    $own = Background::factory()->forCompany($user->company)->create();
    Background::factory()->forCompany()->create();

    $this->actingAs($user);

    expect(Background::pluck('id')->sort()->values()->all())->toBe([$global->id, $own->id]);
});
