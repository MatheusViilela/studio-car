<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * The studio photos of a vehicle as files to save: numbered in the gallery
 * order and named after the vehicle, e.g. "volkswagen-polo-2024-01.jpg".
 */
class VehiclePhotoDownloadService
{
    /**
     * The processed photos, in the gallery order.
     *
     * @return Collection<int, VehiclePhoto>
     */
    public function processedPhotos(Vehicle $vehicle): Collection
    {
        return $vehicle->photos()->get()
            ->filter(fn (VehiclePhoto $photo): bool => $photo->isProcessed())
            ->values()
            ->toBase();
    }

    public function fileName(VehiclePhoto $photo): string
    {
        $number = $this->processedPhotos($photo->vehicle)->search(fn (VehiclePhoto $processed): bool => $processed->is($photo));

        return $this->baseName($photo->vehicle).'-'.str_pad((string) (($number === false ? 0 : $number) + 1), 2, '0', STR_PAD_LEFT).'.jpg';
    }

    public function zipName(Vehicle $vehicle): string
    {
        return $this->baseName($vehicle).'.zip';
    }

    /**
     * A temporary ZIP file with every processed photo. The caller deletes it.
     *
     * @throws RuntimeException When the vehicle has no processed photo or the ZIP cannot be written.
     */
    public function zip(Vehicle $vehicle): string
    {
        $photos = $this->processedPhotos($vehicle);

        if ($photos->isEmpty()) {
            throw new RuntimeException('The vehicle has no processed photos.');
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'photos');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The ZIP file could not be created.');
        }

        $disk = Storage::disk(config('media.disk'));
        $baseName = $this->baseName($vehicle);

        foreach ($photos as $index => $photo) {
            // JPEGs are already compressed: storing them is faster and as small.
            $name = $baseName.'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT).'.jpg';
            $zip->addFromString($name, (string) $disk->get((string) $photo->processed_path));
            $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }

        $zip->close();

        return $path;
    }

    private function baseName(Vehicle $vehicle): string
    {
        return Str::slug($vehicle->displayName()) ?: 'veiculo';
    }
}
