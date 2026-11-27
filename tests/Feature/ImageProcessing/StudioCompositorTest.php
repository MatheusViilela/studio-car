<?php

use App\Exceptions\VehicleNotFoundInPhoto;
use App\Services\ImageProcessing\Contracts\ShadowGenerator;
use App\Services\ImageProcessing\Providers\FakeShadowGenerator;
use App\Services\ImageProcessing\Providers\ImagickShadowGenerator;
use App\Services\ImageProcessing\StudioCompositor;
use App\Services\ImageProcessing\VehicleToneGrader;

/**
 * A black mask with a white rectangle where the "vehicle" is.
 */
function rectangleMask(int $width, int $height, int $left, int $top, int $right, int $bottom): Imagick
{
    $mask = new Imagick;
    $mask->newImage($width, $height, new ImagickPixel('black'));

    $draw = new ImagickDraw;
    $draw->setFillColor(new ImagickPixel('white'));
    $draw->rectangle($left, $top, $right, $bottom);
    $mask->drawImage($draw);

    return $mask;
}

function readImage(string $binary): Imagick
{
    $image = new Imagick;
    $image->readImageBlob($binary);

    return $image;
}

/**
 * The color a vehicle pixel of the given color gets after the studio grade.
 *
 * @return array{0: int, 1: int, 2: int}
 */
function gradedColor(string $color): array
{
    $pixel = readImage(solidImage(4, 4, $color, 'png'));
    app(VehicleToneGrader::class)->grade($pixel);

    return rgbAt($pixel, 1, 1);
}

/**
 * @return array{0: int, 1: int, 2: int}
 */
function rgbAt(Imagick $image, int $x, int $y): array
{
    $color = $image->getImagePixelColor($x, $y)->getColor();

    return [$color['r'], $color['g'], $color['b']];
}

test('the vehicle pixels are the original ones after the uniform studio grade, the rest comes from the scene', function () {
    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300, 'rgb(200,30,40)', 'png')),
        rectangleMask(400, 300, 100, 100, 299, 199),
        readImage(solidImage(240, 180, 'rgb(120,120,120)')),
        floorLine: 0.84,
    );

    expect(rgbAt($result['image'], 120, 120))->toBe(gradedColor('rgb(200,30,40)'))
        ->and(rgbAt($result['image'], 5, 5))->toBe([120, 120, 120]);
});

test('the vehicle is centered with its tires on the scene floor line', function () {
    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300)),
        rectangleMask(400, 300, 100, 100, 299, 199),
        readImage(solidImage(240, 180, 'gray')),
        floorLine: 0.84,
    );

    ['scale' => $scale, 'x' => $x, 'y' => $y] = $result['transform'];

    expect($y + 200 * $scale)->toEqualWithDelta(180 * 0.84, 1)
        ->and($x + 100 * $scale + 200 * $scale / 2)->toEqualWithDelta(120, 1);
});

test('a vehicle touching a side border of the photo is still centered on the scene', function () {
    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300)),
        rectangleMask(400, 300, 0, 100, 199, 199),
        readImage(solidImage(240, 180, 'gray')),
        floorLine: 0.84,
    );

    ['scale' => $scale, 'x' => $x] = $result['transform'];

    expect($x + 200 * $scale / 2)->toEqualWithDelta(120, 1);
});

test('a photo where no vehicle was found is refused', function () {
    app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300)),
        rectangleMask(400, 300, 0, 0, 5, 5),
        readImage(solidImage(240, 180, 'gray')),
        floorLine: 0.84,
    );
})->throws(VehicleNotFoundInPhoto::class);

test('the vehicle keeps its colors on a grayscale scene', function () {
    $scene = readImage(solidImage(240, 180, 'gray'));
    $scene->transformImageColorspace(Imagick::COLORSPACE_GRAY);

    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300, 'rgb(200,30,40)', 'png')),
        rectangleMask(400, 300, 100, 100, 299, 199),
        $scene,
        floorLine: 0.84,
    );

    expect(rgbAt($result['image'], 120, 120))->toBe(gradedColor('rgb(200,30,40)'));
});

test('shadows and reflection never change a single vehicle pixel', function () {
    // A noisy original, so any blending over the vehicle would show.
    $original = new Imagick;
    $original->newPseudoImage(400, 300, 'plasma:fractal');
    $original->setImageFormat('png');

    $compose = fn (ShadowGenerator $shadows) => (new StudioCompositor($shadows, new VehicleToneGrader))->compose(
        clone $original,
        rectangleMask(400, 300, 100, 100, 299, 199),
        readImage(solidImage(240, 180, 'rgb(230,230,230)')),
        floorLine: 0.84,
    );

    $withShadows = $compose(new ImagickShadowGenerator);
    $withoutShadows = $compose(new FakeShadowGenerator);

    // Everything but the 3 px soft edge left by resizing, where the vehicle is partly transparent.
    ['scale' => $scale, 'x' => $x, 'y' => $y] = $withShadows['transform'];
    $left = (int) ceil($x + 100 * $scale) + 3;
    $top = (int) ceil($y + 100 * $scale) + 3;
    $width = (int) floor($x + 300 * $scale) - 3 - $left;
    $height = (int) floor($y + 200 * $scale) - 3 - $top;
    $inside = fn (Imagick $image) => $image->exportImagePixels($left, $top, $width, $height, 'RGB', Imagick::PIXEL_CHAR);

    expect(count(array_diff_assoc($inside($withShadows['image']), $inside($withoutShadows['image']))))->toBe(0, 'Vehicle pixels changed by the shadows.');
});

test('the vehicle gets a shadow on the floor right below it', function () {
    $result = (new StudioCompositor(new ImagickShadowGenerator, new VehicleToneGrader))->compose(
        readImage(solidImage(400, 300, 'rgb(200,30,40)', 'png')),
        rectangleMask(400, 300, 100, 100, 299, 199),
        readImage(solidImage(240, 180, 'rgb(230,230,230)')),
        floorLine: 0.84,
    );

    $floorBelowVehicle = rgbAt($result['image'], 120, (int) round(180 * 0.84) + 2);

    expect($floorBelowVehicle[0])->toBeLessThan(220)
        ->and(rgbAt($result['image'], 5, 5))->toBe([230, 230, 230]);
});

test('the studio grade tones down colored reflections without inverting or flattening them', function () {
    [$red, $green, $blue] = gradedColor('rgb(60,110,200)');

    expect($blue - $red)->toBeLessThan(200 - 60)
        ->and($blue)->toBeGreaterThan($green)
        ->and($green)->toBeGreaterThan($red);
});
