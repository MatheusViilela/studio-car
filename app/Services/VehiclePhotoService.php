<?php

namespace App\Services;

use App\Enums\PhotoKind;
use App\Enums\PhotoStatus;
use App\Enums\VehicleStatus;
use App\Jobs\PrepareVehiclePhoto;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use RuntimeException;

class VehiclePhotoService
{
    public function remainingSlots(Vehicle $vehicle): int
    {
        return max(0, config('media.max_photos_per_vehicle') - $vehicle->photos()->count());
    }

    /**
     * Store the uploaded files exactly as received, at the end of the gallery,
     * and queue the generation of the upright original and the thumbnail.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, VehiclePhoto>
     */
    public function store(Vehicle $vehicle, array $files): array
    {
        if (count($files) > $this->remainingSlots($vehicle)) {
            throw new InvalidArgumentException('The vehicle photo limit would be exceeded.');
        }

        $nextPosition = $vehicle->photos()->exists()
            ? (int) $vehicle->photos()->max('position') + 1
            : 0;
        $photos = [];

        foreach ($files as $file) {
            $directory = "companies/{$vehicle->company_id}/vehicles/{$vehicle->id}/source";
            $filename = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());

            $sourcePath = $file->storeAs($directory, $filename, config('media.disk'));

            if ($sourcePath === false) {
                throw new RuntimeException('The vehicle photo could not be stored.');
            }

            $photo = new VehiclePhoto([
                'vehicle_id' => $vehicle->id,
                'source_path' => $sourcePath,
                'position' => $nextPosition++,
            ]);
            $photo->company_id = $vehicle->company_id;
            $photo->save();

            PrepareVehiclePhoto::dispatch($photo);

            $photos[] = $photo;
        }

        return $photos;
    }

    /**
     * Move a photo to a new zero-based position and renumber the gallery.
     */
    public function move(VehiclePhoto $photo, int $position): void
    {
        DB::transaction(function () use ($photo, $position): void {
            $ids = $photo->vehicle->photos()->pluck('id')
                ->reject(fn (int $id): bool => $id === $photo->id)
                ->values();

            $ids->splice(max(0, min($position, $ids->count())), 0, [$photo->id]);

            foreach ($ids as $index => $id) {
                VehiclePhoto::whereKey($id)->update(['position' => $index]);
            }
        });
    }

    /**
     * Mark a photo as an exterior or interior shot. It takes effect the next
     * time the vehicle is processed.
     */
    public function changeKind(VehiclePhoto $photo, PhotoKind $kind): void
    {
        if ($photo->vehicle->status === VehicleStatus::Processing) {
            throw new InvalidArgumentException('Photos cannot change while the vehicle is being processed.');
        }

        $photo->forceFill(['kind' => $kind])->save();
    }

    /**
     * Write the upright JPEG original and the thumbnail from the untouched source.
     */
    public function prepare(VehiclePhoto $photo): void
    {
        $disk = $this->disk();
        $manager = ImageManager::usingDriver(Driver::class);

        $image = $manager->decodeBinary((string) $disk->get($photo->source_path));

        $originalPath = $this->derivedPath($photo, 'original');
        $disk->put($originalPath, $image->encodeUsingFormat(Format::JPEG, quality: 92)->toString());

        $width = $image->width();
        $height = $image->height();

        $thumbnailPath = $this->derivedPath($photo, 'thumbnail');
        $thumbnail = $image->scaleDown(width: config('media.thumbnail_width'));
        $disk->put($thumbnailPath, $thumbnail->encodeUsingFormat(Format::JPEG, quality: 80)->toString());

        $photo->forceFill([
            'original_path' => $originalPath,
            'thumbnail_path' => $thumbnailPath,
            'width' => $width,
            'height' => $height,
        ])->save();
    }

    public function markAsUnreadable(VehiclePhoto $photo): void
    {
        $photo->forceFill([
            'status' => PhotoStatus::Failed,
            'error_message' => 'Não foi possível ler esta imagem. Envie a foto novamente.',
        ])->save();
    }

    private function derivedPath(VehiclePhoto $photo, string $kind): string
    {
        $basename = pathinfo($photo->source_path, PATHINFO_FILENAME);

        return "companies/{$photo->company_id}/vehicles/{$photo->vehicle_id}/{$kind}/{$basename}.jpg";
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('media.disk'));
    }
}
