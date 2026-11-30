<?php

use App\Enums\PhotoStatus;
use App\Enums\VehicleStatus;
use App\Livewire\Onboarding\GuidedTour;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\OnboardingService;
use Livewire\Livewire;

test('the tour follows what the user has done', function () {
    $user = User::factory()->notOnboarded()->create();
    $onboarding = app(OnboardingService::class);

    expect($onboarding->step($user, 'dashboard', null))->toBe('welcome')
        ->and($onboarding->step($user, 'vehicles.create', null))->toBe('vehicle-form');

    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    expect($onboarding->step($user, 'dashboard', null))->toBe('continue')
        ->and($onboarding->step($user, 'vehicles.show', $vehicle))->toBe('upload');

    $photo = VehiclePhoto::factory()->prepared()->for($vehicle)->create();
    expect($onboarding->step($user, 'vehicles.show', $vehicle))->toBe('process');

    $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();
    expect($onboarding->step($user, 'vehicles.show', $vehicle))->toBe('processing');

    $photo->forceFill(['status' => PhotoStatus::Done])->save();
    expect($onboarding->step($user, 'vehicles.show', $vehicle))->toBe('result');
});

test('the vehicle of another company does not count for the tour', function () {
    $user = User::factory()->notOnboarded()->create();
    Vehicle::factory()->create();

    expect(app(OnboardingService::class)->step($user, 'dashboard', null))->toBe('welcome');
});

test('new users see the tour and existing users do not', function () {
    $this->actingAs(User::factory()->notOnboarded()->create())->get(route('dashboard'))
        ->assertSee('data-test="guided-tour"', false)
        ->assertSee('Bem-vindo ao EstudioCar');

    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertDontSee('data-test="guided-tour"', false);
});

test('finishing or skipping the tour hides it for good', function () {
    $user = User::factory()->notOnboarded()->create();

    Livewire::actingAs($user)->test(GuidedTour::class)
        ->call('finish')
        ->assertDontSee('data-test="guided-tour"', false);

    expect($user->refresh()->isOnboarded())->toBeTrue();
});
