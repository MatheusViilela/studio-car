<?php

use App\Models\TrialInvitation;
use App\Models\User;

function registrationData(array $overrides = []): array
{
    return [
        'company_name' => 'Auto Cruzeiro',
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        ...$overrides,
    ];
}

test('a valid invitation link opens the test sign up form', function () {
    TrialInvitation::factory()->withToken('valid-token')->create();

    $this->get(route('invitations.show', 'valid-token'))
        ->assertOk()
        ->assertSee('Teste o EstudioCar')
        ->assertSee('name="invitation" value="valid-token"', false);
});

test('expired, used, revoked and unknown invitation links do not open the form', function (string $state) {
    TrialInvitation::factory()->withToken('the-token')->{$state}()->create();

    $this->get(route('invitations.show', 'the-token'))
        ->assertOk()
        ->assertSee('Este convite não está mais disponível')
        ->assertDontSee('name="invitation"', false);
})->with(['expired', 'used', 'revoked']);

test('an unknown invitation link does not open the form', function () {
    $this->get(route('invitations.show', 'unknown'))->assertSee('Este convite não está mais disponível');
});

test('signing up from an invitation gives the company the test photos and uses the invitation', function () {
    $invitation = TrialInvitation::factory()->withToken('valid-token')->create();

    $this->post(route('register.store'), registrationData(['invitation' => 'valid-token']))
        ->assertSessionHasNoErrors();

    $company = User::firstWhere('email', 'test@example.com')->company;

    expect($company->trial_photos)->toBe(3)
        ->and($invitation->refresh()->used_at)->not->toBeNull()
        ->and($invitation->company_id)->toBe($company->id);
});

test('an invitation cannot be used twice', function () {
    TrialInvitation::factory()->withToken('valid-token')->used()->create();

    $this->post(route('register.store'), registrationData(['invitation' => 'valid-token']))
        ->assertSessionHasErrors(['invitation' => 'Este convite expirou ou já foi usado. Peça um novo link.']);

    $this->assertGuest();
    $this->assertDatabaseCount('companies', 0);
});

test('signing up without an invitation gives no test photos', function () {
    $this->post(route('register.store'), registrationData())->assertSessionHasNoErrors();

    expect(User::firstWhere('email', 'test@example.com')->company->trial_photos)->toBe(0);
});
