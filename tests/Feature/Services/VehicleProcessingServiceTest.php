<?php

use App\Enums\PhotoKind;
use App\Enums\PhotoStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\PlanLimitReached;
use App\Jobs\ProcessVehiclePhoto;
use App\Models\Background;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use App\Services\ImageProcessing\Integration;
use App\Services\PlanLimitService;
use App\Services\VehicleProcessingService;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('media.disk'));
});

/**
 * A scene and a prepared photo whose files exist on the media disk.
 *
 * @return array{0: VehiclePhoto, 1: Background}
 */
function photoReadyForStudio(): array
{
    $disk = Storage::disk(config('media.disk'));
    $background = Background::factory()->create();
    $disk->put($background->image_path, solidImage(240, 180, 'gray'));

    $photo = VehiclePhoto::factory()->prepared()->create(['background_id' => $background->id]);
    $disk->put($photo->original_path, solidImage(400, 300, 'rgb(200,30,40)'));

    return [$photo, $background];
}

test('processing queues one job per prepared photo in a single batch', function () {
    Bus::fake();
    $vehicle = Vehicle::factory()->create();
    $prepared = VehiclePhoto::factory()->prepared()->count(2)->for($vehicle)->create();
    $stillPreparing = VehiclePhoto::factory()->for($vehicle)->create();
    $background = Background::factory()->create();

    $count = app(VehicleProcessingService::class)->start($vehicle, $background);

    expect($count)->toBe(2)
        ->and($vehicle->refresh()->status)->toBe(VehicleStatus::Processing)
        ->and($prepared->first()->refresh())
        ->status->toBe(PhotoStatus::Processing)
        ->background_id->toBe($background->id)
        ->and($stillPreparing->refresh()->status)->toBe(PhotoStatus::Pending);

    Bus::assertBatched(fn (PendingBatch $batch) => $batch->jobs->count() === 2
        && $batch->jobs->every(fn ($job) => $job instanceof ProcessVehiclePhoto));
});

test('processing is refused when the plan limit is reached', function () {
    Bus::fake();
    $vehicle = Vehicle::factory()->create();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();
    $this->mock(PlanLimitService::class)->shouldReceive('canProcess')->andReturnFalse();

    expect(fn () => app(VehicleProcessingService::class)->start($vehicle, Background::factory()->create()))
        ->toThrow(PlanLimitReached::class);

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Draft);
    Bus::assertNothingBatched();
});

test('a scene of another company cannot be used', function () {
    Bus::fake();
    $vehicle = Vehicle::factory()->create();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();

    expect(fn () => app(VehicleProcessingService::class)->start($vehicle, Background::factory()->forCompany()->create()))
        ->toThrow(InvalidArgumentException::class);

    Bus::assertNothingBatched();
});

test('a vehicle already in the studio is not queued twice', function () {
    Bus::fake();
    $vehicle = Vehicle::factory()->create();
    $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();
    VehiclePhoto::factory()->prepared()->for($vehicle)->create();

    expect(fn () => app(VehicleProcessingService::class)->start($vehicle, Background::factory()->create()))
        ->toThrow(InvalidArgumentException::class);

    Bus::assertNothingBatched();
});

test('a processed photo keeps its original and gets the studio image, mask and placement', function () {
    [$photo] = photoReadyForStudio();
    $originalPath = $photo->original_path;

    app(VehicleProcessingService::class)->processPhoto($photo);

    $photo->refresh();
    $disk = Storage::disk(config('media.disk'));
    $studio = new Imagick;
    $studio->readImageBlob((string) $disk->get((string) $photo->processed_path));

    expect($photo)
        ->status->toBe(PhotoStatus::Done)
        ->original_path->toBe($originalPath)
        ->provider->toBe('fake')
        ->cost_cents->toBe(0)
        ->processed_at->not->toBeNull()
        ->transform->toHaveKeys(['scale', 'x', 'y', 'width', 'height'])
        ->and($photo->processed_path)->toStartWith("companies/{$photo->company_id}/vehicles/{$photo->vehicle_id}/processed/")
        ->and([$studio->getImageWidth(), $studio->getImageHeight()])->toBe([240, 180]);

    $disk->assertExists([$originalPath, $photo->mask_path, $photo->processed_thumbnail_path]);
});

