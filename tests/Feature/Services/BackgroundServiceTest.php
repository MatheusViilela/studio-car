<?php

use App\Models\Background;
use App\Models\Company;
use App\Services\BackgroundService;
use Database\Seeders\BackgroundSeeder;
use Illuminate\Support\Facades\Storage;

test('the default scene is the one the company chose', function () {
    $company = Company::factory()->create();
    Background::factory()->create(['position' => 0]);
    $chosen = Background::factory()->create(['position' => 1]);
    $company->update(['default_background_id' => $chosen->id]);

    expect(app(BackgroundService::class)->defaultFor($company)->id)->toBe($chosen->id);
});

test('without a choice the default scene is the first available', function () {
    $company = Company::factory()->create();
    Background::factory()->forCompany()->create(['position' => 0]);
    Background::factory()->create(['position' => 2]);
    $first = Background::factory()->create(['position' => 1]);

    expect(app(BackgroundService::class)->defaultFor($company)->id)->toBe($first->id);
});

test('seeding the platform scenes again redraws them instead of duplicating', function () {
    Storage::fake(config('media.disk'));
    config(['media.studio_width' => 160, 'media.studio_height' => 120]);

    $this->seed(BackgroundSeeder::class);
    $this->seed(BackgroundSeeder::class);

    $scenes = Background::withoutGlobalScopes()->get();

    expect($scenes)->toHaveCount(3)
        ->and($scenes->pluck('company_id')->unique()->all())->toBe([null]);

    foreach ($scenes as $scene) {
        Storage::disk(config('media.disk'))->assertExists([$scene->image_path, $scene->thumbnail_path]);
    }
});
