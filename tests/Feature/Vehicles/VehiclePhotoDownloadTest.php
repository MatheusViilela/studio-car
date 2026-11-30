<?php

use App\Livewire\Vehicles\VehiclePhotos;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('media.disk'));
});

/**
 * A processed photo whose studio image exists on the media disk.
 */
function storedProcessedPhoto(Vehicle $vehicle, int $position, string $contents): VehiclePhoto
{
    $photo = VehiclePhoto::factory()->processed()->for($vehicle)->create(['position' => $position]);
    Storage::disk(config('media.disk'))->put($photo->processed_path, $contents);

    return $photo;
}

test('a studio photo is downloaded with a name based on the vehicle', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create(['brand' => 'Volkswagen', 'model' => 'Polo', 'version' => null, 'manufacture_year' => 2024, 'model_year' => 2024]);
    storedProcessedPhoto($vehicle, 0, 'first');
    $second = storedProcessedPhoto($vehicle, 1, 'second');

    $response = $this->actingAs($user)->get(route('vehicles.photos.download-one', [$vehicle, $second]));

    $response->assertOk()->assertDownload('volkswagen-polo-2024-02.jpg');
    expect($response->streamedContent())->toBe('second');
});

test('every studio photo is downloaded in a zip, in the gallery order', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create(['brand' => 'Volkswagen', 'model' => 'Polo', 'version' => null, 'manufacture_year' => 2024, 'model_year' => 2024]);
    storedProcessedPhoto($vehicle, 1, 'second');
    storedProcessedPhoto($vehicle, 0, 'first');
    VehiclePhoto::factory()->prepared()->for($vehicle)->create(['position' => 2]);

    $response = $this->actingAs($user)->get(route('vehicles.photos.download', $vehicle));

    $response->assertOk()->assertDownload('volkswagen-polo-2024.zip');

    $zip = new ZipArchive;
    $zip->open($response->getFile()->getPathname());
    expect($zip->numFiles)->toBe(2)
        ->and($zip->getFromName('volkswagen-polo-2024-01.jpg'))->toBe('first')
        ->and($zip->getFromName('volkswagen-polo-2024-02.jpg'))->toBe('second');
    $zip->close();
});

test('there is nothing to download before the photos are processed', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $photo = VehiclePhoto::factory()->prepared()->for($vehicle)->create();

    $this->actingAs($user)->get(route('vehicles.photos.download', $vehicle))->assertNotFound();
    $this->actingAs($user)->get(route('vehicles.photos.download-one', [$vehicle, $photo]))->assertNotFound();
});

test('a company cannot download the photos of another company', function () {
    $user = User::factory()->create();
    $otherVehicle = Vehicle::factory()->create();
    $otherPhoto = storedProcessedPhoto($otherVehicle, 0, 'secret');

    $this->actingAs($user)->get(route('vehicles.photos.download', $otherVehicle))->assertNotFound();
    $this->actingAs($user)->get(route('vehicles.photos.download-one', [$otherVehicle, $otherPhoto]))->assertNotFound();
});

test('a photo cannot be downloaded through another vehicle', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $otherVehicle = Vehicle::factory()->recycle($user->company)->create();
    $photo = storedProcessedPhoto($otherVehicle, 0, 'photo');

    $this->actingAs($user)->get(route('vehicles.photos.download-one', [$vehicle, $photo]))->assertNotFound();
});

test('guests are sent to the login page', function () {
    $vehicle = Vehicle::factory()->create();

    $this->get(route('vehicles.photos.download', $vehicle))->assertRedirect(route('login'));
});

test('the download button shows only when there are studio photos', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->assertDontSeeHtml('data-test="download-photos-button"');

    VehiclePhoto::factory()->processed()->for($vehicle)->create(['position' => 1]);

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->assertSeeHtml('data-test="download-photos-button"')
        ->assertSee(route('vehicles.photos.download', $vehicle));
});