test('the company logo is stamped on the studio image', function () {
    [$photo] = photoReadyForStudio();
    $disk = Storage::disk(config('media.disk'));
    $logoPath = "companies/{$photo->company_id}/branding/logo.png";
    $disk->put($logoPath, solidImage(200, 100, 'rgb(0,90,200)', 'png'));
    $photo->company->forceFill(['logo_path' => $logoPath])->save();

    app(VehicleProcessingService::class)->processPhoto($photo);

    $studio = new Imagick;
    $studio->readImageBlob((string) $disk->get((string) $photo->refresh()->processed_path));
    $topRight = $studio->getImagePixelColor(240 - 15, 15)->getColor();

    expect($topRight['b'])->toBeGreaterThan(170)
        ->and($topRight['r'])->toBeLessThan(40);
});

test('processing a photo again reuses its mask instead of paying for a new one', function () {
    [$photo] = photoReadyForStudio();
    app(VehicleProcessingService::class)->processPhoto($photo);

    $this->mock(Segmenter::class)->shouldNotReceive('segment');

    app(VehicleProcessingService::class)->processPhoto($photo->refresh());

    expect($photo->refresh())
        ->status->toBe(PhotoStatus::Done)
        ->provider->toBe('fake')
        ->cost_cents->toBe(0);
});

test('the ai integration is recorded with its cost, also when the mask is reused', function () {
    [$photo] = photoReadyForStudio();
    $this->app->bind(SceneIntegrator::class, fn () => new class implements SceneIntegrator
    {
        public function integrate(string $image): Integration
        {
            return new Integration($image, 'openai', 6);
        }
    });

    app(VehicleProcessingService::class)->processPhoto($photo);

    expect($photo->refresh())
        ->provider->toBe('fake+openai')
        ->cost_cents->toBe(6);

    app(VehicleProcessingService::class)->processPhoto($photo);

    expect($photo->refresh())
        ->provider->toBe('fake+openai')
        ->cost_cents->toBe(6);
});

test('an interior shot keeps the cabin in place and shows the studio through the glass, without the ai', function () {
    [$photo] = photoReadyForStudio();
    $photo->forceFill(['kind' => PhotoKind::Interior])->save();
    $this->mock(SceneIntegrator::class)->shouldNotReceive('integrate');

    app(VehicleProcessingService::class)->processPhoto($photo);

    $photo->refresh();
    $studio = new Imagick;
    $studio->readImageBlob((string) Storage::disk(config('media.disk'))->get((string) $photo->processed_path));
    $cabin = $studio->getImagePixelColor(200, 170)->getColor();
    $glass = $studio->getImagePixelColor(10, 10)->getColor();

    expect($photo)
        ->status->toBe(PhotoStatus::Done)
        ->mask_path->not->toBeNull()
        ->provider->toBe('fake')
        ->transform->toEqual(['scale' => 1, 'x' => 0, 'y' => 0, 'width' => 400, 'height' => 300])
        ->and([$studio->getImageWidth(), $studio->getImageHeight()])->toBe([400, 300])
        ->and($cabin['r'])->toBeGreaterThan(150)
        ->and($cabin['g'])->toBeLessThan(80)
        ->and(abs($glass['r'] - $glass['g']))->toBeLessThan(10);
});

test('the generative pipeline hands the photo and the scene to the ai, without segmentation', function () {
    config(['media.studio_pipeline' => 'generative']);
    [$photo] = photoReadyForStudio();
    $this->mock(Segmenter::class)->shouldNotReceive('segment');
    $this->app->bind(StudioComposer::class, fn () => new class implements StudioComposer
    {
        public function compose(string $photo, string $scene, PhotoKind $kind): Integration
        {
            return new Integration(solidImage(300, 225, 'blue', 'png'), 'openai', 7);
        }
    });

    app(VehicleProcessingService::class)->processPhoto($photo);

    $photo->refresh();
    $studio = new Imagick;
    $studio->readImageBlob((string) Storage::disk(config('media.disk'))->get((string) $photo->processed_path));

    expect($photo)
        ->status->toBe(PhotoStatus::Done)
        ->provider->toBe('openai')
        ->cost_cents->toBe(7)
        ->transform->toBeNull()
        ->mask_path->toBeNull()
        ->and([$studio->getImageWidth(), $studio->getImageHeight()])->toBe([300, 225]);
});

test('finishing the batch marks the vehicle as ready', function () {
    $vehicle = Vehicle::factory()->create();
    $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();

    app(VehicleProcessingService::class)->finish($vehicle->id);

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Ready);
});
