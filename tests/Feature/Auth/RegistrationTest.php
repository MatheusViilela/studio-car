<?php

use App\Enums\UserRole;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('registration creates the company with the user as its owner', function () {
    $response = $this->post(route('register.store'), [
        'company_name' => 'Auto Cruzeiro',
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::firstWhere('email', 'test@example.com');

    $this->assertAuthenticatedAs($user);
    expect($user->getRoleNames()->all())->toBe([UserRole::Owner->value])
        ->and($user->company->name)->toBe('Auto Cruzeiro');
});

test('registration requires the dealership name', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors([
        'company_name' => 'O campo nome da concessionária é obrigatório.',
    ]);

    $this->assertGuest();
    $this->assertDatabaseCount('companies', 0);
});
