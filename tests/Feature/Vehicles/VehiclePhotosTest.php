<?php

use App\Enums\PhotoKind;
use App\Enums\VehicleStatus;
use App\Livewire\Vehicles\VehiclePhotos;
use App\Models\Background;
use App\Models\Company;
use App\Models\PhotoProcessing;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('media.disk'));
    Queue::fake();
});

test('selected photos are uploaded to the vehicle', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('uploads', [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('side.jpg')])
        ->assertHasNoErrors()
        ->assertSet('uploads', [])
        ->assertDispatched('photos-stored', count: 2);

    expect($vehicle->photos()->count())->toBe(2);
});

test('files that are not photos are rejected', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('uploads', [UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf')])
        ->assertHasErrors(['uploads.0' => 'Envie fotos em JPG, PNG, WEBP ou HEIC.']);

    expect($vehicle->photos()->count())->toBe(0);
});

test('photos larger than the size limit are rejected', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('uploads', [UploadedFile::fake()->image('huge.jpg')->size(10241)])
        ->assertHasErrors(['uploads.0' => 'Cada foto pode ter até 10 MB.']);
});

test('uploads beyond the photo limit are rejected', function () {
    config(['media.max_photos_per_vehicle' => 1]);
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->for($vehicle)->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('uploads', [UploadedFile::fake()->image('extra.jpg')])
        ->assertHasErrors(['uploads' => 'Este veículo já tem o máximo de 1 fotos.']);

    expect($vehicle->photos()->count())->toBe(1);
});

test('photos can be reordered by dragging', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    [$first, $second] = VehiclePhoto::factory()->for($vehicle)->count(2)
        ->sequence(['position' => 0], ['position' => 1])
        ->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('movePhoto', $second->id, 0);

    expect($vehicle->photos()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

test('a photo of another vehicle cannot be moved', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $otherPhoto = VehiclePhoto::factory()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('movePhoto', $otherPhoto->id, 0)
        ->assertNotFound();
});

test('prepared photos are shown and unprepared ones keep polling', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->for($vehicle)->prepared()->create();
    VehiclePhoto::factory()->for($vehicle)->create(['position' => 1]);

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->assertSee('wire:poll.3s', escape: false)
        ->assertSee('Capa');
});

test('photos go to the studio with the chosen scene', function () {
    Bus::fake();
    $user = User::factory()->for(Company::factory()->onTrial())->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();
    Background::factory()->create(['position' => 0]);
    $dark = Background::factory()->create(['position' => 1]);

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('backgroundId', $dark->id)
        ->call('process')
        ->assertHasNoErrors();

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Processing)
        ->and($vehicle->photos()->first()->background_id)->toBe($dark->id);
    Bus::assertBatchCount(1);
});

test('the store default scene comes preselected for processing', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    Background::factory()->create(['position' => 0]);
    $chosen = Background::factory()->create(['position' => 1]);
    $user->company->update(['default_background_id' => $chosen->id]);

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->assertSet('backgroundId', $chosen->id);
});

test('a scene of another company cannot be used for processing', function () {
    Bus::fake();
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();
    $foreign = Background::factory()->forCompany()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('backgroundId', $foreign->id)
        ->call('process')
        ->assertHasErrors('backgroundId');

    Bus::assertNothingBatched();
});

test('the page is told when the studio photos are ready', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();

    $component = Livewire::actingAs($user)->test(VehiclePhotos::class, ['vehicle' => $vehicle]);

    $vehicle->forceFill(['status' => VehicleStatus::Ready])->save();

    $component->call('checkProgress')->assertDispatched('vehicle-status-changed');
});

test('a processed photo opens in the before and after viewer', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $photo = VehiclePhoto::factory()->for($vehicle)->processed()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('showPhoto', $photo->id)
        ->assertSet('viewingPhotoId', $photo->id)
        ->assertSee('role="slider"', escape: false)
        ->assertSee('left: 25%; top: 22.2222%; width: 33.3333%', escape: false);
});

test('a photo of another company cannot be opened in the viewer', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $otherPhoto = VehiclePhoto::factory()->processed()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('showPhoto', $otherPhoto->id)
        ->assertNotFound();
});

test('a photo can be marked as an interior shot', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $photo = VehiclePhoto::factory()->for($vehicle)->prepared()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('changePhotoKind', $photo->id, 'interior')
        ->assertSee('Interior');

    expect($photo->refresh()->kind)->toBe(PhotoKind::Interior);
});

test('photos cannot be marked while the vehicle is in the studio', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();
    $photo = VehiclePhoto::factory()->for($vehicle)->prepared()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('changePhotoKind', $photo->id, 'interior');

    expect($photo->refresh()->kind)->toBe(PhotoKind::Exterior);
});

test('a photo of another vehicle cannot be marked', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $otherPhoto = VehiclePhoto::factory()->prepared()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('changePhotoKind', $otherPhoto->id, 'interior')
        ->assertNotFound();

    expect($otherPhoto->refresh()->kind)->toBe(PhotoKind::Exterior);
});

test('a test company cannot upload more photos than its test allows', function () {
    $user = User::factory()->for(Company::factory()->onTrial(3))->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->count(2)->for($vehicle)->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->set('uploads', [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('side.jpg')])
        ->assertHasErrors(['uploads' => 'No teste você ainda pode enviar 1 foto.']);

    expect($vehicle->photos()->count())->toBe(2);
});

test('the plans open when the photos cannot go to the studio', function () {
    Bus::fake();
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();
    Background::factory()->create();

    Livewire::actingAs($user)
        ->test(VehiclePhotos::class, ['vehicle' => $vehicle])
        ->call('process')
        ->assertDispatched('open-plans');

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Draft);
    Bus::assertNothingBatched();
});

test('the plans are offered when the last test photo is ready', function () {
    $user = User::factory()->for(Company::factory()->onTrial(1))->create();
    $vehicle = Vehicle::factory()->recycle($user->company)->create();
    $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();
    PhotoProcessing::factory()->for($user->company)->create();

    $component = Livewire::actingAs($user)->test(VehiclePhotos::class, ['vehicle' => $vehicle]);

    $vehicle->forceFill(['status' => VehicleStatus::Ready])->save();

    $component->call('checkProgress')->assertDispatched('trial-finished');
});
