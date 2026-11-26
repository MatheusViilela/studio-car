<?php

use App\Enums\PhotoStatus;
use App\Jobs\PrepareVehiclePhoto;
use App\Models\VehiclePhoto;

test('a photo that cannot be prepared is marked as failed with a message', function () {
    $photo = VehiclePhoto::factory()->create();

    (new PrepareVehiclePhoto($photo))->failed(new RuntimeException('Unreadable image'));

    expect($photo->refresh()->status)->toBe(PhotoStatus::Failed)
        ->and($photo->error_message)->toBe('Não foi possível ler esta imagem. Envie a foto novamente.');
});
