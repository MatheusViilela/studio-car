<?php

use App\Models\Company;
use App\Models\PhotoProcessing;
use App\Models\User;
use App\Models\VehiclePhoto;
use App\Services\PlanLimitService;
use Laravel\Cashier\Subscription;

function limits(): PlanLimitService
{
    return app(PlanLimitService::class);
}

test('an invited company may process its test photos in total, without a deadline', function () {
    $company = Company::factory()->onTrial(3)->create();
    PhotoProcessing::factory()->for($company)->count(2)->create(['created_at' => now()->subMonths(3)]);

    expect(limits()->isOnTrial($company))->toBeTrue()
        ->and(limits()->remaining($company))->toBe(1)
        ->and(limits()->canProcess($company, 1))->toBeTrue()
        ->and(limits()->canProcess($company, 2))->toBeFalse()
        ->and(limits()->hasFinishedTrial($company))->toBeFalse();

    PhotoProcessing::factory()->for($company)->create();

    expect(limits()->hasFinishedTrial($company))->toBeTrue()
        ->and(limits()->refusalMessage($company, 1))->toBe('Seu teste terminou. Assine um plano para continuar criando fotos de estúdio.');
});

test('a company that signed up on its own must subscribe before processing', function () {
    $company = Company::factory()->create();

    expect(limits()->isOnTrial($company))->toBeFalse()
        ->and(limits()->remaining($company))->toBe(0)
        ->and(limits()->canProcess($company, 1))->toBeFalse()
        ->and(limits()->refusalMessage($company, 1))->toBe('Assine um plano para levar as fotos ao estúdio.');
});

test('a subscribed company may process the photos of its plan in the current month', function () {
    $company = Company::factory()->subscribed('essencial')->create();
    PhotoProcessing::factory()->for($company)->count(5)->create(['created_at' => now()->subMonth()]);
    PhotoProcessing::factory()->for($company)->count(10)->create();

    expect(limits()->plan($company)['name'])->toBe('Essencial')
        ->and(limits()->used($company))->toBe(10)
        ->and(limits()->remaining($company))->toBe(140)
        ->and(limits()->canProcess($company, 140))->toBeTrue()
        ->and(limits()->canProcess($company, 141))->toBeFalse();
});

test('the photos of another company are not counted', function () {
    $company = Company::factory()->onTrial(3)->create();
    PhotoProcessing::factory()->count(3)->create();

    expect(limits()->remaining($company))->toBe(3);
});

test('the company of a platform admin has no limit', function () {
    $user = User::factory()->platformAdmin()->create();

    expect(limits()->remaining($user->company))->toBeNull()
        ->and(limits()->canProcess($user->company, 1000))->toBeTrue()
        ->and(limits()->isOnTrial($user->company->fill(['trial_photos' => 3])))->toBeFalse();
});

test('a test company cannot upload more photos than it can process', function () {
    $company = Company::factory()->onTrial(3)->create();
    VehiclePhoto::factory()->count(2)->create(['company_id' => $company->id]);

    expect(limits()->trialUploadsLeft($company))->toBe(1)
        ->and(limits()->trialUploadsLeft(Company::factory()->create()))->toBeNull();
});

test('every photo sent to the studio is recorded for its company', function () {
    $company = Company::factory()->onTrial()->create();
    $photos = VehiclePhoto::factory()->count(2)->create(['company_id' => $company->id]);

    limits()->record($company, $photos);

    expect(PhotoProcessing::withoutGlobalScopes()->where('company_id', $company->id)->pluck('vehicle_photo_id')->all())
        ->toEqualCanonicalizing($photos->modelKeys());
});

test('a test company may subscribe before using every test photo, and the plan starts from zero', function () {
    $company = Company::factory()->onTrial(3)->create();
    PhotoProcessing::factory()->for($company)->create(['created_at' => now()->subHour()]);

    Subscription::factory()->for($company, 'owner')->withPrice(config('plans.plans.essencial.price_id') ?? 'price_essencial')->create();
    config(['plans.plans.essencial.price_id' => $company->subscription('default')->stripe_price]);
    $company->refresh();

    expect(limits()->isOnTrial($company))->toBeFalse()
        ->and(limits()->used($company))->toBe(0)
        ->and(limits()->remaining($company))->toBe(150);
});
