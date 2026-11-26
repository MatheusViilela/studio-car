<?php

use App\Jobs\PrepareVehiclePhoto;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\VehiclePhotoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('media.disk'));
    Queue::fake();
});

test('uploads are stored untouched under the company prefix and queued for preparation', function () {
    $vehicle = Vehicle::factory()->create();

    $photos = app(VehiclePhotoService::class)->store($vehicle, [
        UploadedFile::fake()->image('front.jpg'),
        UploadedFile::fake()->image('side.jpg'),
    ]);

    expect($photos)->toHaveCount(2)
        ->and($photos[0]->source_path)->toStartWith("companies/{$vehicle->company_id}/vehicles/{$vehicle->id}/source/")
        ->and($photos[0]->company_id)->toBe($vehicle->company_id)
        ->and(collect($photos)->pluck('position')->all())->toBe([0, 1]);

    Storage::disk(config('media.disk'))->assertExists($photos[0]->source_path);
    Queue::assertPushed(PrepareVehiclePhoto::class, 2);
});

test('new uploads are added after the existing photos', function () {
    $vehicle = Vehicle::factory()->create();
    VehiclePhoto::factory()->for($vehicle)->create(['position' => 4]);

    [$photo] = app(VehiclePhotoService::class)->store($vehicle, [UploadedFile::fake()->image('rear.jpg')]);

    expect($photo->position)->toBe(5);
});

test('uploads beyond the photo limit are rejected', function () {
    config(['media.max_photos_per_vehicle' => 1]);
    $vehicle = Vehicle::factory()->create();

    expect(fn () => app(VehiclePhotoService::class)->store($vehicle, [
        UploadedFile::fake()->image('a.jpg'),
        UploadedFile::fake()->image('b.jpg'),
    ]))->toThrow(InvalidArgumentException::class);

    expect(VehiclePhoto::count())->toBe(0);
});

test('moving a photo renumbers the gallery', function () {
    $vehicle = Vehicle::factory()->create();
    [$first, $second, $third] = VehiclePhoto::factory()->for($vehicle)->count(3)
        ->sequence(['position' => 0], ['position' => 1], ['position' => 2])
        ->create();

    app(VehiclePhotoService::class)->move($third, 0);

    expect($vehicle->photos()->pluck('id')->all())->toBe([$third->id, $first->id, $second->id]);
});

test('preparation writes an upright JPEG original and a thumbnail, keeping the source', function () {
    $vehicle = Vehicle::factory()->create();
    [$photo] = app(VehiclePhotoService::class)->store($vehicle, [UploadedFile::fake()->image('front.png', 1600, 1200)]);

    app(VehiclePhotoService::class)->prepare($photo);

    $disk = Storage::disk(config('media.disk'));
    $photo->refresh();

    expect($photo->isPrepared())->toBeTrue()
        ->and($photo->width)->toBe(1600)
        ->and($photo->height)->toBe(1200)
        ->and($photo->original_path)->toEndWith('.jpg')
        ->and(getimagesizefromstring($disk->get($photo->thumbnail_path))[0])->toBe(800);

    $disk->assertExists([$photo->source_path, $photo->original_path]);
});
