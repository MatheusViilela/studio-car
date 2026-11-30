<?php

use App\Models\VehiclePhoto;
use Illuminate\Support\Facades\Storage;

test('the before image is placed where the original went on the studio image', function () {
    $photo = VehiclePhoto::factory()->processed()->create();

    expect($photo->beforePlacement())->toBe([
        'left' => 25.0,
        'top' => 22.2222,
        'width' => 33.3333,
    ]);
});

test('a photo that never went to the studio has no before placement', function () {
    expect(VehiclePhoto::factory()->prepared()->create()->beforePlacement())->toBeNull();
});

test('the best thumbnail is the studio one once the photo is processed', function () {
    Storage::fake(config('media.disk'));
    $prepared = VehiclePhoto::factory()->prepared()->create();
    $processed = VehiclePhoto::factory()->processed()->create();

    expect($prepared->bestThumbnailUrl())->toContain($prepared->thumbnail_path)
        ->and($processed->bestThumbnailUrl())->toContain($processed->processed_thumbnail_path);
});
