<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

test('only owners and admins can update their company', function (UserRole $role, bool $allowed) {
    $user = User::factory()->create()->syncRoles($role);

    expect($user->can('update', $user->company))->toBe($allowed);
})->with([
    'owner' => [UserRole::Owner, true],
    'admin' => [UserRole::Admin, true],
    'member' => [UserRole::Member, false],
]);

test('owners cannot update another company', function () {
    $owner = User::factory()->owner()->create();

    expect($owner->can('update', Company::factory()->create()))->toBeFalse();
});
