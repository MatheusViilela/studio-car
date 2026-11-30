<?php

use App\Http\Controllers\VehiclePhotoDownloadController;
use App\Livewire\Vehicles\CreateVehicle;
use App\Livewire\Vehicles\EditVehicle;
use App\Livewire\Vehicles\ShowVehicle;
use App\Livewire\Vehicles\VehicleIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('vehicles', VehicleIndex::class)->name('vehicles.index');
    Route::livewire('vehicles/create', CreateVehicle::class)->name('vehicles.create');
    Route::livewire('vehicles/{vehicle}', ShowVehicle::class)->name('vehicles.show');
    Route::livewire('vehicles/{vehicle}/edit', EditVehicle::class)->name('vehicles.edit');

    Route::get('vehicles/{vehicle}/photos/download', [VehiclePhotoDownloadController::class, 'index'])
        ->name('vehicles.photos.download');
    Route::get('vehicles/{vehicle}/photos/{photo}/download', [VehiclePhotoDownloadController::class, 'show'])
        ->scopeBindings()
        ->name('vehicles.photos.download-one');
});

require __DIR__.'/settings.php';
