<?php

use App\Enums\PhotoStatus;
use App\Jobs\ProcessVehiclePhoto;
use App\Models\Background;
use App\Models\VehiclePhoto;
use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Segmentation;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('media.disk'));
});

function photoOnScene(): VehiclePhoto
{
    $disk = Storage::disk(config('media.disk'));
    $background = Background::factory()->create();
    $disk->put($background->image_path, solidImage(240, 180, 'gray'));

    $photo = VehiclePhoto::factory()->prepared()->create([
        'background_id' => $background->id,
    ]);
    $photo->forceFill(['status' => PhotoStatus::Processing])->save();
    $disk->put($photo->original_path, solidImage(400, 300));

    return $photo;
}

test('a photo without a vehicle fails right away with a helpful message', function () {
    $photo = photoOnScene();
    $this->mock(Segmenter::class)
        ->shouldReceive('segment')->once()
        ->andReturn(new Segmentation(solidImage(400, 300, 'black', 'png'), 'fake', 0));

    ProcessVehiclePhoto::dispatchSync($photo);

    expect($photo->refresh())
        ->status->toBe(PhotoStatus::Failed)
        ->error_message->toBe('Não encontramos o veículo nesta foto. Tente uma foto com o carro inteiro e mais próximo.');
});

test('a photo whose processing keeps failing is marked as failed', function () {
    $photo = photoOnScene();

    (new ProcessVehiclePhoto($photo))->failed(new RuntimeException('Photoroom is down'));

    expect($photo->refresh())
        ->status->toBe(PhotoStatus::Failed)
        ->error_message->toBe('Não foi possível processar esta foto. Tente processar novamente.');
});
