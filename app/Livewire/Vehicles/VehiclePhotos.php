<?php

namespace App\Livewire\Vehicles;

use App\Enums\PhotoKind;
use App\Enums\PhotoStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\PlanLimitReached;
use App\Models\Background;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\BackgroundService;
use App\Services\PlanLimitService;
use App\Services\VehiclePhotoService;
use App\Services\VehicleProcessingService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * @property-read Collection<int, VehiclePhoto> $photos
 * @property-read bool $isProcessing
 * @property-read int $processedCount
 * @property-read VehiclePhoto|null $viewingPhoto
 */
class VehiclePhotos extends Component
{
    use WithFileUploads;

    public Vehicle $vehicle;

    /**
     * @var array<int, TemporaryUploadedFile>
     */
    public array $uploads = [];

    /** Scene chosen in the "process photos" modal. */
    public ?int $backgroundId = null;

    /** Photo open in the before and after viewer. */
    public ?int $viewingPhotoId = null;

    /** Whether the vehicle was in the studio at the last check, to notice when it finishes. */
    public bool $wasProcessing = false;

    public function mount(Vehicle $vehicle, BackgroundService $backgroundService): void
    {
        $this->authorize('view', $vehicle);

        $this->vehicle = $vehicle;
        $this->backgroundId = $backgroundService->defaultFor($vehicle->company)?->id;
        $this->wasProcessing = $this->isProcessing;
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

    #[Computed]
    public function viewingPhoto(): ?VehiclePhoto
    {
        return $this->photos->firstWhere('id', $this->viewingPhotoId);
    }

    #[Computed]
    public function isProcessing(): bool
    {
        return $this->vehicle->status === VehicleStatus::Processing;
    }

    /**
     * @return Collection<int, Background>
     */
    #[Computed]
    public function backgrounds(): Collection
    {
        return Background::availableTo($this->vehicle->company)->get();
    }

    #[Computed]
    public function processedCount(): int
    {
        return $this->photos->filter(fn (VehiclePhoto $photo): bool => $photo->isProcessed())->count();
    }

    #[Computed]
    public function processableCount(): int
    {
        return $this->photos->filter(fn (VehiclePhoto $photo): bool => $photo->isPrepared())->count();
    }

    public function process(VehicleProcessingService $vehicleProcessingService): void
    {
        $this->authorize('update', $this->vehicle);

        $background = Background::find($this->backgroundId);

        if ($background === null) {
            throw ValidationException::withMessages(['backgroundId' => 'Escolha um cenário.']);
        }

        $this->authorize('view', $background);

        try {
            $count = $vehicleProcessingService->start($this->vehicle, $background);
        } catch (PlanLimitReached $exception) {
            Flux::modal('process-photos')->close();
            Flux::toast(variant: 'warning', text: $exception->getMessage());
            $this->dispatch('open-plans');

            return;
        }

        $this->vehicle->refresh();
        unset($this->photos, $this->isProcessing);
        $this->wasProcessing = true;

        $this->dispatch('photos-processing');

        Flux::modal('process-photos')->close();
        Flux::toast(text: $count === 1
            ? 'Processando 1 foto. Pode continuar usando o sistema.'
            : "Processando {$count} fotos. Pode continuar usando o sistema.");
    }

    /**
     * Polled while photos are being prepared or processed.
     */
    public function checkProgress(PlanLimitService $planLimitService): void
    {
        if ($this->wasProcessing && ! $this->isProcessing) {
            $failed = $this->photos->where('status', PhotoStatus::Failed)->count();

            Flux::toast(
                variant: $failed === 0 ? 'success' : 'warning',
                text: $failed === 0 ? 'Fotos de estúdio prontas.' : "Fotos prontas, mas {$failed} não puderam ser processadas.",
            );

            $this->dispatch('vehicle-status-changed');

            if ($planLimitService->hasFinishedTrial($this->vehicle->company)) {
                $this->dispatch('trial-finished');
            }
        }

        $this->wasProcessing = $this->isProcessing;
    }

    public function showPhoto(int $photoId): void
    {
        $this->authorize('view', $this->vehicle);

        $this->viewingPhotoId = $this->vehicle->photos()->findOrFail($photoId)->id;

        Flux::modal('photo-viewer')->show();
    }

    public function updatedUploads(VehiclePhotoService $vehiclePhotoService, PlanLimitService $planLimitService): void
    {
        $this->authorize('update', $this->vehicle);

        $remaining = $vehiclePhotoService->remainingSlots($this->vehicle);
        $maxPhotos = config('media.max_photos_per_vehicle');
        $trialUploadsLeft = $planLimitService->trialUploadsLeft($this->vehicle->company);

        if ($trialUploadsLeft !== null && $trialUploadsLeft < $remaining) {
            $remaining = $trialUploadsLeft;
            $maxPhotos = $this->vehicle->company->trial_photos;
        }

        try {
            $this->validate([
                'uploads' => ['array', 'max:'.$remaining],
                'uploads.*' => [
                    'file',
                    'extensions:'.implode(',', config('media.accepted_extensions')),
                    'max:'.config('media.max_photo_size_kb'),
                ],
            ], [
                'uploads.max' => match (true) {
                    $trialUploadsLeft !== null && $remaining === $trialUploadsLeft => $remaining === 0
                        ? "No teste você pode enviar até {$maxPhotos} fotos. Assine um plano para enviar mais."
                        : "No teste você ainda pode enviar {$remaining} ".($remaining === 1 ? 'foto.' : 'fotos.'),
                    $remaining === 0 => "Este veículo já tem o máximo de {$maxPhotos} fotos.",
                    default => "Você ainda pode enviar {$remaining} fotos para este veículo.",
                },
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

        $this->dispatch('photos-stored', count: count($stored));
    }

    public function changePhotoKind(VehiclePhotoService $vehiclePhotoService, int $photoId, string $kind): void
    {
        $this->authorize('update', $this->vehicle);

        $photo = $this->vehicle->photos()->findOrFail($photoId);

        try {
            $vehiclePhotoService->changeKind($photo, PhotoKind::from($kind));
        } catch (InvalidArgumentException) {
            Flux::toast(variant: 'danger', text: 'Espere o processamento terminar para mudar as fotos.');

            return;
        }

        unset($this->photos);

        Flux::toast(text: $photo->isInterior()
            ? 'Foto marcada como interior. Ela ganha só ajuste de luz e cor ao processar.'
            : 'Foto marcada como externa. Ela vai para o estúdio ao processar.');
    }

    public function movePhoto(VehiclePhotoService $vehiclePhotoService, int $photoId, int $position): void
    {
        $this->authorize('update', $this->vehicle);

        $vehiclePhotoService->move($this->vehicle->photos()->findOrFail($photoId), $position);

        unset($this->photos);
    }
}
