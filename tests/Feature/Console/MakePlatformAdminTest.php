<?php

use App\Models\User;

test('a user becomes a platform admin by e-mail, and can lose it', function () {
    $user = User::factory()->create(['email' => 'dono@estudiocar.test']);

    $this->artisan('app:make-platform-admin', ['email' => 'dono@estudiocar.test'])->assertSuccessful();
    expect($user->refresh()->isPlatformAdmin())->toBeTrue();

    $this->artisan('app:make-platform-admin', ['email' => 'dono@estudiocar.test', '--revoke' => true])->assertSuccessful();
    expect($user->refresh()->isPlatformAdmin())->toBeFalse();
});

test('an unknown e-mail fails', function () {
    $this->artisan('app:make-platform-admin', ['email' => 'nobody@example.com'])->assertFailed();
});
