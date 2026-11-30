<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use App\Services\VehiclePhotoDownloadService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehiclePhotoDownloadController extends Controller
{
    /**
     * Every studio photo of the vehicle in one ZIP file.
     */
    public function index(Vehicle $vehicle, VehiclePhotoDownloadService $downloads): BinaryFileResponse
    {
        Gate::authorize('view', $vehicle);

        abort_if($downloads->processedPhotos($vehicle)->isEmpty(), 404);

        return response()
            ->download($downloads->zip($vehicle), $downloads->zipName($vehicle))
            ->deleteFileAfterSend();
    }

    /**
     * One studio photo.
     */
    public function show(Vehicle $vehicle, VehiclePhoto $photo, VehiclePhotoDownloadService $downloads): StreamedResponse
    {
        Gate::authorize('view', $vehicle);

        abort_unless($photo->isProcessed(), 404);

        return Storage::disk(config('media.disk'))
            ->download((string) $photo->processed_path, $downloads->fileName($photo));
    }
}
