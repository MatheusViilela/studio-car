<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\TrialInvitationController;
use App\Http\Controllers\VehiclePhotoDownloadController;
use App\Livewire\Admin\TrialInvitations;
use App\Livewire\Vehicles\CreateVehicle;
use App\Livewire\Vehicles\EditVehicle;
use App\Livewire\Vehicles\ShowVehicle;
use App\Livewire\Vehicles\VehicleIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::get('convite/{token}', [TrialInvitationController::class, 'show'])
    ->middleware('guest')
    ->name('invitations.show');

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

    Route::post('billing/checkout/{plan}', [BillingController::class, 'checkout'])->name('billing.checkout');
    Route::get('billing/portal', [BillingController::class, 'portal'])->name('billing.portal');

    Route::livewire('admin/convites', TrialInvitations::class)
        ->middleware('can:access-platform-admin')
        ->name('admin.invitations');
});

require __DIR__.'/settings.php';
