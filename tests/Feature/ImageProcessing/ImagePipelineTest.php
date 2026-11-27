<?php

use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\ImagePipeline;
use App\Services\ImageProcessing\Integration;
use App\Services\ImageProcessing\PipelineResult;
use App\Services\ImageProcessing\Providers\FakeSceneIntegrator;

/**
 * A scene integrator that ignores the vehicle and paints everything magenta,
 * at a smaller size, like an AI that redraws the whole picture.
 */
function repaintingIntegrator(): SceneIntegrator
{
    return new class implements SceneIntegrator
    {
        public function integrate(string $image): Integration
        {
            return new Integration(solidImage(180, 135, 'magenta', 'png'), 'openai', 6);
        }
    };
}

/**
 * A noisy photo, so any blending over the vehicle would show. Plasma is
 * random, so each test makes one and runs every pipeline on it.
 */
function noisyPhoto(): string
{
    $photo = new Imagick;
    $photo->newPseudoImage(400, 300, 'plasma:fractal');
    $photo->setImageFormat('png');

    return $photo->getImageBlob();
}

/**
 * Runs the pipeline with the "vehicle" as a rectangle in the middle of the photo.
 *
 * @return array{0: PipelineResult, 1: Imagick}
 */
function runPipeline(string $photo): array
{

    $mask = new Imagick;
    $mask->newImage(400, 300, new ImagickPixel('black'));
    $draw = new ImagickDraw;
    $draw->setFillColor(new ImagickPixel('white'));
    $draw->rectangle(100, 100, 299, 199);
    $mask->drawImage($draw);
    $mask->setImageFormat('png');

    $result = app(ImagePipeline::class)->process(
        $photo,
        $mask->getImageBlob(),
        solidImage(240, 180, 'rgb(230,230,230)'),
        floorLine: 0.84,
    );

    $image = new Imagick;
    $image->readImageBlob($result->image);

    return [$result, $image];
}

test('the vehicle keeps its original pixels even when the AI redraws the whole picture', function () {
    $photo = noisyPhoto();

    $this->app->bind(SceneIntegrator::class, FakeSceneIntegrator::class);
    [$untouched, $withoutAi] = runPipeline($photo);

    $this->app->bind(SceneIntegrator::class, fn () => repaintingIntegrator());
    [$result, $withAi] = runPipeline($photo);

    // Inside the vehicle, away from its soft edge and from JPEG blocks touching the scene.
    ['scale' => $scale, 'x' => $x, 'y' => $y] = $untouched->transform;
    $margin = 19;
    $left = (int) ceil($x + 100 * $scale) + $margin;
    $top = (int) ceil($y + 100 * $scale) + $margin;
    $width = (int) floor($x + 300 * $scale) - $margin - $left;
    $height = (int) floor($y + 200 * $scale) - $margin - $top;
    $inside = fn (Imagick $image) => $image->exportImagePixels($left, $top, $width, $height, 'RGB', Imagick::PIXEL_CHAR);

    $floor = $withAi->getImagePixelColor(5, 175)->getColor();

    expect(count(array_diff_assoc($inside($withAi), $inside($withoutAi))))->toBe(0, 'Vehicle pixels changed after the AI step.')
        ->and($floor['r'])->toBeGreaterThan(200)
        ->and($floor['g'])->toBeLessThan(60)
        ->and($result->integrationProvider)->toBe('openai')
        ->and($result->integrationCostCents)->toBe(6);
});

test('above the floor the AI result is ignored, so a redrawn vehicle cannot show as a ghost', function () {
    $this->app->bind(SceneIntegrator::class, fn () => repaintingIntegrator());

    [, $image] = runPipeline(noisyPhoto());

    expect($image->getImagePixelColor(5, 5)->getColor()['g'])->toBeGreaterThan(200);
});

test('when the AI fails the photo fails too, so it can be retried', function () {
    $this->app->bind(SceneIntegrator::class, fn () => new class implements SceneIntegrator
    {
        public function integrate(string $image): Integration
        {
            throw new RuntimeException('OpenAI is down');
        }
    });

    runPipeline(noisyPhoto());
})->throws(RuntimeException::class, 'OpenAI is down');
