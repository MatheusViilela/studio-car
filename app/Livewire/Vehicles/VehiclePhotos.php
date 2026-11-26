<?php

namespace App\Livewire\Vehicles;

use App\Enums\PhotoStatus;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\VehiclePhotoService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * @property-read Collection<int, VehiclePhoto> $photos
 */
class VehiclePhotos extends Component
{
    use WithFileUploads;

    public Vehicle $vehicle;

    /**
     * @var array<int, TemporaryUploadedFile>
     */
    public array $uploads = [];

    public function mount(Vehicle $vehicle): void
    {
        $this->authorize('view', $vehicle);

        $this->vehicle = $vehicle;
    }

    /**
     * @return Collection<int, VehiclePhoto>
     */
    #[Computed]
    public function photos(): Collection
    {
        return $this->vehicle->photos()->get();
    }

    /**
     * Whether any photo is still waiting for its original and thumbnail.
     */
    #[Computed]
    public function isPreparing(): bool
    {
        return $this->photos->contains(
            fn (VehiclePhoto $photo): bool => ! $photo->isPrepared() && $photo->status !== PhotoStatus::Failed,
        );
    }

    public function updatedUploads(VehiclePhotoService $vehiclePhotoService): void
    {
        $this->authorize('update', $this->vehicle);

        $remaining = $vehiclePhotoService->remainingSlots($this->vehicle);
        $maxPhotos = config('media.max_photos_per_vehicle');

        try {
            $this->validate([
                'uploads' => ['array', 'max:'.$remaining],
                'uploads.*' => [
                    'file',
                    'extensions:'.implode(',', config('media.accepted_extensions')),
                    'max:'.config('media.max_photo_size_kb'),
                ],
            ], [
                'uploads.max' => $remaining === 0
                    ? "Este veículo já tem o máximo de {$maxPhotos} fotos."
                    : "Você ainda pode enviar {$remaining} fotos para este veículo.",
                'uploads.*.extensions' => 'Envie fotos em JPG, PNG, WEBP ou HEIC.',
                'uploads.*.max' => 'Cada foto pode ter até '.(config('media.max_photo_size_kb') / 1024).' MB.',
            ]);
        } catch (ValidationException $exception) {
            $this->reset('uploads');

            throw $exception;
        }

        $stored = $vehiclePhotoService->store($this->vehicle, $this->uploads);

        $this->reset('uploads');
        unset($this->photos);

        Flux::toast(
            variant: 'success',
            text: count($stored) === 1 ? 'Foto enviada.' : count($stored).' fotos enviadas.',
        );
    }

    public function movePhoto(VehiclePhotoService $vehiclePhotoService, int $photoId, int $position): void
    {
        $this->authorize('update', $this->vehicle);

        $vehiclePhotoService->move($this->vehicle->photos()->findOrFail($photoId), $position);

        unset($this->photos);
    }
}
