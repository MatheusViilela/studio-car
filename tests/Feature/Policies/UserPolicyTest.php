<?php

use App\Enums\UserRole;
use App\Models\User;

test('users can delete their own account unless they own the company', function (UserRole $role, bool $allowed) {
    $user = User::factory()->create()->syncRoles($role);

    expect($user->can('delete', $user))->toBe($allowed);
})->with([
    'owner' => [UserRole::Owner, false],
    'admin' => [UserRole::Admin, true],
    'member' => [UserRole::Member, true],
]);

test('users cannot delete another user account', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->recycle($admin->company)->create();

    expect($admin->can('delete', $member))->toBeFalse();
});
