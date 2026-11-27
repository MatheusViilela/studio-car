<?php

namespace App\Jobs;

use App\Exceptions\VehicleNotFoundInPhoto;
use App\Models\VehiclePhoto;
use App\Services\VehicleProcessingService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessVehiclePhoto implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /** Segmentation plus AI integration can take a couple of minutes on retries. */
    public int $timeout = 300;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60];

    public function __construct(public VehiclePhoto $photo) {}

    public function handle(VehicleProcessingService $vehicleProcessingService): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        try {
            $vehicleProcessingService->processPhoto($this->photo);
        } catch (VehicleNotFoundInPhoto $exception) {
            // Retrying the same photo would find nothing again.
            $this->fail($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(VehicleProcessingService::class)->markPhotoAsFailed($this->photo, $exception);
    }
}
