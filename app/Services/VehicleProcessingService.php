<?php

namespace App\Services;

use App\Enums\PhotoStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\PlanLimitReached;
use App\Exceptions\VehicleNotFoundInPhoto;
use App\Jobs\ProcessVehiclePhoto;
use App\Models\Background;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\ImageProcessing\ImagePipeline;
use App\Services\ImageProcessing\PipelineResult;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class VehicleProcessingService
{
    public function __construct(
        private PlanLimitService $planLimitService,
        private ImagePipeline $pipeline,
    ) {}

    /**
     * Photos that can go to the studio: those whose upright original exists.
     *
     * @return Collection<int, VehiclePhoto>
     */
    public function processablePhotos(Vehicle $vehicle): Collection
    {
        return $vehicle->photos()->whereNotNull('original_path')->get();
    }

    /**
     * Queue one job per photo, grouped in a batch that marks the vehicle as
     * ready once every photo has finished, successfully or not.
     *
     * @throws PlanLimitReached
     */
    public function start(Vehicle $vehicle, Background $background): int
    {
        if ($vehicle->status === VehicleStatus::Processing) {
            throw new InvalidArgumentException('The vehicle is already being processed.');
        }

        if (! $background->isAvailableTo($vehicle->company)) {
            throw new InvalidArgumentException('The scene is not available to this company.');
        }

        $photos = $this->processablePhotos($vehicle);

        if ($photos->isEmpty()) {
            throw new InvalidArgumentException('The vehicle has no photo ready to process.');
        }

        if (! $this->planLimitService->canProcess($vehicle->company, $photos->count())) {
            throw new PlanLimitReached($this->planLimitService->refusalMessage($vehicle->company, $photos->count()));
        }

        DB::transaction(function () use ($vehicle, $background, $photos): void {
            $this->planLimitService->record($vehicle->company, $photos);

            VehiclePhoto::withoutGlobalScopes()->whereKey($photos->modelKeys())->update([
                'status' => PhotoStatus::Processing,
                'background_id' => $background->id,
                'error_message' => null,
            ]);

            $vehicle->forceFill(['status' => VehicleStatus::Processing])->save();
        });

        $vehicleId = $vehicle->id;

        Bus::batch($photos->map(fn (VehiclePhoto $photo) => new ProcessVehiclePhoto($photo))->all())
            ->name("vehicle-{$vehicleId}")
            ->allowFailures()
            ->finally(function (Batch $batch) use ($vehicleId): void {
                app(VehicleProcessingService::class)->finish($vehicleId);
            })
            ->dispatch();

        return $photos->count();
    }

    /**
     * Run the pipeline for one photo and store the studio result next to the original.
     *
     * @throws VehicleNotFoundInPhoto
     */
    public function processPhoto(VehiclePhoto $photo): void
    {
        $disk = $this->disk();
        $original = (string) $disk->get((string) $photo->original_path);
        $mask = $photo->mask_path !== null && $disk->exists($photo->mask_path) ? $disk->get($photo->mask_path) : null;
        $background = Background::withoutGlobalScopes()->findOrFail($photo->background_id);

        $scene = (string) $disk->get($background->image_path);
        $generative = config('media.studio_pipeline') === 'generative';

        $result = match (true) {
            $generative => $this->pipeline->processGenerative($original, $scene, $photo->kind, $this->logo($photo)),
            $photo->isInterior() => $this->pipeline->processInterior($original, $mask, $scene, $this->logo($photo)),
            default => $this->pipeline->process(
                original: $original,
                mask: $mask,
                background: $scene,
                floorLine: $background->floor_line,
                logo: $this->logo($photo),
            ),
        };

        $maskPath = $photo->mask_path;

        if ($result->mask !== null) {
            $maskPath = $this->derivedPath($photo, 'mask', 'png');
            $disk->put($maskPath, $result->mask);
        }

        $processedPath = $this->derivedPath($photo, 'processed', 'jpg');
        $processedThumbnailPath = $this->derivedPath($photo, 'processed-thumbnail', 'jpg');

        $disk->put($processedPath, $result->image);
        $disk->put($processedThumbnailPath, $result->thumbnail);

        $photo->forceFill([
            'status' => PhotoStatus::Done,
            'mask_path' => $maskPath,
            'processed_path' => $processedPath,
            'processed_thumbnail_path' => $processedThumbnailPath,
            'transform' => $result->transform,
            'provider' => $generative ? $result->integrationProvider : $this->providers($photo, $result),
            'cost_cents' => $result->costCents + $result->integrationCostCents,
            'processed_at' => now(),
            'error_message' => null,
        ])->save();
    }

    public function markPhotoAsFailed(VehiclePhoto $photo, ?Throwable $exception): void
    {
        $photo->forceFill([
            'status' => PhotoStatus::Failed,
            'error_message' => $exception instanceof VehicleNotFoundInPhoto
                ? $exception->getMessage()
                : 'Não foi possível processar esta foto. Tente processar novamente.',
        ])->save();
    }

    public function finish(int $vehicleId): void
    {
        Vehicle::withoutGlobalScopes()->whereKey($vehicleId)->update(['status' => VehicleStatus::Ready]);
    }

    /**
     * Who worked on the photo, as "segmenter+integrator". A reused mask keeps
     * the segmenter of the earlier run.
     */
    private function providers(VehiclePhoto $photo, PipelineResult $result): ?string
    {
        $segmenter = $result->provider ?? Str::before((string) $photo->provider, '+');

        return collect([$segmenter, $result->integrationProvider])->filter()->implode('+') ?: null;
    }

    private function logo(VehiclePhoto $photo): ?string
    {
        $path = $photo->company->logo_path;

        return $path !== null && $this->disk()->exists($path) ? $this->disk()->get($path) : null;
    }

    private function derivedPath(VehiclePhoto $photo, string $kind, string $extension): string
    {
        $basename = pathinfo($photo->source_path, PATHINFO_FILENAME);

        return "companies/{$photo->company_id}/vehicles/{$photo->vehicle_id}/{$kind}/{$basename}.{$extension}";
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('media.disk'));
    }
}
