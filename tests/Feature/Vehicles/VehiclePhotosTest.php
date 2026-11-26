<?php

use App\Livewire\Vehicles\VehiclePhotos;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Http\UploadedFile;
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
