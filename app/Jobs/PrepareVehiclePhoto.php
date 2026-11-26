<?php

namespace App\Jobs;

use App\Models\VehiclePhoto;
use App\Services\VehiclePhotoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class PrepareVehiclePhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60];

    public function __construct(public VehiclePhoto $photo)
    {
        $this->afterCommit();
    }

    public function handle(VehiclePhotoService $vehiclePhotoService): void
    {
        $vehiclePhotoService->prepare($this->photo);
    }

    public function failed(?Throwable $exception): void
    {
        app(VehiclePhotoService::class)->markAsUnreadable($this->photo);
    }
}
